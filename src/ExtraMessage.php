<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

enum ExtraMessage: string
{
    case APPLIANCE_PICKUP = 'appliance_pickup';

    case AUTHORIZED_SERVICE = 'authorized_service';

    case CUSTOM = 'custom';

    case EXTENDED_RETURN = 'extended_return';

    case EXTENDED_WARRANTY = 'extended_warranty';

    case FREE_ACCESSORIES = 'free_accessories';

    case FREE_CASE = 'free_case';

    case FREE_GIFT = 'free_gift';

    case FREE_INSTALLATION = 'free_installation';

    case FREE_RETURN = 'free_return';

    case GIFT_PACKAGE = 'gift_package';

    case PAY_LATER = 'pay_later';

    case PREMIUM_INSTALLATION = 'premium_installation';

    case SPLIT_PAYMENT = 'split_payment';

    case VOUCHER = 'voucher';

    /**
     * Name of the optional sibling element carrying free text for this message,
     * or null when the message has no accompanying text element.
     */
    public function textTag(): ?string
    {
        return match ($this) {
            self::CUSTOM => 'CUSTOM_TEXT',
            self::FREE_ACCESSORIES => 'FREE_ACCESSORIES_TEXT',
            self::FREE_GIFT => 'FREE_GIFT_TEXT',
            self::VOUCHER => 'VOUCHER_TEXT',
            default => null,
        };
    }
}
