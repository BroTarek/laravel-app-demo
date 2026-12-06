<?php

namespace App\Enums;

enum SortOption: string
{
    case NameAsc = 'name_asc';
    case NameDesc = 'name_desc';
    case CreatedDesc = 'created_desc';
}
