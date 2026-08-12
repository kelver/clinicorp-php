<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Product;

use DateTimeInterface;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Support\Date;
use Kelver\Clinicorp\Support\Identifier;

final readonly class CreateProductOrderData
{
    /** @param list<ProductOrderItem> $products */
    public function __construct(
        #[\SensitiveParameter] public int|string $clinic,
        #[\SensitiveParameter] public string $orderCode,
        public DateTimeInterface|string $orderDate,
        #[\SensitiveParameter] public array $products,
    ) {
        if (! Identifier::present($this->clinic) || trim($this->orderCode) === '') {
            throw new ValidationException('Product order clinic and order code are required.');
        }
        if ($this->products === []) {
            throw new ValidationException('Product order requires at least one product.');
        }
        foreach ($this->products as $item) {
            if (! $item instanceof ProductOrderItem) {
                throw new ValidationException('Every product order item must be a ProductOrderItem.');
            }
        }
    }

    /** @return array<string,mixed> */
    public function toPayload(): array
    {
        return [
            'clinic' => Identifier::forApi($this->clinic),
            'orderCode' => $this->orderCode,
            'orderDate' => Date::ymd($this->orderDate),
            'products' => array_map(static fn (ProductOrderItem $item): array => $item->toPayload(), $this->products),
        ];
    }
}
