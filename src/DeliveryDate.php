<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

/**
 * DELIVERY_DATE value: number of days until dispatch (0 = in stock, -1 = unknown)
 * or a concrete date for pre-orders.
 *
 * @see https://napoveda.sklik.cz/reklamy/xml-feed/specifikace/
 */
class DeliveryDate
{
    private function __construct(private readonly string $value)
    {
    }

    /** @param int $days number of days until dispatch, must be >= 0 */
    public static function days(int $days): self
    {
        if ($days < 0) {
            throw new \InvalidArgumentException('days must be >= 0');
        }
        return new self((string)$days);
    }

    public static function inStock(): self
    {
        return new self('0');
    }

    public static function onDate(\DateTimeInterface $date): self
    {
        return new self($date->format('Y-m-d'));
    }

    public static function unknown(): self
    {
        return new self('-1');
    }

    public function value(): string
    {
        return $this->value;
    }
}
