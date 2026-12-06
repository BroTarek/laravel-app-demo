<?php

namespace App\Exceptions\NotFound;

use App\Exceptions\NotFoundException;

final class UserNotFoundException extends NotFoundException
{
    public static function byEmail(string $email): self
    {
        return new self("User with email '{$email}' was not found.");
    }

    public static function byId(int|string $id): self
    {
        return new self("User with ID '{$id}' was not found.");
    }
}
