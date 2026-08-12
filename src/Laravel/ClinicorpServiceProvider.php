<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Laravel;

use Illuminate\Support\ServiceProvider;
use Kelver\Clinicorp\ClientOptions;
use Kelver\Clinicorp\ClinicorpClient;

final class ClinicorpServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/clinicorp.php', 'clinicorp');

        $this->app->singleton(ClinicorpClient::class, static function ($app): ClinicorpClient {
            $config = $app['config']->get('clinicorp', []);
            $subscriberId = isset($config['subscriber_id']) ? trim((string) $config['subscriber_id']) : '';

            return ClinicorpClient::make(
                username: (string) ($config['username'] ?? ''),
                token: (string) ($config['token'] ?? ''),
                subscriberId: $subscriberId === '' ? null : $subscriberId,
                options: new ClientOptions(
                    baseUrl: (string) ($config['base_url'] ?? 'https://api.clinicorp.com/rest/v1'),
                    timeout: (float) ($config['timeout'] ?? 15.0),
                    userAgent: (string) ($config['user_agent'] ?? 'kelver/clinicorp-php'),
                ),
            );
        });

        $this->app->alias(ClinicorpClient::class, 'clinicorp');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../../config/clinicorp.php' => config_path('clinicorp.php'),
        ], 'clinicorp-config');
    }
}
