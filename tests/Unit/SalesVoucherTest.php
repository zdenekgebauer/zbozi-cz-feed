<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;

class SalesVoucherTest extends Unit
{
    protected UnitTester $tester;

    public function testConstructor(): void
    {
        $dateFrom = new \DateTimeImmutable('2026-01-01');
        $dateTo = new \DateTimeImmutable('2026-01-31');
        $voucher = new SalesVoucher('CODE10', 90.0, $dateFrom, $dateTo, 'text');
        $this->tester->assertSame('CODE10', $voucher->code);
        $this->tester->assertSame(90.0, $voucher->priceWithVoucher);
        $this->tester->assertSame($dateFrom, $voucher->dateFrom);
        $this->tester->assertSame($dateTo, $voucher->dateTo);
        $this->tester->assertSame('text', $voucher->text);
    }

    public function testConstructorRejectsInvalidPrice(): void
    {
        foreach ([-0.01, INF, NAN] as $price) {
            $this->tester->expectThrowable(
                new \InvalidArgumentException('priceWithVoucher must be a finite non-negative number'),
                static function () use ($price): void {
                    new SalesVoucher('CODE', $price);
                },
            );
        }
    }

    public function testConstructorWithDefaults(): void
    {
        $voucher = new SalesVoucher('CODE', 0.0);
        $this->tester->assertNull($voucher->dateFrom);
        $this->tester->assertNull($voucher->dateTo);
        $this->tester->assertNull($voucher->text);
    }
}
