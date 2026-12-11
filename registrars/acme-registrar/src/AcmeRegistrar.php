<?php

namespace Modules\Acme\Registrar;

use App\Platform\Registrars\Dto\ConnectionTest;
use App\Platform\Registrars\Dto\DomainInfo;
use App\Platform\Registrars\Dto\OperationResult;
use App\Platform\Registrars\Dto\RegisterRequest;
use App\Platform\Registrars\Dto\RenewRequest;
use App\Platform\Registrars\RegistrarConfigField;
use App\Platform\Registrars\Support\AbstractRegistrar;
use App\Platform\Registrars\Support\RegistrarHttp;
use Illuminate\Http\Client\PendingRequest;

class AcmeRegistrar extends AbstractRegistrar
{
    public static function definition(): array
    {
        return ['fields' => [new RegistrarConfigField(key: 'api_key', type: 'password', label: 'API key', required: true)]];
    }

    public function testConnection(): ConnectionTest
    {
        $account = $this->api()->get('account')->throw()->json();

        return new ConnectionTest(ok: true, accountLabel: $account['name'], currency: $account['currency']);
    }

    public function getDomain(string $domain): DomainInfo
    {
        $data = $this->api()->get('domains/'.$this->ascii($domain))->throw()->json();

        return new DomainInfo(domain: $data['name'], nameservers: $data['nameservers'], expiresAt: DomainInfo::parseDate($data['expires_at']));
    }

    public function register(RegisterRequest $request): OperationResult
    {
        $data = $this->api()->post('domains', ['name' => $request->domain, 'years' => $request->years, 'nameservers' => $request->nameservers->hosts()])->throw()->json();

        return OperationResult::completed($data['id'], DomainInfo::parseDate($data['expires_at']));
    }

    public function renew(RenewRequest $request): OperationResult
    {
        $data = $this->api()->post("domains/{$request->domain}/renew", ['years' => $request->years, 'current_expiry' => $request->currentExpiresAt?->toDateString()])->throw()->json();

        return OperationResult::completed($data['id'], DomainInfo::parseDate($data['expires_at']));
    }

    /** Rate limit, circuit breaker and module call log per registrar connection. */
    private function api(): PendingRequest
    {
        $this->requireCredentialKeys('api_key');

        return app(RegistrarHttp::class)->request('acme-registrar:'.($this->connection->id ?? 'default'))
            ->baseUrl($this->sandbox() ? 'https://sandbox.acme.test/v1' : 'https://api.acme.test/v1')
            ->withToken($this->credential('api_key'));
    }
}
