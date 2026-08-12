<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\DTO\Common\DateRange;

final class AnalyticsResource extends AbstractResource
{
    public function results(DateRange $range): mixed
    {
        return $this->client->request('GET', '/analytics/list_results', query: [
            'subscriber_id' => $this->subscriberId(),
            ...$range->toQuery(),
        ]);
    }
}
