<?php

namespace App\Providers;

use App\Models\DocumentoSolicitud;
use App\Models\GrupoTaller;
use App\Models\Solicitud;
use App\Models\User;
use App\Policies\DocumentoSolicitudPolicy;
use App\Policies\GrupoTallerPolicy;
use App\Policies\SolicitudPolicy;
use App\Policies\UserPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;
use SocialiteProviders\Microsoft\Provider as MicrosoftProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('pagination.ipss');

        Gate::policy(Solicitud::class, SolicitudPolicy::class);
        Gate::policy(DocumentoSolicitud::class, DocumentoSolicitudPolicy::class);
        Gate::policy(GrupoTaller::class, GrupoTallerPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        Event::listen(function (SocialiteWasCalled $event): void {
            $event->extendSocialite('microsoft', MicrosoftProvider::class);
        });
    }
}
