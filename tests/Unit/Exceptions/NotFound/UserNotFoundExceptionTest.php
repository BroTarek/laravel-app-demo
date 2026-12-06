<?php

namespace Tests\Unit\Exceptions\NotFound;

use App\Exceptions\NotFound\UserNotFoundException;
use PHPUnit\Framework\TestCase;

class UserNotFoundExceptionTest extends TestCase
{
    public function test_by_id_names_the_missing_id_with_404(): void
    {
        $exception = UserNotFoundException::byId(42);

        $this->assertSame("User with ID '42' was not found.", $exception->getMessage());
        $this->assertSame(404, $exception->statusCode);
    }

    public function test_by_email_names_the_missing_email_with_404(): void
    {
        $exception = UserNotFoundException::byEmail('ali@example.com');

        $this->assertSame("User with email 'ali@example.com' was not found.", $exception->getMessage());
        $this->assertSame(404, $exception->statusCode);
    }
}
