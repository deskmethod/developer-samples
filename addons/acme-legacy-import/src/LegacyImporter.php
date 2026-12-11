<?php

namespace Modules\Acme\LegacyImport;

use App\Platform\Identity\Account;
use App\Platform\Import\Contracts\Importer;
use App\Platform\Import\ImportContext;
use App\Platform\Import\Models\ImportRun;
use App\Platform\Import\Support\ImportRecorder;
use App\Platform\Import\Support\ImportRollback;
use App\Platform\Storefronts\Storefront;
use Illuminate\Support\Facades\Http;
use Throwable;

class LegacyImporter implements Importer
{
    public function id(): string { return 'acme-legacy'; }
    public function name(): string { return 'Acme Legacy'; }
    public function description(): string { return 'Clients from Acme Legacy Billing.'; }
    public function checklist(): array { return [['title' => 'Create an API user', 'body' => 'In Acme Legacy, create a read-only API user.']]; }
    public function entities(): array { return [['id' => 'accounts', 'label' => 'Clients', 'description' => 'Client accounts and addresses.']]; }
    public function suggestMappings(ImportRun $run): array { return []; }

    public function testConnection(ImportRun $run): array
    {
        try {
            return ['ok' => true, 'version' => (string) $this->get($run, 'version')['version']];
        } catch (Throwable) {
            return ['ok' => false, 'error' => 'Acme Legacy refused the connection. Check the host and the API user.'];
        }
    }

    public function analyze(ImportRun $run): void
    {
        $run->forceFill(['inventory' => ['accounts' => count($this->get($run, 'clients'))], 'compatibility' => [], 'step' => 'inventory', 'status' => ImportRun::STATUS_READY])->save();
    }

    public function simulate(ImportRun $run): array
    {
        $run->issues()->delete();
        $recorder = new ImportRecorder($run, true);
        $this->import($run, $recorder);
        $run->forceFill(['simulation' => $recorder->counters(), 'step' => 'simulate'])->save();

        return $recorder->counters();
    }

    public function execute(ImportRun $run): void
    {
        ImportContext::run(function () use ($run) {
            $recorder = new ImportRecorder($run, false);
            try {
                $this->import($run, $recorder);
            } catch (Throwable $e) {
                $run->forceFill(['status' => ImportRun::STATUS_FAILED, 'finished_at' => now(), 'error' => $e->getMessage()])->save();

                throw $e;
            }
            if ($run->fresh()->status !== ImportRun::STATUS_PAUSED) {
                $run->forceFill(['status' => ImportRun::STATUS_COMPLETED, 'finished_at' => now(), 'counters' => $recorder->counters(), 'step' => 'review'])->save();
            }
        });
    }

    public function rollback(ImportRun $run, bool $force = false): void
    {
        app(ImportRollback::class)->handle($run, $force);
    }

    private function import(ImportRun $run, ImportRecorder $recorder): void
    {
        $rows = $run->wants('accounts') ? $this->get($run, 'clients') : [];
        foreach ($rows as $i => $row) {
            $recorder->progress('accounts', $i + 1, count($rows), 'Clients');
            if ($recorder->shouldStop()) {
                return;
            }
            $mapping = $recorder->existing('clients', $row['id']);
            $account = $mapping ? Account::query()->find($mapping->local_id) : null;
            if ($account && $run->isDifferential() && $mapping->checksum === $recorder->checksum($row)) {
                $recorder->rememberSkipped('clients', $row['id'], 'Unchanged since the last import.', $row);
                continue;
            }
            if ($recorder->dryRun()) {
                $account ? $recorder->rememberUpdated('clients', $row['id'], Account::class, $account->id, [], $row) : $recorder->rememberCreated('clients', $row['id'], Account::class, 0, $row);
                continue;
            }
            $before = $account?->only(['type', 'company_name', 'email', 'country']) ?? [];
            $account ??= new Account(['storefront_id' => Storefront::default()->id, 'currency' => 'EUR', 'locale' => 'en', 'status' => 'active']);
            $account->fill(['type' => $row['company'] ? Account::TYPE_COMPANY : Account::TYPE_INDIVIDUAL, 'company_name' => $row['company'] ?: null, 'email' => $row['email'], 'country' => $row['country']])->save();
            $account->wasRecentlyCreated
                ? $recorder->rememberCreated('clients', $row['id'], Account::class, $account->id, $row)
                : $recorder->rememberUpdated('clients', $row['id'], Account::class, $account->id, $before, $row);
        }
    }

    private function get(ImportRun $run, string $path): array
    {
        $credentials = $run->credentials ?? [];

        return Http::withBasicAuth($credentials['username'] ?? '', $credentials['password'] ?? '')->timeout(30)
            ->get('https://'.($credentials['host'] ?? '').'/api/'.$path)->throw()->json();
    }
}
