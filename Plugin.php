<?php

namespace App\Vito\Plugins\Romainalcon\VitoDomainsPlugin;

use App\Plugins\AbstractPlugin;
use App\Vito\Plugins\Romainalcon\VitoDomainsPlugin\Http\HostedDomainApiController;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

class Plugin extends AbstractPlugin
{
    protected string $name = 'Hosted Domains API';

    protected string $description = 'Adds REST endpoints to list, add (alias + Let\'s Encrypt), re-check, force-activate and remove the hosted domains of a site.';

    public function boot(): void
    {
        $prefix = 'api/projects/{project}/servers/{server}/sites/{site}/hosted-domains';

        Route::middleware(['api', 'auth:sanctum', 'can-see-project', SubstituteBindings::class])
            ->prefix($prefix)
            ->group(function (): void {
                Route::get('/', [HostedDomainApiController::class, 'index'])
                    ->middleware('ability:read')
                    ->name('api.projects.servers.sites.hosted-domains.index');
                Route::post('/', [HostedDomainApiController::class, 'store'])
                    ->middleware('ability:write')
                    ->name('api.projects.servers.sites.hosted-domains.create');
                Route::get('/{hostedDomain}', [HostedDomainApiController::class, 'show'])
                    ->middleware('ability:read')
                    ->name('api.projects.servers.sites.hosted-domains.show');
                Route::post('/{hostedDomain}/check-dns', [HostedDomainApiController::class, 'checkDns'])
                    ->middleware('ability:write')
                    ->name('api.projects.servers.sites.hosted-domains.check-dns');
                Route::post('/{hostedDomain}/force-activate', [HostedDomainApiController::class, 'forceActivate'])
                    ->middleware('ability:write')
                    ->name('api.projects.servers.sites.hosted-domains.force-activate');
                Route::delete('/{hostedDomain}', [HostedDomainApiController::class, 'destroy'])
                    ->middleware('ability:write')
                    ->name('api.projects.servers.sites.hosted-domains.delete');
            });
    }
}
