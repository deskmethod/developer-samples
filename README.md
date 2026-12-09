# DeskMethod sample modules

Minimal, working modules for [DeskMethod](https://deskmethod.com), one per module type. Each one is the code shown on its overview page at [developers.deskmethod.com](https://developers.deskmethod.com), and installs and enables as is.

| Sample | Type | Guide |
| --- | --- | --- |
| [`servers/acme-vps`](servers/acme-vps) | Provisioning module | [Provisioning modules](https://developers.deskmethod.com/module-types/provisioning) |
| [`registrars/acme-registrar`](registrars/acme-registrar) | Domain registrar | [Domain registrars](https://developers.deskmethod.com/module-types/registrars) |
| [`dns/acme-dns`](dns/acme-dns) | DNS provider | [DNS providers](https://developers.deskmethod.com/module-types/dns) |
| [`gateways/acme-pay`](gateways/acme-pay) | Payment gateway | [Payment gateways](https://developers.deskmethod.com/module-types/payment-gateways) |
| [`ai/acme-ai`](ai/acme-ai) | AI provider | [AI providers](https://developers.deskmethod.com/module-types/ai-providers) |
| [`addons/acme-hello`](addons/acme-hello) | Addon module | [Addon modules](https://developers.deskmethod.com/module-types/addons) |

A driver module is `module.json` plus one driver class. An addon is `module.json` plus one module class.

## Try one

1. Copy a sample into your installation, keeping its folder: `servers/acme-vps` goes to `modules/servers/acme-vps`.
2. Install and enable it:

   ```bash
   php artisan platform:install-module acme/vps
   ```

3. Open **Extensions** in the admin area: the module is enabled. Driver modules then appear in the matching selector (product module, registrar, DNS provider, payment gateway or AI provider).

The samples call a fictional "Acme" API. Replace the HTTP calls with your platform's API, rename the `acme` vendor to yours and change the `id` in `module.json`.

## Start your own

Generate the same minimal layout with:

```bash
php artisan extension:make provisioning yourvendor/yourmodule
```

See [Your first module](https://developers.deskmethod.com/getting-started/first-module).
