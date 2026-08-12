<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\DTO\Common\DateRange;
use Kelver\Clinicorp\Support\Identifier;

final class OperationalResource extends AbstractResource
{
    public function missGoals(DateRange $range, #[\SensitiveParameter] int|string|null $businessId = null): mixed
    {
        $query = ['subscriber_id' => $this->subscriberId(), ...$range->toQuery(), 'isAPI' => 'X'];
        if ($businessId !== null && Identifier::present($businessId)) {
            $query['business_id'] = Identifier::forApi($businessId);
        }
        return $this->client->request('GET', '/operational/list_misses_goals', query: $query);
    }

    public function salesGoals(DateRange $range, #[\SensitiveParameter] int|string $businessId): mixed
    {
        Identifier::required($businessId, 'Business/clinic ID for sales goals');

        return $this->client->request('GET', '/operational/list_sales_goals', query: [
            'subscriber_id' => $this->subscriberId(),
            ...$range->toQuery(),
            'isAPI' => 'X',
            'business_id' => Identifier::forApi($businessId),
        ]);
    }
}
