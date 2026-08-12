<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\DTO\Common\DateRange;
use Kelver\Clinicorp\Support\Identifier;

final class EstimatesResource extends AbstractResource
{
    public function get(#[\SensitiveParameter] int|string $treatmentId): mixed
    {
        self::assertIdentifier($treatmentId, 'Treatment ID');

        return $this->client->request('GET', '/estimates/get', query: [
            'subscriber_id' => $this->subscriberId(),
            'treatment_id' => Identifier::forApi($treatmentId),
        ]);
    }

    public function list(DateRange $range, #[\SensitiveParameter] int|string|null $clinicId = null): mixed
    {
        $query = ['subscriber_id' => $this->subscriberId(), ...$range->toQuery()];
        if ($clinicId !== null && Identifier::present($clinicId)) {
            $query['clinic_id'] = Identifier::forApi($clinicId);
        }

        return $this->client->request('GET', '/estimates/list', query: $query);
    }
}
