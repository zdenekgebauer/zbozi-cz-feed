<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;

class ParamTest extends Unit
{
    protected UnitTester $tester;

    public function testConstructor(): void
    {
        $param = new Param('weight', '1.5', 'kg');
        $this->tester->assertSame('weight', $param->name);
        $this->tester->assertSame('1.5', $param->value);
        $this->tester->assertSame('kg', $param->unit);
    }

    public function testConstructorWithoutUnit(): void
    {
        $this->tester->assertNull(new Param('color', 'red')->unit);
    }
}
