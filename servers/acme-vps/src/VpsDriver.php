<?php

namespace Modules\Acme\Vps;

use App\Domain\Services\Models\Service;
use App\Platform\Contracts\StoresConnectionsInCore;
use App\Platform\Http\RemoteHttp;
use App\Platform\Provisioning\Connections\ManagesServerConnections;
use App\Platform\Provisioning\Connections\ServerConnection;
use App\Platform\Provisioning\ProvisionerConfigField;
use App\Platform\Provisioning\ServiceContext;
use App\Platform\Provisioning\Support\AbstractProvisioner;
use Illuminate\Http\Client\PendingRequest;

class VpsDriver extends AbstractProvisioner implements StoresConnectionsInCore
{
    use ManagesServerConnections;

    /** Fields of the server form in Configuration > Servers; the token is stored encrypted. */
    public function connectionFields(): array
    {
        return [
            new ProvisionerConfigField('hostname', 'text', 'API host', 'For example api.acme.test.', required: true),
            new ProvisionerConfigField('api_token', 'password', 'API token', required: true),
        ];
    }

    /** "Test" button of the server list. */
    public function probeConnection(ServerConnection $connection): array
    {
        app(RemoteHttp::class)->request('acme-vps:'.$connection->id)
            ->baseUrl('https://'.$connection->hostname)
            ->withToken((string) $connection->credential('api_token'))
            ->get('account')->throw();

        return ['ok' => true, 'message' => null];
    }

    public function provision(int $serviceId, array $options = []): array
    {
        $vm = $this->api($this->context($serviceId))->post('vms', ['hostname' => $options['hostname']])->throw();

        return ['vm_id' => $vm['id'], 'ipv4' => $vm['ipv4']];
    }

    public function serviceState(int $serviceId): array
    {
        return Service::query()->findOrFail($serviceId)->provision_data ?? [];
    }

    public function terminate(int $serviceId): void
    {
        $context = $this->context($serviceId);
        $this->api($context)->delete('vms/'.$context->data('vm_id'))->throw();
    }

    /** The service's server, every request recorded in the module call log. */
    private function api(ServiceContext $context): PendingRequest
    {
        return $context->http()
            ->baseUrl('https://'.$context->connectionValue('hostname'))
            ->withToken((string) $context->connectionValue('api_token'));
    }
}
