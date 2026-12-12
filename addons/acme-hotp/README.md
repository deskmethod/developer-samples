# Hardware token (HOTP)

Sample DeskMethod module `acme/hotp`: OATH HOTP hardware tokens (RFC 4226) as a second factor for staff and customers. The person types the token's seed and one code to enrol; at sign-in, they press the button and type the code. The counter is kept with the credential, so a code is accepted once.

Copy this folder to `modules/addons/acme-hotp` in your installation, run `php artisan platform:install-module acme/hotp`, then switch **Hardware token** on in **Configuration → Two-factor authentication**. It appears on the security page of the admin console and of the client area.

To try it without a token, enrol with the seed `GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ` (the RFC 4226 test key) and the code `755224`; the next codes are `287082`, `359152`, `969429`.

See [Two-factor methods](https://developers.deskmethod.com/hooks/two-factor-methods), the [main README](../../README.md) and [developers.deskmethod.com](https://developers.deskmethod.com).
