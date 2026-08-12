<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Product;

use DateTimeInterface;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Support\Date;

final readonly class ProductOrderItem
{
    public function __construct(
        #[\SensitiveParameter] public string $code,
        #[\SensitiveParameter] public string $name,
        public int|float $quantity,
        public int|float $unitPrice,
        public string $unitOfMeasurement,
        #[\SensitiveParameter] public ?string $description = null,
        #[\SensitiveParameter] public ?string $brand = null,
        public DateTimeInterface|string|null $expirationDate = null,
        #[\SensitiveParameter] public ?string $lot = null,
        #[\SensitiveParameter] public ?string $notes = null,
        #[\SensitiveParameter] public ?string $storageLocation = null,
        #[\SensitiveParameter] public ?string $supplier = null,
    ) {
        if (trim($this->code) === '' || trim($this->name) === '' || trim($this->unitOfMeasurement) === '') {
            throw new ValidationException('Product order item code, name and unit of measurement are required.');
        }
    }

    /** @return array<string,mixed> */
    public function toPayload(): array
    {
        $payload = [
            'code' => $this->code,
            'name' => $this->name,
            'quantity' => $this->quantity,
            'unitPrice' => $this->unitPrice,
            'unitOfMeasurement' => $this->unitOfMeasurement,
        ];
        foreach ([
            'description' => $this->description,
            'brand' => $this->brand,
            'lot' => $this->lot,
            'notes' => $this->notes,
            'storageLocation' => $this->storageLocation,
            'supplier' => $this->supplier,
        ] as $key => $value) {
            if ($value !== null && trim($value) !== '') {
                $payload[$key] = $value;
            }
        }
        if ($this->expirationDate !== null) {
            $payload['expirationDate'] = Date::ymd($this->expirationDate);
        }

        return $payload;
    }
}
