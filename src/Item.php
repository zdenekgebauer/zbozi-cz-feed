<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

use function count;

/**
 * @see https://napoveda.sklik.cz/reklamy/xml-feed/specifikace/
 */
class Item
{
    public ?Condition $condition = null;

    public ?string $customLabel0 = null;

    public ?string $customLabel1 = null;

    public ?string $customLabel3 = null;

    /** GTIN: 8, 12, 13 or 14 digits */
    public ?string $ean = null;

    /** groups product variants, max 36 characters */
    public ?string $itemGroupId = null;

    public ?string $manufacturer = null;

    public ?float $priceBeforeDiscount = null;

    /** short search-result display name, max 64 characters */
    public ?string $product = null;

    /** manufacturer part number (MPN) */
    public ?string $productNo = null;

    /** false = hidden (VISIBILITY 0), true/null = shown */
    public ?bool $visibility = null;

    /** warranty length in months (999 = lifetime) */
    public ?int $warranty = null;

    /** @var array<string> */
    private array $categoryTexts = [];

    /** @var array<Delivery> */
    private array $deliveries = [];

    /** @var array<array{message: ExtraMessage, text: string|null}> */
    private array $extraMessages = [];

    /** @var array<string> */
    private array $imgUrlAlternatives = [];

    /** @var array<Param> */
    private array $params = [];

    /** @var array<SalesVoucher> */
    private array $salesVouchers = [];

    /** @param float $priceVat final price in CZK including VAT */
    public function __construct(
        public string $itemId,
        public string $productName,
        public string $description,
        public string $url,
        public float $priceVat,
        public DeliveryDate $deliveryDate,
        public string $imgUrl,
    ) {
    }

    public function addCategoryText(string $categoryText): void
    {
        if (count($this->categoryTexts) >= 10) {
            throw new \InvalidArgumentException('Allowed max 10 CATEGORYTEXT items');
        }
        $this->categoryTexts[] = $categoryText;
    }

    public function addDelivery(Delivery $delivery): void
    {
        $this->deliveries[$delivery->id->value] = $delivery;
    }

    public function addExtraMessage(ExtraMessage $message, ?string $text = null): void
    {
        $this->extraMessages[] = [
            'message' => $message,
            'text' => $text,
        ];
    }

    public function addImgUrlAlternative(string $imgUrl): void
    {
        if (count($this->imgUrlAlternatives) >= 20) {
            throw new \InvalidArgumentException('Allowed max 20 IMGURL_ALTERNATIVE items');
        }
        $this->imgUrlAlternatives[] = $imgUrl;
    }

    public function addParam(Param $param): void
    {
        $this->params[] = $param;
    }

    public function addSalesVoucher(SalesVoucher $salesVoucher): void
    {
        $this->salesVouchers[] = $salesVoucher;
    }

    /** @return array<string> */
    public function getCategoryTexts(): array
    {
        return $this->categoryTexts;
    }

    /** @return array<Delivery> */
    public function getDeliveries(): array
    {
        return $this->deliveries;
    }

    /** @return array<array{message: ExtraMessage, text: string|null}> */
    public function getExtraMessages(): array
    {
        return $this->extraMessages;
    }

    /** @return array<string> */
    public function getImgUrlAlternatives(): array
    {
        return $this->imgUrlAlternatives;
    }

    /** @return array<Param> */
    public function getParams(): array
    {
        return $this->params;
    }

    /** @return array<SalesVoucher> */
    public function getSalesVouchers(): array
    {
        return $this->salesVouchers;
    }
}
