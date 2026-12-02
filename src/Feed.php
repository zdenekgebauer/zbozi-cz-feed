<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

/**
 * @see https://napoveda.sklik.cz/reklamy/xml-feed/specifikace/
 */
class Feed extends \XMLWriter
{
    private const string NAMESPACE = 'http://www.zbozi.cz/ns/offer/1.0';

    private string $file = '';

    private int $itemCounter = 0;

    public function add(Item $item): void
    {
        if ($this->file === '') {
            throw new \LogicException('output file is not set, call method open');
        }

        $this->assertValidItem($item);

        $this->startElement('SHOPITEM');
        $this->writeElement('ITEM_ID', $item->itemId);
        $this->writeElementIfNotNull('PRODUCT', $item->product, 64);
        $this->writeElementCData('PRODUCTNAME', $this->cut($item->productName, 255));
        $this->writeElementCData('DESCRIPTION', strip_tags($item->description));
        $this->writeElement('URL', $item->url);
        $this->writeElement('IMGURL', $item->imgUrl);
        foreach ($item->getImgUrlAlternatives() as $imgUrl) {
            $this->writeElement('IMGURL_ALTERNATIVE', $imgUrl);
        }
        $this->writeElement('PRICE_VAT', $this->formatPrice($item->priceVat));
        $this->writeElementPriceIfNotNull('PRICE_BEFORE_DISCOUNT', $item->priceBeforeDiscount);
        $this->writeElement('DELIVERY_DATE', $item->deliveryDate->value());
        foreach ($item->getDeliveries() as $delivery) {
            $this->startElement('DELIVERY');
            $this->writeElement('DELIVERY_ID', $delivery->id->value);
            $this->writeElement('DELIVERY_PRICE', $this->formatPrice($delivery->price));
            $this->writeElementPriceIfNotNull('DELIVERY_PRICE_COD', $delivery->priceCod);
            $this->endElement();
        }
        foreach ($item->getCategoryTexts() as $categoryText) {
            $this->writeElement('CATEGORYTEXT', $this->cut($categoryText, 500));
        }
        $this->writeElementIfNotNull('EAN', $item->ean);
        $this->writeElementIfNotNull('PRODUCTNO', $item->productNo);
        $this->writeElementIfNotNull('MANUFACTURER', $item->manufacturer);
        foreach ($item->getParams() as $param) {
            $this->startElement('PARAM');
            $this->writeElementCData('PARAM_NAME', $param->name);
            $this->writeElementCData('VAL', $param->value);
            $this->writeElementIfNotNull('UNIT', $param->unit);
            $this->endElement();
        }
        $this->writeElementIfNotNull('ITEMGROUP_ID', $item->itemGroupId, 36);
        $this->writeElementIfNotNull('CONDITION', $item->condition?->value);
        $this->writeElementIfPositive('WARRANTY', $item->warranty);
        if ($item->visibility !== null) {
            $this->writeElement('VISIBILITY', $item->visibility ? '1' : '0');
        }
        $this->writeElementCDataIfNotNull('CUSTOM_LABEL_0', $item->customLabel0, 250);
        $this->writeElementCDataIfNotNull('CUSTOM_LABEL_1', $item->customLabel1, 250);
        $this->writeElementCDataIfNotNull('CUSTOM_LABEL_3', $item->customLabel3, 25);
        foreach ($item->getExtraMessages() as $extraMessage) {
            $this->writeElement('EXTRA_MESSAGE', $extraMessage['message']->value);
            $textTag = $extraMessage['message']->textTag();
            if ($textTag !== null && $extraMessage['text'] !== null) {
                $this->writeElementCData($textTag, $this->cut($extraMessage['text'], 160));
            }
        }
        foreach ($item->getSalesVouchers() as $salesVoucher) {
            $this->startElement('SALES_VOUCHER');
            $this->writeElement('CODE', $this->cut($salesVoucher->code, 24));
            $this->writeElement('PRICE_WITH_VOUCHER', $this->formatPrice($salesVoucher->priceWithVoucher));
            $this->writeElementDateIfNotNull('DATE_FROM', $salesVoucher->dateFrom);
            $this->writeElementDateIfNotNull('DATE_TO', $salesVoucher->dateTo);
            $this->writeElementCDataIfNotNull('TEXT', $salesVoucher->text, 128);
            $this->endElement();
        }
        $this->endElement(); // SHOPITEM

        $this->itemCounter++;
        if ($this->itemCounter > 1000) {
            file_put_contents($this->file, $this->flush(), FILE_APPEND);
            $this->itemCounter = 0;
        }
    }

    public function close(): void
    {
        if ($this->file === '') {
            throw new \LogicException('output file is not set, call method open');
        }

        $this->endElement(); // SHOP
        $this->endDocument();

        file_put_contents($this->file, $this->flush(), FILE_APPEND);
        $this->file = '';
    }

    public function open(string $xmlFile): void
    {
        file_put_contents($xmlFile, '');

        $this->file = $xmlFile;
        $this->openMemory();
        $this->startDocument('1.0', 'UTF-8');
        $this->setIndent(true);
        $this->setIndentString('  ');
        $this->startElement('SHOP');
        $this->writeAttribute('xmlns', self::NAMESPACE);

        $this->itemCounter = 0;
    }

    private function assertValidItem(Item $item): void
    {
        if ($item->itemId === '') {
            throw new \InvalidArgumentException('itemId is required');
        }
        if ($item->productName === '') {
            throw new \InvalidArgumentException('productName is required');
        }
        if ($item->description === '') {
            throw new \InvalidArgumentException('description is required');
        }
        if ($item->url === '') {
            throw new \InvalidArgumentException('url is required');
        }
        if ($item->imgUrl === '') {
            throw new \InvalidArgumentException('imgUrl is required');
        }
        if ($item->priceVat <= 0 || !is_finite($item->priceVat)) {
            throw new \InvalidArgumentException('priceVat must be a finite number greater than zero');
        }
        $priceBeforeDiscount = $item->priceBeforeDiscount;
        if ($priceBeforeDiscount !== null && ($priceBeforeDiscount < 0 || !is_finite($priceBeforeDiscount))) {
            throw new \InvalidArgumentException('priceBeforeDiscount must be a finite non-negative number');
        }
        $this->assertValidUrl('url', $item->url);
        $this->assertValidUrl('imgUrl', $item->imgUrl);
        foreach ($item->getImgUrlAlternatives() as $imgUrl) {
            $this->assertValidUrl('imgUrlAlternative', $imgUrl);
        }
    }

    /**
     * Guards against zbozi.cz "nepovolené znaky v URL": only http(s) URLs without
     * whitespace, control characters or non-ASCII (e.g. Czech diacritics) are allowed.
     */
    private function assertValidUrl(string $name, string $url): void
    {
        if (preg_match('#^https?://#i', $url) !== 1 || preg_match('/[^\x21-\x7E]/', $url) === 1) {
            throw new \InvalidArgumentException(
                $name . ' must be an http(s) URL without spaces or non-ASCII characters: ' . $url,
            );
        }
    }

    private function cut(string $value, int $maxLength): string
    {
        return mb_substr($value, 0, $maxLength, 'UTF-8');
    }

    private function formatPrice(float $price): string
    {
        return number_format($price, 2, '.', '');
    }

    private function writeElementCData(string $name, string $content): void
    {
        $this->startElement($name);
        // "]]>" would end the section early, so it is split across two adjacent CDATA sections
        $parts = explode(']]>', $content);
        $last = count($parts) - 1;
        foreach ($parts as $index => $part) {
            $this->writeCdata(($index > 0 ? '>' : '') . $part . ($index < $last ? ']]' : ''));
        }
        $this->endElement();
    }

    private function writeElementCDataIfNotNull(string $name, ?string $content, ?int $maxLength = null): void
    {
        if ($content !== null) {
            $this->writeElementCData($name, $maxLength !== null ? $this->cut($content, $maxLength) : $content);
        }
    }

    private function writeElementDateIfNotNull(string $name, ?\DateTimeInterface $date): void
    {
        if ($date instanceof \DateTimeInterface) {
            $this->writeElement($name, $date->format('Y-m-d'));
        }
    }

    private function writeElementIfNotNull(string $name, ?string $content, ?int $maxLength = null): void
    {
        if ($content !== null) {
            $this->writeElement($name, $maxLength !== null ? $this->cut($content, $maxLength) : $content);
        }
    }

    private function writeElementIfPositive(string $name, ?int $content): void
    {
        if ($content !== null && $content > 0) {
            $this->writeElement($name, (string)$content);
        }
    }

    private function writeElementPriceIfNotNull(string $name, ?float $price): void
    {
        if ($price !== null) {
            $this->writeElement($name, $this->formatPrice($price));
        }
    }
}
