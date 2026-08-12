<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Contracts;

use Kelver\Clinicorp\Http\Request;
use Kelver\Clinicorp\Http\Response;

interface Transport
{
    public function send(Request $request): Response;
}
