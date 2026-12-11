<?php

namespace Modules\Acme\Dns;

use App\Platform\Dns\DnsConfigField;
use App\Platform\Dns\Support\AbstractDnsDriver;
use App\Platform\Http\RemoteHttp;
use App\Platform\Registrars\DnsRecord;
use Illuminate\Http\Client\ConnectionException;

class AcmeDnsDriver extends AbstractDnsDriver
{
    public static function definition(): array
    {
        return ['fields' => [new DnsConfigField('api_token', 'password', 'API token', required: true)]];
    }

    public function testConnection(): void
    {
        $this->call('GET', 'account');
    }

    public function hostedNameservers(): array
    {
        return $this->nameserversOr(['ns1.acme-dns.test', 'ns2.acme-dns.test']);
    }

    public function listRecords(string $domain): array
    {
        $rows = array_filter($this->call('GET', "zones/$domain/records"), fn (array $row) => $row['type'] !== 'SOA');

        return array_values(array_map(fn (array $row) => DnsRecord::fromArray($row), $rows)); // name, type, value, ttl, prio, id
    }

    public function applyRecordChanges(string $domain, array $changes): void
    {
        $this->call('POST', "zones/$domain/changes", $changes); // Acme accepts add / update / remove as is
    }

    public function ensureZone(string $domain, array $options = []): string
    {
        return (string) $this->call('PUT', "zones/$domain")['id']; // PUT returns the existing zone
    }

    public function deleteZone(string $domain): void
    {
        $this->call('DELETE', "zones/$domain", ignore: [404]);
    }

    private function call(string $method, string $path, array $body = [], array $ignore = []): array
    {
        try {
            // Recorded in the module call log (scope `<driver>:<connection id>`).
            $response = app(RemoteHttp::class)->logged('acme-dns:'.($this->connection->id ?? 'default'))
                ->baseUrl('https://api.acme-dns.test')
                ->withToken($this->credential('api_token'))
                ->send($method, $path, ['json' => $body]);
        } catch (ConnectionException) {
            $this->fail('Acme DNS did not answer.');
        }
        if ($response->failed() && ! in_array($response->status(), $ignore, true)) {
            $this->fail('Acme DNS returned HTTP '.$response->status().'.');
        }

        return $response->json() ?? [];
    }
}
