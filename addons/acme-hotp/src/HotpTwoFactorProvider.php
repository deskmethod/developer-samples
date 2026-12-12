<?php

namespace Modules\Acme\Hotp;

use App\Platform\Auth\TwoFactor\TwoFactorCredential;
use App\Platform\Auth\TwoFactor\TwoFactorEnrolment;
use App\Platform\Auth\TwoFactor\TwoFactorField;
use App\Platform\Auth\TwoFactor\TwoFactorStep;
use App\Platform\Contracts\TwoFactorProvider;
use App\Platform\Identity\Staff;
use App\Platform\Identity\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Event-based one-time codes (RFC 4226) from a hardware token: each button
 * press shows the next code. The token's seed is typed in once, with a code
 * to prove the token is in hand; the counter is kept in the credential.
 */
class HotpTwoFactorProvider implements TwoFactorProvider
{
    /** Codes ahead of the stored counter still accepted (presses made away from the screen). */
    private const LOOK_AHEAD = 10;

    public function key(): string
    {
        return 'acme_hotp';
    }

    public function label(): string
    {
        return t('module:acme/hotp.label');
    }

    public function description(): string
    {
        return t('module:acme/hotp.description');
    }

    public function enabledByDefault(): bool
    {
        return false;
    }

    public function configured(): bool
    {
        return true;
    }

    public function allowsMultiple(): bool
    {
        return true;
    }

    public function beginEnrolment(Staff|User $user, Request $request): TwoFactorStep
    {
        return new TwoFactorStep(t('module:acme/hotp.enrol'), [
            TwoFactorField::text('seed', t('module:acme/hotp.seed'), 'JBSWY3DPEHPK3PXP'),
            TwoFactorField::code('code', t('module:acme/hotp.code')),
            TwoFactorField::text('label', t('module:acme/hotp.name'), required: false),
        ]);
    }

    public function completeEnrolment(Staff|User $user, Request $request, array $input): TwoFactorEnrolment
    {
        $seed = strtoupper(preg_replace('/[\s-]+/', '', (string) ($input['seed'] ?? '')) ?? '');

        if (self::base32($seed) === null) {
            throw ValidationException::withMessages(['seed' => t('module:acme/hotp.bad_seed')]);
        }

        // A new token may already have been pressed a few times.
        $counter = self::match($seed, (string) ($input['code'] ?? ''), 0, 50);

        if ($counter === null) {
            throw ValidationException::withMessages(['code' => t('module:acme/hotp.bad_code')]);
        }

        $label = trim((string) ($input['label'] ?? ''));

        return new TwoFactorEnrolment(
            $label !== '' ? Str::limit($label, 60) : t('module:acme/hotp.label'),
            $seed,
            ['counter' => $counter + 1],
        );
    }

    public function beginChallenge(Staff|User $user, Request $request): TwoFactorStep
    {
        return new TwoFactorStep(t('module:acme/hotp.press'), [TwoFactorField::code('code', t('module:acme/hotp.code'))]);
    }

    public function verify(Staff|User $user, Collection $credentials, array $input, Request $request): ?TwoFactorCredential
    {
        foreach ($credentials as $credential) {
            $from = (int) ($credential->meta['counter'] ?? 0);
            $counter = self::match($credential->secret, (string) ($input['code'] ?? ''), $from, self::LOOK_AHEAD);

            if ($counter !== null) {
                // A code is accepted once: the next sign-in starts after it.
                $credential->mergeMeta(['counter' => $counter + 1]);

                return $credential;
            }
        }

        return null;
    }

    public function stillValid(Staff|User $user, TwoFactorCredential $credential): bool
    {
        return true;
    }

    /** The counter whose code matches, between `$from` and `$from + $window`, or null. */
    private static function match(string $seed, string $code, int $from, int $window): ?int
    {
        $key = self::base32($seed);
        $code = preg_replace('/\D/', '', $code) ?? '';

        if ($key === null || strlen($code) !== 6) {
            return null;
        }

        for ($counter = $from; $counter <= $from + $window; $counter++) {
            if (hash_equals(self::hotp($key, $counter), $code)) {
                return $counter;
            }
        }

        return null;
    }

    private static function hotp(string $key, int $counter): string
    {
        $hash = hash_hmac('sha1', pack('J', $counter), $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $value = (unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF) % 1_000_000;

        return str_pad((string) $value, 6, '0', STR_PAD_LEFT);
    }

    private static function base32(string $seed): ?string
    {
        if (preg_match('/^[A-Z2-7]{16,}=*$/', $seed) !== 1) {
            return null;
        }

        $bits = '';
        foreach (str_split(rtrim($seed, '=')) as $char) {
            $bits .= str_pad(decbin(strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567', $char)), 5, '0', STR_PAD_LEFT);
        }

        return implode('', array_map(fn (string $byte): string => chr(bindec($byte)), str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8)));
    }
}
