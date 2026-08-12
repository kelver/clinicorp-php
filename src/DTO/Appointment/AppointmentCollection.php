<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Appointment;

use Countable;
use IteratorAggregate;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Traversable;

/** @implements IteratorAggregate<int, Appointment> */
final readonly class AppointmentCollection implements Countable, IteratorAggregate
{
    /** @param list<Appointment> $items */
    public function __construct(public array $items)
    {
        foreach ($this->items as $item) {
            if (! $item instanceof Appointment) {
                throw new ValidationException('AppointmentCollection accepts only Appointment instances.');
            }
        }
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function first(): ?Appointment
    {
        return $this->items[0] ?? null;
    }

    /** @return Traversable<int, Appointment> */
    public function getIterator(): Traversable
    {
        yield from $this->items;
    }
}
