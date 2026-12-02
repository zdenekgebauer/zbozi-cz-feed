<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;

class ConditionTest extends Unit
{
    protected UnitTester $tester;

    public function testValues(): void
    {
        $this->tester->assertSame(
            ['new', 'open_box', 'refurbished', 'used'],
            array_map(static fn(Condition $condition): string => $condition->value, Condition::cases()),
        );
    }
}
