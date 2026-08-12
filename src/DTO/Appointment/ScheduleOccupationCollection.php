<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Appointment;

use Countable;
use IteratorAggregate;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Traversable;

/** @implements IteratorAggregate<int, ScheduleOccupation> */
final readonly class ScheduleOccupationCollection implements Countable, IteratorAggregate
{
    /** @param list<ScheduleOccupation> $items */
    public function __construct(public array $items)
    {
        foreach ($this->items as $item) {
            if (! $item instanceof ScheduleOccupation) {
                throw new ValidationException('ScheduleOccupationCollection accepts only ScheduleOccupation instances.');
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

    public function first(): ?ScheduleOccupation
    {
        return $this->items[0] ?? null;
    }

    /** @return Traversable<int, ScheduleOccupation> */
    public function getIterator(): Traversable
    {
        yield from $this->items;
    }
}
