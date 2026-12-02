<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;

class DeliveryDateTest extends Unit
{
    protected UnitTester $tester;

    public function testDays(): void
    {
        $this->tester->assertSame('0', DeliveryDate::days(0)->value());
        $this->tester->assertSame('14', DeliveryDate::days(14)->value());
    }

    public function testDaysRejectsNegative(): void
    {
        $this->tester->expectThrowable(
            new \InvalidArgumentException('days must be >= 0'),
            static function (): void {
                DeliveryDate::days(-1);
            },
        );
    }

    public function testInStock(): void
    {
        $this->tester->assertSame('0', DeliveryDate::inStock()->value());
    }

    public function testOnDate(): void
    {
        $date = new \DateTimeImmutable('2026-12-24 18:30:00');
        $this->tester->assertSame('2026-12-24', DeliveryDate::onDate($date)->value());
    }

    public function testUnknown(): void
    {
        $this->tester->assertSame('-1', DeliveryDate::unknown()->value());
    }
}
