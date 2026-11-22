<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use App\Providers\ArsipUserProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        // 'App\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // Provider custom untuk login Administrator AQMS lewat tb_arsipuser
        // (lihat App\Providers\ArsipUserProvider untuk detail aturan login-nya).
        Auth::provider('arsipuser', function ($app, array $config) {
            return new ArsipUserProvider($app['hash'], $config['model']);
        });
    }
}
