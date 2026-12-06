<?php

namespace App\Enums;

use App\Enums\Concerns\HasLookup;

enum UserType: int
{
    use HasLookup;

    case Admin = 3;

}
