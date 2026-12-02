<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;

class ItemTest extends Unit
{
    protected UnitTester $tester;

    public function testAddCategoryTextAllowsMax10(): void
    {
        $item = $this->createItem();
        for ($i = 1; $i <= 10; $i++) {
            $item->addCategoryText('category ' . $i);
        }
        $this->tester->assertCount(10, $item->getCategoryTexts());
        $this->tester->expectThrowable(
            new \InvalidArgumentException('Allowed max 10 CATEGORYTEXT items'),
            static function () use ($item): void {
                $item->addCategoryText('category 11');
            },
        );
    }

    public function testAddDeliveryReplacesSameId(): void
    {
        $item = $this->createItem();
        $item->addDelivery(new Delivery(DeliveryId::PPL, 100.0));
        $item->addDelivery(new Delivery(DeliveryId::DPD, 90.0));
        $ppl = new Delivery(DeliveryId::PPL, 80.0);
        $item->addDelivery($ppl);
        $deliveries = $item->getDeliveries();
        $this->tester->assertSame(['PPL', 'DPD'], array_keys($deliveries));
        $this->tester->assertSame($ppl, $deliveries['PPL']);
    }

    public function testAddExtraMessage(): void
    {
        $item = $this->createItem();
        $item->addExtraMessage(ExtraMessage::FREE_GIFT, 'mug');
        $item->addExtraMessage(ExtraMessage::FREE_RETURN);
        $this->tester->assertSame(
            [
                [
                    'message' => ExtraMessage::FREE_GIFT,
                    'text' => 'mug',
                ],
                [
                    'message' => ExtraMessage::FREE_RETURN,
                    'text' => null,
                ],
            ],
            $item->getExtraMessages(),
        );
    }

    public function testAddImgUrlAlternativeAllowsMax20(): void
    {
        $item = $this->createItem();
        for ($i = 1; $i <= 20; $i++) {
            $item->addImgUrlAlternative('https://example.org/' . $i . '.jpg');
        }
        $this->tester->assertCount(20, $item->getImgUrlAlternatives());
        $this->tester->expectThrowable(
            new \InvalidArgumentException('Allowed max 20 IMGURL_ALTERNATIVE items'),
            static function () use ($item): void {
                $item->addImgUrlAlternative('https://example.org/21.jpg');
            },
        );
    }

    public function testAddParam(): void
    {
        $item = $this->createItem();
        $weight = new Param('weight', '1', 'kg');
        $color = new Param('color', 'red');
        $item->addParam($weight);
        $item->addParam($color);
        $this->tester->assertSame([$weight, $color], $item->getParams());
    }

    public function testAddSalesVoucher(): void
    {
        $item = $this->createItem();
        $voucher = new SalesVoucher('CODE', 90.0);
        $item->addSalesVoucher($voucher);
        $this->tester->assertSame([$voucher], $item->getSalesVouchers());
    }

    public function testConstructor(): void
    {
        $deliveryDate = DeliveryDate::inStock();
        $item = new Item(
            'id',
            'name',
            'description',
            'https://example.org/',
            100.0,
            $deliveryDate,
            'https://example.org/i.jpg',
        );
        $this->tester->assertSame('id', $item->itemId);
        $this->tester->assertSame('name', $item->productName);
        $this->tester->assertSame('description', $item->description);
        $this->tester->assertSame('https://example.org/', $item->url);
        $this->tester->assertSame(100.0, $item->priceVat);
        $this->tester->assertSame($deliveryDate, $item->deliveryDate);
        $this->tester->assertSame('https://example.org/i.jpg', $item->imgUrl);
        $this->tester->assertSame([], $item->getCategoryTexts());
        $this->tester->assertSame([], $item->getDeliveries());
        $this->tester->assertSame([], $item->getExtraMessages());
        $this->tester->assertSame([], $item->getImgUrlAlternatives());
        $this->tester->assertSame([], $item->getParams());
        $this->tester->assertSame([], $item->getSalesVouchers());
    }

    private function createItem(): Item
    {
        return new Item(
            'id',
            'name',
            'description',
            'https://example.org/',
            100.0,
            DeliveryDate::inStock(),
            'https://example.org/i.jpg',
        );
    }
}
