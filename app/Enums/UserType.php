<?php

namespace App\Enums;

enum UserType: string
{
    case Customer = 'customer';
    case Host = 'host';
    case Admin = 'admin';
}
