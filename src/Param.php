<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

class Param
{
    public function __construct(
        public readonly string $name,
        public readonly string $value,
        public readonly ?string $unit = null,
    ) {
    }
}
