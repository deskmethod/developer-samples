# Acme Captcha

Sample DeskMethod module `acme/captcha`: a captcha provider for the public forms of the client area (sign-up, sign-in, checkout, tickets, password reset), next to Cloudflare Turnstile, hCaptcha and reCAPTCHA v3. The driver checks tokens with the provider's `siteverify` endpoint, describes the widget the client area loads and the origins the content security policy must allow.

Copy this folder to `modules/addons/acme-captcha` in your installation, run `php artisan platform:install-module acme/captcha`, then pick **Acme Captcha** in **Configuration → Security** and enter its keys.

The sample calls a fictional "Acme" service. Replace the script URL, the API URL and the global name with your provider's.

See [Captcha providers](https://developers.deskmethod.com/hooks/captcha-drivers), the [main README](../../README.md) and [developers.deskmethod.com](https://developers.deskmethod.com).
