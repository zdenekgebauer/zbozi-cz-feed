<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

class SalesVoucher
{
    /**
     * @param string $code voucher code, max 24 characters
     * @param string|null $text description, max 128 characters
     */
    public function __construct(
        public readonly string $code,
        public readonly float $priceWithVoucher,
        public readonly ?\DateTimeInterface $dateFrom = null,
        public readonly ?\DateTimeInterface $dateTo = null,
        public readonly ?string $text = null,
    ) {
        if ($priceWithVoucher < 0 || !is_finite($priceWithVoucher)) {
            throw new \InvalidArgumentException('priceWithVoucher must be a finite non-negative number');
        }
    }
}
