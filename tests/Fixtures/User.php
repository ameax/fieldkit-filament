<?php

namespace Ameax\FieldkitFilament\Tests\Fixtures;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Orchestra\Testbench\Factories\UserFactory;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory;

    protected $table = 'users';

    protected $guarded = [];

    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    /**
     * Testbench UserFactory builds the model configured as auth.providers.users.model (set in TestCase).
     */
    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }
}
