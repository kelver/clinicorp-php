<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Exceptions;

/**
 * Clinicorp answered HTTP 2xx with something other than the documented shape,
 * for example an application-level refusal. When `$writeOperation` is true the
 * change may or may not have been applied: verify before retrying.
 */
final class UnexpectedResponseException extends ClinicorpException
{
    /** Short machine token sent by Clinicorp (e.g. `PatientNameAlreadyExists`), when there is one. */
    public readonly ?string $result;

    public function __construct(
        #[\SensitiveParameter] public readonly mixed $payload,
        public readonly bool $writeOperation = false,
    ) {
        $candidate = is_array($payload) && count($payload) === 1 ? reset($payload) : $payload;
        $this->result = is_string($candidate) && preg_match('/^[A-Za-z][A-Za-z0-9_.-]{0,79}$/', $candidate) === 1 ? $candidate : null;

        parent::__construct('Clinicorp returned a successful status with an undocumented response.'.($writeOperation ? ' The write may have been applied.' : ''));
    }
}
