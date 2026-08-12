<?php

declare(strict_types=1);

if (! class_exists('Illuminate\\Support\\ServiceProvider')) {
    eval(<<<'PHPSTUB'
namespace Illuminate\Support;
class ServiceProvider
{
    public object $app;
    public array $mergedConfigs = [];
    public array $published = [];

    public function __construct(object $app)
    {
        $this->app = $app;
    }

    protected function mergeConfigFrom(string $path, string $key): void
    {
        $this->mergedConfigs[$key] = $path;
    }

    protected function publishes(array $paths, ?string $group = null): void
    {
        $this->published[$group ?? 'default'] = $paths;
    }
}
PHPSTUB);
}

if (! class_exists('Illuminate\\Support\\Facades\\Facade')) {
    eval(<<<'PHPSTUB'
namespace Illuminate\Support\Facades;
abstract class Facade
{
}
PHPSTUB);
}

if (! function_exists('config_path')) {
    function config_path(string $path = ''): string
    {
        return '/synthetic-config/'.ltrim($path, '/');
    }
}

require __DIR__.'/bootstrap.php';

use Kelver\Clinicorp\ClinicorpClient;
use Kelver\Clinicorp\Laravel\Clinicorp;
use Kelver\Clinicorp\Laravel\ClinicorpServiceProvider;

final class FakeConfigRepository
{
    /** @param array<string, mixed> $items */
    public function __construct(private array $items) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->items[$key] ?? $default;
    }
}

final class FakeContainer implements ArrayAccess
{
    /** @var array<string, mixed> */
    public array $items = [];
    /** @var array<string, callable> */
    public array $singletons = [];
    /** @var array<string, string> */
    public array $aliases = [];

    public function singleton(string $abstract, callable $factory): void
    {
        $this->singletons[$abstract] = $factory;
    }

    public function alias(string $abstract, string $alias): void
    {
        $this->aliases[$alias] = $abstract;
    }

    public function offsetExists(mixed $offset): bool
    {
        return array_key_exists((string) $offset, $this->items);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->items[(string) $offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->items[(string) $offset] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->items[(string) $offset]);
    }
}

$assert = static function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
};

$container = new FakeContainer();
$container['config'] = new FakeConfigRepository([
    'clinicorp' => [
        'username' => 'synthetic-api-user',
        'token' => 'synthetic-token',
        'subscriber_id' => 'synthetic-subscriber',
        'base_url' => 'https://example.invalid/rest/v1',
        'timeout' => 9.5,
        'user_agent' => 'clinicorp-bridge-test',
    ],
]);

$provider = new ClinicorpServiceProvider($container);
$provider->register();
$assert(isset($provider->mergedConfigs['clinicorp']), 'Laravel provider should merge clinicorp config.');
$assert(isset($container->singletons[ClinicorpClient::class]), 'Laravel provider should register ClinicorpClient singleton.');
$assert(($container->aliases['clinicorp'] ?? null) === ClinicorpClient::class, 'Laravel provider should alias clinicorp to ClinicorpClient.');

$factory = $container->singletons[ClinicorpClient::class];
$client = $factory($container);
$assert($client instanceof ClinicorpClient, 'Laravel singleton factory should build the framework-agnostic client.');
$assert($client->credentials()->username === 'synthetic-api-user', 'Laravel bridge should map username config.');
$assert($client->credentials()->subscriberId === 'synthetic-subscriber', 'Laravel bridge should map subscriber config.');

$blankSubscriberContainer = new FakeContainer();
$blankSubscriberContainer['config'] = new FakeConfigRepository([
    'clinicorp' => [
        'username' => 'synthetic-api-user',
        'token' => 'synthetic-token',
        'subscriber_id' => '   ',
        'base_url' => 'https://example.invalid/rest/v1',
    ],
]);
$blankProvider = new ClinicorpServiceProvider($blankSubscriberContainer);
$blankProvider->register();
$blankClient = $blankSubscriberContainer->singletons[ClinicorpClient::class]($blankSubscriberContainer);
$assert($blankClient->credentials()->subscriberId === null, 'Laravel bridge should normalize blank subscriber config to null.');

$provider->boot();
$published = $provider->published['clinicorp-config'] ?? [];
$assert(in_array('/synthetic-config/clinicorp.php', array_values($published), true), 'Laravel provider should publish clinicorp.php config.');

$method = new ReflectionMethod(Clinicorp::class, 'getFacadeAccessor');
$method->setAccessible(true);
$assert($method->invoke(null) === 'clinicorp', 'Laravel facade should resolve the clinicorp binding.');

$composer = json_decode(file_get_contents(dirname(__DIR__).'/composer.json'), true, 512, JSON_THROW_ON_ERROR);
$assert(
    in_array(ClinicorpServiceProvider::class, $composer['extra']['laravel']['providers'] ?? [], true),
    'Composer should expose Laravel provider auto-discovery.'
);
$assert(
    ($composer['extra']['laravel']['aliases']['Clinicorp'] ?? null) === Clinicorp::class,
    'Composer should expose the Clinicorp facade alias.'
);

fwrite(STDOUT, "Laravel bridge contract tests passed.\n");
