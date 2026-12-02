<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

enum Condition: string
{
    case NEW = 'new';

    case OPEN_BOX = 'open_box';

    case REFURBISHED = 'refurbished';

    case USED = 'used';
}
