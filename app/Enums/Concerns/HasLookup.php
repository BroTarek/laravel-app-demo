<?php

namespace App\Enums\Concerns;

use App\DTOs\EnumLookupDto;

trait HasLookup
{
    public function label(): string
    {
        return $this->name;
    }

    /**
     * @return list<EnumLookupDto>
     */
    public static function toLookupList(): array
    {
        return array_map(
            fn (self $case): EnumLookupDto => new EnumLookupDto(
                id: $case->value,
                name: $case->label(),
            ),
            self::cases(),
        );
    }
}
