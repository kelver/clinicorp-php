<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Tests\Fakes;

/**
 * @deprecated Use Kelver\Clinicorp\Tests\Support\FakeTransport.
 * Kept as a test-only alias so older local test imports do not break.
 */
class_alias(
    \Kelver\Clinicorp\Tests\Support\FakeTransport::class,
    __NAMESPACE__.'\\FakeTransport',
);
