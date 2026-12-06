<?php

namespace App\DTOs;

final readonly class EnumLookupDto
{
    public function __construct(
        public int|string $id,
        public string $name,
    ) {}
}
