<?php

namespace App\Providers;

use App\Models\Joueur;
use App\Models\Match1;
use App\Models\Sport;
use App\Policies\JoueurPolicy;
use App\Policies\Match1Policy;
use App\Policies\SportPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Sport::class, SportPolicy::class);
        Gate::policy(Joueur::class, JoueurPolicy::class);
        Gate::policy(Match1::class, Match1Policy::class);

        if ($this->app->environment('production') && str_starts_with(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
