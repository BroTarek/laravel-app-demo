<?php

namespace App\Models\User;

// TODO: re-enable once the users table has `status` and `type` columns.
// use App\DTOs\Params\User\UserQueryParams;
// use App\Enums\SortOption;
// use App\Enums\UserStatus;
// use App\Enums\UserType;
// use Illuminate\Database\Eloquent\Builder;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// TODO: add 'status', 'type' back to Fillable once the columns exist.
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
#[UseFactory(UserFactory::class)]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            // TODO: re-enable once the columns exist.
            // 'status' => UserStatus::class,
            // 'type' => UserType::class,
        ];
    }

    // Reference implementation of the query-params + enum filter pattern.
    // TODO: re-enable once the users table has `status` and `type` columns.
    //
    // /**
    //  * @param  Builder<User>  $query
    //  * @return Builder<User>
    //  */
    // public function scopeFilter(Builder $query, UserQueryParams $params): Builder
    // {
    //     return $query
    //         ->when($params->search, fn (Builder $q, string $search) => $q->where(function (Builder $sub) use ($search): void {
    //             $sub->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
    //                 ->orWhereRaw('LOWER(email) LIKE ?', ["%{$search}%"]);
    //         }))
    //         ->when($params->status, fn (Builder $q, UserStatus $status) => $q->where('status', $status))
    //         ->when($params->type, fn (Builder $q, UserType $type) => $q->where('type', $type))
    //         ->when($params->sort, fn (Builder $q, SortOption $sort) => match ($sort) {
    //             SortOption::NameAsc => $q->orderBy('name', 'asc'),
    //             SortOption::NameDesc => $q->orderBy('name', 'desc'),
    //             SortOption::CreatedDesc => $q->orderBy('created_at', 'desc'),
    //         }, fn (Builder $q) => $q->latest());
    // }
}
