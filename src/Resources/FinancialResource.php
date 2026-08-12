<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\DTO\Common\DateRange;
use Kelver\Clinicorp\Support\Identifier;

final class FinancialResource extends AbstractResource
{
    public function averageInstallments(DateRange $range, #[\SensitiveParameter] int|string $businessId, ?string $groupBy = 'month'): mixed
    {
        $query = $this->query($range, $businessId, true);
        if ($groupBy !== null && trim($groupBy) !== '') {
            $query['group_by'] = $groupBy;
        }
        return $this->client->request('GET', '/financial/average_installments', query: $query);
    }

    public function cashFlow(DateRange $range, #[\SensitiveParameter] int|string $businessId): mixed
    {
        return $this->client->request('GET', '/financial/list_cash_flow', query: $this->query($range, $businessId, true));
    }

    public function invoices(DateRange $range, #[\SensitiveParameter] int|string|null $businessId = null): mixed
    {
        return $this->client->request('GET', '/financial/list_invoices', query: $this->query($range, $businessId));
    }

    public function payments(DateRange $range, #[\SensitiveParameter] int|string $businessId): mixed
    {
        return $this->client->request('GET', '/financial/list_payments', query: $this->query($range, $businessId, true));
    }

    public function receipts(DateRange $range, #[\SensitiveParameter] int|string|null $businessId = null): mixed
    {
        return $this->client->request('GET', '/financial/list_receipt', query: $this->query($range, $businessId));
    }

    public function summary(DateRange $range, #[\SensitiveParameter] int|string|null $businessId = null): mixed
    {
        return $this->client->request('GET', '/financial/list_summary', query: $this->query($range, $businessId));
    }

    /** @return array<string, scalar> */
    private function query(DateRange $range, #[\SensitiveParameter] int|string|null $businessId = null, bool $required = false): array
    {
        if ($required) {
            Identifier::required($businessId ?? '', 'Business/clinic ID for this financial operation');
        }

        $query = ['subscriber_id' => $this->subscriberId(), ...$range->toQuery()];
        if ($businessId !== null && Identifier::present($businessId)) {
            $query['business_id'] = Identifier::forApi($businessId);
        }
        return $query;
    }
}
