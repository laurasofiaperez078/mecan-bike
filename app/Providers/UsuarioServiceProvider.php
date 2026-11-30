<?php

namespace App\Providers;

use App\Interfaces\UsuarioInterface;
use App\Repositories\UsuarioRepository;
use Illuminate\Support\ServiceProvider;

class UsuarioServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            UsuarioInterface::class,
            UsuarioRepository::class
        );
    }

    public function boot(): void
    {
        //
    }
}
