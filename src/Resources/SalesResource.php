<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\DTO\Common\DateRange;
use Kelver\Clinicorp\DTO\Sales\EstimatesAndConversionQuery;
use Kelver\Clinicorp\DTO\Sales\RevenueBySpecialtyQuery;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Support\Identifier;

final class SalesResource extends AbstractResource
{
    /**
     * Historical argument-based API. Its validation/serialization behavior is
     * preserved; use estimatesAndConversionWithQuery() for stricter identifier
     * and whitespace handling. Canonical decimal ID strings are emitted as
     * native integers because the real Clinicorp API is type-sensitive there.
     */
    public function estimatesAndConversion(
        DateRange $range,
        #[\SensitiveParameter] int|string $businessId,
        ?string $groupBy = 'month',
    ): mixed {
        if ((string) $businessId === '') {
            throw new ValidationException('Business/clinic ID is required for estimates and conversion.');
        }
        $query = [
            'subscriber_id' => $this->subscriberId(),
            ...$range->toQuery(),
            'business_id' => Identifier::forApi($businessId),
        ];
        if ($groupBy !== null && $groupBy !== '') {
            $query['group_by'] = $groupBy;
        }

        return $this->client->request('GET', '/sales/estimates_and_conversion', query: $query);
    }

    public function estimatesAndConversionWithQuery(#[\SensitiveParameter] EstimatesAndConversionQuery $query): mixed
    {
        return $this->client->request(
            'GET',
            '/sales/estimates_and_conversion',
            query: $query->toQuery($this->subscriberId()),
        );
    }

    /**
     * Historical argument-based API. Existing optional-ID omission behavior is
     * retained; canonical decimal ID strings are emitted as native integers.
     * Use revenueBySpecialtyWithQuery() for whitespace normalization as well.
     */
    public function revenueBySpecialty(
        DateRange $range,
        #[\SensitiveParameter] int|string|null $businessId = null,
        #[\SensitiveParameter] int|string|null $patientId = null,
    ): mixed {
        $query = ['subscriber_id' => $this->subscriberId(), ...$range->toQuery()];
        if ($businessId !== null && (string) $businessId !== '') {
            $query['businessId'] = Identifier::forApi($businessId);
        }
        if ($patientId !== null && (string) $patientId !== '') {
            $query['patientId'] = Identifier::forApi($patientId);
        }

        return $this->client->request('GET', '/sales/expertise_revenue', query: $query);
    }

    public function revenueBySpecialtyWithQuery(#[\SensitiveParameter] RevenueBySpecialtyQuery $query): mixed
    {
        return $this->client->request(
            'GET',
            '/sales/expertise_revenue',
            query: $query->toQuery($this->subscriberId()),
        );
    }
}
