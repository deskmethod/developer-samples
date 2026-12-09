<?php

namespace Modules\Acme\Vps;

use App\Domain\Services\Models\Service;
use App\Platform\Provisioning\Support\AbstractProvisioner;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class VpsDriver extends AbstractProvisioner
{
    public function provision(int $serviceId, array $options = []): array
    {
        $vm = $this->api()->post('vms', ['hostname' => $options['hostname']])->throw();

        return ['vm_id' => $vm['id'], 'ipv4' => $vm['ipv4']];
    }

    public function serviceState(int $serviceId): array
    {
        return Service::query()->findOrFail($serviceId)->provision_data ?? [];
    }

    public function terminate(int $serviceId): void
    {
        $vmId = Service::query()->findOrFail($serviceId)->provision_data['vm_id'];
        $this->api()->delete('vms/'.$vmId)->throw();
    }

    private function api(): PendingRequest
    {
        return Http::baseUrl('https://api.acme.test')->withToken(config('services.acme.token'));
    }
}
