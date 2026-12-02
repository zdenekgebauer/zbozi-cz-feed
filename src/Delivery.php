<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

class Delivery
{
    /**
     * @param float $price price incl. VAT for prepaid delivery
     * @param float|null $priceCod price incl. VAT for cash on delivery; null when COD is not available
     */
    public function __construct(
        public readonly DeliveryId $id,
        public readonly float $price,
        public readonly ?float $priceCod = null,
    ) {
        if ($price < 0 || !is_finite($price)) {
            throw new \InvalidArgumentException('price must be a finite non-negative number');
        }
        if ($priceCod !== null && ($priceCod < 0 || !is_finite($priceCod))) {
            throw new \InvalidArgumentException('priceCod must be a finite non-negative number');
        }
    }
}
