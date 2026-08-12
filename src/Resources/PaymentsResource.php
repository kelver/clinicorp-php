<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\DTO\Common\DateRange;
use Kelver\Clinicorp\DTO\Payment\HealthInsuranceClaimsQuery;
use Kelver\Clinicorp\DTO\Payment\PaymentListQuery;

final class PaymentsResource extends AbstractResource
{
    /**
     * Historical argument-based API. Its serialization semantics are retained
     * for backward compatibility; use listWithQuery() for stricter whitespace
     * handling through PaymentListQuery.
     */
    public function list(
        DateRange $range,
        ?string $dateType = null,
        bool $amountWithDiscounts = false,
        bool $includeTotalAmount = false,
    ): mixed {
        $query = ['subscriber_id' => $this->subscriberId(), ...$range->toQuery()];
        if ($dateType !== null && $dateType !== '') {
            $query['date_type'] = $dateType;
        }
        if ($amountWithDiscounts) {
            $query['get_amount_with_discounts'] = 'X';
        }
        if ($includeTotalAmount) {
            $query['include_total_amount'] = 'X';
        }

        return $this->client->request('GET', '/payment/list', query: $query);
    }

    public function listWithQuery(PaymentListQuery $query): mixed
    {
        return $this->client->request(
            'GET',
            '/payment/list',
            query: $query->toQuery($this->subscriberId()),
        );
    }

    /**
     * Historical argument-based API. Blank strings continue to be serialized
     * as before; use healthInsuranceClaimsWithQuery() for fail-fast validation.
     */
    public function healthInsuranceClaims(DateRange $range, string $type = 'ALL'): mixed
    {
        return $this->client->request('GET', '/payment/list_reconcile_claim', query: [
            'subscriber_id' => $this->subscriberId(),
            ...$range->toQuery(),
            'type' => $type,
        ]);
    }

    public function healthInsuranceClaimsWithQuery(HealthInsuranceClaimsQuery $query): mixed
    {
        return $this->client->request(
            'GET',
            '/payment/list_reconcile_claim',
            query: $query->toQuery($this->subscriberId()),
        );
    }
}
