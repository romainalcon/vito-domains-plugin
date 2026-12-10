<?php

namespace App\Vito\Plugins\Romainalcon\VitoDomainsPlugin\Http;

use App\Actions\HostedDomain\ActivateHostedDomain;
use App\Actions\HostedDomain\CreateHostedDomain;
use App\Actions\HostedDomain\DeleteHostedDomain;
use App\Enums\HostedDomainStatus;
use App\Enums\HostedDomainType;
use App\Enums\SslMethod;
use App\Http\Controllers\Controller;
use App\Http\Resources\HostedDomainResource;
use App\Jobs\HostedDomain\CheckDomainJob;
use App\Models\HostedDomain;
use App\Models\Project;
use App\Models\Server;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Http\Response;

class HostedDomainApiController extends Controller
{
    public function index(Project $project, Server $server, Site $site): ResourceCollection
    {
        $this->authorize('viewAny', [HostedDomain::class, $site, $server]);
        $this->validateRoute($project, $server, $site);

        return HostedDomainResource::collection($site->hostedDomains()->simplePaginate(25));
    }

    public function store(Request $request, Project $project, Server $server, Site $site): HostedDomainResource
    {
        $this->authorize('create', [HostedDomain::class, $site, $server]);
        $this->validateRoute($project, $server, $site);

        $hostedDomain = app(CreateHostedDomain::class)->create($site, [
            'domain' => $request->input('domain'),
            'type' => $request->input('type', HostedDomainType::ALIAS->value),
            'ssl_method' => $request->input('ssl_method', SslMethod::LETSENCRYPT->value),
        ]);

        return new HostedDomainResource($hostedDomain);
    }

    public function show(Project $project, Server $server, Site $site, HostedDomain $hostedDomain): HostedDomainResource
    {
        $this->authorize('viewAny', [HostedDomain::class, $site, $server]);
        $this->validateRoute($project, $server, $site);
        $this->assertBelongsToSite($hostedDomain, $site);

        return new HostedDomainResource($hostedDomain);
    }

    public function checkDns(Project $project, Server $server, Site $site, HostedDomain $hostedDomain): HostedDomainResource
    {
        $this->authorize('update', [$hostedDomain, $site, $server]);
        $this->validateRoute($project, $server, $site);
        $this->assertBelongsToSite($hostedDomain, $site);

        $hostedDomain->status = HostedDomainStatus::UPDATING;
        $hostedDomain->save();

        dispatch(new CheckDomainJob($hostedDomain))->onQueue('ssh');

        return new HostedDomainResource($hostedDomain->refresh());
    }

    /**
     * Skips Vito's own DNS/HTTP verification. The caller is responsible for
     * having checked that the domain points to the server.
     */
    public function forceActivate(Project $project, Server $server, Site $site, HostedDomain $hostedDomain): HostedDomainResource
    {
        $this->authorize('update', [$hostedDomain, $site, $server]);
        $this->validateRoute($project, $server, $site);
        $this->assertBelongsToSite($hostedDomain, $site);

        app(ActivateHostedDomain::class)->activate($hostedDomain);

        return new HostedDomainResource($hostedDomain->refresh());
    }

    public function destroy(Project $project, Server $server, Site $site, HostedDomain $hostedDomain): Response
    {
        $this->authorize('delete', [$hostedDomain, $site, $server]);
        $this->validateRoute($project, $server, $site);

        app(DeleteHostedDomain::class)->delete($hostedDomain);

        return response()->noContent();
    }

    private function validateRoute(Project $project, Server $server, Site $site): void
    {
        if ($project->id !== $server->project_id) {
            abort(404, 'Server not found in project');
        }

        if ($site->server_id !== $server->id) {
            abort(404, 'Site not found on server');
        }
    }

    private function assertBelongsToSite(HostedDomain $hostedDomain, Site $site): void
    {
        if ($hostedDomain->site_id !== $site->id) {
            abort(404, 'Domain not found on site');
        }
    }
}
