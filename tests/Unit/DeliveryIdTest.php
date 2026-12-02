<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;

class DeliveryIdTest extends Unit
{
    protected UnitTester $tester;

    public function testValueMatchesNameExceptKuryr123(): void
    {
        foreach (DeliveryId::cases() as $deliveryId) {
            if ($deliveryId === DeliveryId::KURYR_123) {
                continue;
            }
            $this->tester->assertSame($deliveryId->name, $deliveryId->value);
        }
        $this->tester->assertSame('123_KURYR', DeliveryId::KURYR_123->value);
    }
}
