<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;

class FeedTest extends Unit
{
    protected UnitTester $tester;

    private string $file = '';

    public function testAddAcceptsUppercaseScheme(): void
    {
        $item = $this->createItem();
        $item->url = 'HTTPS://example.org/product';
        $item->imgUrl = 'Http://example.org/img.jpg';
        $xpath = $this->writeFeed($item);
        $this->tester->assertSame('HTTPS://example.org/product', $this->value($xpath, 'URL'));
        $this->tester->assertSame('Http://example.org/img.jpg', $this->value($xpath, 'IMGURL'));
    }

    public function testAddAcceptsZeroPriceBeforeDiscount(): void
    {
        $item = $this->createItem();
        $item->priceBeforeDiscount = 0.0;
        $this->tester->assertSame('0.00', $this->value($this->writeFeed($item), 'PRICE_BEFORE_DISCOUNT'));
    }

    public function testAddRejectsInvalidPriceBeforeDiscount(): void
    {
        foreach ([-0.01, INF, NAN] as $price) {
            $item = $this->createItem();
            $item->priceBeforeDiscount = $price;
            $this->assertAddThrows($item, 'priceBeforeDiscount must be a finite non-negative number');
        }
    }

    public function testAddRejectsInvalidPriceVat(): void
    {
        foreach ([0.0, -1.0, INF, NAN] as $price) {
            $item = $this->createItem();
            $item->priceVat = $price;
            $this->assertAddThrows($item, 'priceVat must be a finite number greater than zero');
        }
    }

    public function testAddRejectsInvalidUrl(): void
    {
        $invalidUrls = [
            'ftp://example.org/',
            'xhttps://example.org/',
            'example.org/',
            'https://example.org/a b',
            'https://example.org/příliš',
            "https://example.org/\t",
        ];
        foreach ($invalidUrls as $url) {
            $item = $this->createItem();
            $item->url = $url;
            $this->assertAddThrows(
                $item,
                'url must be an http(s) URL without spaces or non-ASCII characters: ' . $url,
            );

            $item = $this->createItem();
            $item->imgUrl = $url;
            $this->assertAddThrows(
                $item,
                'imgUrl must be an http(s) URL without spaces or non-ASCII characters: ' . $url,
            );

            $item = $this->createItem();
            $item->addImgUrlAlternative($url);
            $this->assertAddThrows(
                $item,
                'imgUrlAlternative must be an http(s) URL without spaces or non-ASCII characters: ' . $url,
            );
        }
    }

    public function testAddRejectsMissingRequiredValues(): void
    {
        foreach (['itemId', 'productName', 'description', 'url', 'imgUrl'] as $property) {
            $item = $this->createItem();
            $item->{$property} = '';
            $this->assertAddThrows($item, $property . ' is required');
        }
    }

    public function testAddRequiresOpen(): void
    {
        $this->tester->expectThrowable(
            new \LogicException('output file is not set, call method open'),
            function (): void {
                new Feed()->add($this->createItem());
            },
        );
    }

    public function testCloseRequiresOpen(): void
    {
        $feed = new Feed();
        $feed->open($this->file);
        $feed->close();
        $this->tester->expectThrowable(
            new \LogicException('output file is not set, call method open'),
            static function () use ($feed): void {
                $feed->close();
            },
        );
    }

    public function testCutsLongValues(): void
    {
        $item = $this->createItem();
        $item->product = str_repeat('p', 70);
        $item->productName = str_repeat('n', 300);
        $item->itemGroupId = str_repeat('g', 40);
        $item->customLabel0 = str_repeat('0', 260);
        $item->customLabel1 = str_repeat('1', 260);
        $item->customLabel3 = str_repeat('3', 30);
        $item->addCategoryText(str_repeat('c', 510));
        $item->addExtraMessage(ExtraMessage::CUSTOM, str_repeat('t', 170));
        $item->addSalesVoucher(new SalesVoucher(str_repeat('v', 30), 50.0, text: str_repeat('x', 140)));

        $xpath = $this->writeFeed($item);
        $lengths = [
            'PRODUCT' => 64,
            'PRODUCTNAME' => 255,
            'ITEMGROUP_ID' => 36,
            'CUSTOM_LABEL_0' => 250,
            'CUSTOM_LABEL_1' => 250,
            'CUSTOM_LABEL_3' => 25,
            'CATEGORYTEXT' => 500,
            'CUSTOM_TEXT' => 160,
            'SALES_VOUCHER/z:CODE' => 24,
            'SALES_VOUCHER/z:TEXT' => 128,
        ];
        foreach ($lengths as $path => $length) {
            $this->tester->assertSame($length, mb_strlen($this->value($xpath, $path)), $path);
        }
    }

    public function testCutsMultibyteValuesByCharacters(): void
    {
        $item = $this->createItem();
        $item->productName = str_repeat('a', 254) . 'čřž';
        $item->addCategoryText(str_repeat('ř', 510));

        $xpath = $this->writeFeed($item);
        $this->tester->assertSame(str_repeat('a', 254) . 'č', $this->value($xpath, 'PRODUCTNAME'));
        $this->tester->assertSame(str_repeat('ř', 500), $this->value($xpath, 'CATEGORYTEXT'));
    }

    public function testEscapesCdataEndMarker(): void
    {
        $values = [
            'a ]]> b',
            ']]>',
            ']]>]]>',
            'x]]]>y',
        ];
        foreach ($values as $value) {
            $item = $this->createItem();
            $item->description = $value;
            $item->addParam(new Param('name ' . $value, 'value ' . $value));
            $xpath = $this->writeFeed($item);
            $this->tester->assertSame($value, $this->value($xpath, 'DESCRIPTION'));
            $this->tester->assertSame('name ' . $value, $this->value($xpath, 'PARAM/z:PARAM_NAME'));
            $this->tester->assertSame('value ' . $value, $this->value($xpath, 'PARAM/z:VAL'));
        }
        $this->tester->assertStringContainsString(
            '<DESCRIPTION><![CDATA[x]]]]]><![CDATA[>y]]></DESCRIPTION>',
            (string)file_get_contents($this->file),
        );
    }

    public function testExtraMessageText(): void
    {
        $item = $this->createItem();
        $item->addExtraMessage(ExtraMessage::FREE_GIFT, 'mug');
        $item->addExtraMessage(ExtraMessage::VOUCHER);
        $item->addExtraMessage(ExtraMessage::FREE_RETURN, 'ignored, FREE_RETURN has no text element');

        $xpath = $this->writeFeed($item);
        $this->tester->assertSame(
            ['EXTRA_MESSAGE', 'FREE_GIFT_TEXT', 'EXTRA_MESSAGE', 'EXTRA_MESSAGE'],
            $this->childNames($xpath, 'EXTRA_MESSAGE or self::z:FREE_GIFT_TEXT or self::z:VOUCHER_TEXT'),
        );
        $this->tester->assertSame('mug', $this->value($xpath, 'FREE_GIFT_TEXT'));
    }

    public function testFlushesToFileAfter1000Items(): void
    {
        $feed = new Feed();
        $feed->open($this->file);
        for ($i = 1; $i <= 1000; $i++) {
            $feed->add($this->createItem());
        }
        clearstatcache();
        $this->tester->assertSame(0, filesize($this->file));

        $feed->add($this->createItem());
        clearstatcache();
        $this->tester->assertGreaterThan(0, filesize($this->file));

        $feed->close();
        $xpath = $this->loadFeed();
        $this->tester->assertSame(1001, $this->query($xpath, '/z:SHOP/z:SHOPITEM')->length);
    }

    public function testFullItem(): void
    {
        $item = $this->createItem();
        $item->product = 'Product';
        $item->addImgUrlAlternative('https://example.org/img2.jpg?a=1&b=2');
        $item->addImgUrlAlternative('https://example.org/img3.jpg');
        $item->priceBeforeDiscount = 1500;
        $item->deliveryDate = DeliveryDate::onDate(new \DateTimeImmutable('2026-12-24'));
        $item->addDelivery(new Delivery(DeliveryId::PPL, 99.9, 129));
        $item->addDelivery(new Delivery(DeliveryId::ZASILKOVNA, 0));
        $item->addCategoryText('Elektronika | Mobilní telefony');
        $item->ean = '8594000000001';
        $item->productNo = 'MPN-1';
        $item->manufacturer = 'Manufacturer & Co.';
        $item->addParam(new Param('weight', '1.5', 'kg'));
        $item->addParam(new Param('color', 'red'));
        $item->itemGroupId = 'group-1';
        $item->condition = Condition::REFURBISHED;
        $item->warranty = 24;
        $item->visibility = true;
        $item->customLabel0 = 'label 0';
        $item->customLabel1 = 'label 1';
        $item->customLabel3 = 'label 3';
        $item->addExtraMessage(ExtraMessage::FREE_GIFT, 'mug');
        $item->addExtraMessage(ExtraMessage::FREE_RETURN);
        $item->addSalesVoucher(
            new SalesVoucher(
                'CODE10',
                1099,
                new \DateTimeImmutable('2026-01-01'),
                new \DateTimeImmutable('2026-01-31'),
                'sleva 10 %',
            ),
        );
        $item->addSalesVoucher(new SalesVoucher('FREE', 0));

        $this->writeFeed($item);
        $this->tester->assertSame(
            (string)file_get_contents(__DIR__ . '/../Support/Data/feed.xml'),
            (string)file_get_contents($this->file),
        );
    }

    public function testMinimalItem(): void
    {
        $feed = new Feed();
        $feed->open($this->file);
        $feed->add($this->createItem());
        $feed->close();

        $expected = <<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <SHOP xmlns="http://www.zbozi.cz/ns/offer/1.0">
              <SHOPITEM>
                <ITEM_ID>item-1</ITEM_ID>
                <PRODUCTNAME><![CDATA[Product name]]></PRODUCTNAME>
                <DESCRIPTION><![CDATA[Description]]></DESCRIPTION>
                <URL>https://example.org/product</URL>
                <IMGURL>https://example.org/img.jpg</IMGURL>
                <PRICE_VAT>1234.50</PRICE_VAT>
                <DELIVERY_DATE>0</DELIVERY_DATE>
              </SHOPITEM>
            </SHOP>

            XML;
        $this->tester->assertSame($expected, (string)file_get_contents($this->file));
    }

    public function testOpenTruncatesFile(): void
    {
        file_put_contents($this->file, 'previous content');
        $feed = new Feed();
        $feed->open($this->file);
        $this->tester->assertSame('', file_get_contents($this->file));
        $feed->close();
        $this->tester->assertSame(0, $this->query($this->loadFeed(), '/z:SHOP/z:SHOPITEM')->length);
    }

    public function testStripsTagsFromDescription(): void
    {
        $item = $this->createItem();
        $item->description = '<p>Bold <b>text</b> & more</p>';
        $this->tester->assertSame('Bold text & more', $this->value($this->writeFeed($item), 'DESCRIPTION'));
    }

    public function testVisibility(): void
    {
        $item = $this->createItem();
        $item->visibility = false;
        $this->tester->assertSame('0', $this->value($this->writeFeed($item), 'VISIBILITY'));

        $item->visibility = true;
        $this->tester->assertSame('1', $this->value($this->writeFeed($item), 'VISIBILITY'));

        $item->visibility = null;
        $this->tester->assertSame([], $this->childNames($this->writeFeed($item), 'VISIBILITY'));
    }

    public function testWarrantyIsWrittenOnlyWhenPositive(): void
    {
        $item = $this->createItem();
        foreach ([0, -1] as $warranty) {
            $item->warranty = $warranty;
            $this->tester->assertSame([], $this->childNames($this->writeFeed($item), 'WARRANTY'));
        }
        $item->warranty = 999;
        $this->tester->assertSame('999', $this->value($this->writeFeed($item), 'WARRANTY'));
    }

    protected function _after(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
    }

    protected function _before(): void
    {
        $this->file = (string)tempnam(sys_get_temp_dir(), 'zbozi');
    }

    private function assertAddThrows(Item $item, string $message): void
    {
        $feed = new Feed();
        $feed->open($this->file);
        $this->tester->expectThrowable(
            new \InvalidArgumentException($message),
            static function () use ($feed, $item): void {
                $feed->add($item);
            },
        );
    }

    /** @return list<string> */
    private function childNames(\DOMXPath $xpath, string $filter): array
    {
        $names = [];
        foreach ($this->query($xpath, '/z:SHOP/z:SHOPITEM/*[self::z:' . $filter . ']') as $node) {
            $names[] = $node->nodeName;
        }
        return $names;
    }

    private function createItem(): Item
    {
        return new Item(
            'item-1',
            'Product name',
            'Description',
            'https://example.org/product',
            1234.5,
            DeliveryDate::inStock(),
            'https://example.org/img.jpg',
        );
    }

    private function loadFeed(): \DOMXPath
    {
        $document = new \DOMDocument();
        $this->tester->assertTrue($document->loadXML((string)file_get_contents($this->file)));
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('z', 'http://www.zbozi.cz/ns/offer/1.0');
        return $xpath;
    }

    /** @return \DOMNodeList<\DOMNameSpaceNode|\DOMNode> */
    private function query(\DOMXPath $xpath, string $expression): \DOMNodeList
    {
        $nodes = $xpath->query($expression);
        if ($nodes === false) {
            throw new \LogicException('invalid XPath ' . $expression);
        }
        return $nodes;
    }

    private function value(\DOMXPath $xpath, string $path): string
    {
        $nodes = $this->query($xpath, '/z:SHOP/z:SHOPITEM/z:' . $path);
        $this->tester->assertSame(1, $nodes->length, $path);
        return (string)$nodes->item(0)?->nodeValue;
    }

    private function writeFeed(Item $item): \DOMXPath
    {
        $feed = new Feed();
        $feed->open($this->file);
        $feed->add($item);
        $feed->close();
        return $this->loadFeed();
    }
}
