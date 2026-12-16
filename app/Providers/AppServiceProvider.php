<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config(['database.connections.mysql.timezone' => '+00:00']);
    }

    public function boot(): void
    {
        Gate::define('moderate', fn (User $user) => $user->role === Role::Moderator);
    }
}
