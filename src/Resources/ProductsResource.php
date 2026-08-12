<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\DTO\Product\CreateProductOrderData;

final class ProductsResource extends AbstractResource
{
    public function createOrder(CreateProductOrderData $data): mixed
    {
        return $this->client->request('POST', '/products/orders', json: $data->toPayload());
    }
}
