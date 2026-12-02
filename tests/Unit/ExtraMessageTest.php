<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;

class ExtraMessageTest extends Unit
{
    protected UnitTester $tester;

    public function testTextTag(): void
    {
        $withText = [
            ExtraMessage::CUSTOM->value => 'CUSTOM_TEXT',
            ExtraMessage::FREE_ACCESSORIES->value => 'FREE_ACCESSORIES_TEXT',
            ExtraMessage::FREE_GIFT->value => 'FREE_GIFT_TEXT',
            ExtraMessage::VOUCHER->value => 'VOUCHER_TEXT',
        ];
        foreach (ExtraMessage::cases() as $message) {
            $this->tester->assertSame($withText[$message->value] ?? null, $message->textTag(), $message->value);
        }
    }

    public function testValueIsLowercaseName(): void
    {
        foreach (ExtraMessage::cases() as $message) {
            $this->tester->assertSame(strtolower($message->name), $message->value);
        }
    }
}
