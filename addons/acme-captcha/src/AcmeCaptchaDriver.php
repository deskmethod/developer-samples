<?php

namespace Modules\Acme\Captcha;

use App\Platform\Contracts\CaptchaDriver;
use App\Platform\Security\Captcha\CaptchaVerification;
use App\Platform\Security\Captcha\CaptchaWidget;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * A visible captcha widget checked server-side with the provider's
 * `siteverify` endpoint. The client area loads the widget script, renders it
 * with `window.acmeCaptcha.render(element, {sitekey, callback})` and posts the
 * token as `captcha_token`.
 */
class AcmeCaptchaDriver implements CaptchaDriver
{
    private const CDN = 'https://cdn.acme-captcha.test';

    private const API = 'https://api.acme-captcha.test';

    public function id(): string
    {
        return 'acme_captcha';
    }

    public function label(): string
    {
        return 'Acme Captcha';
    }

    public function keysHelp(): string
    {
        return t('module:acme/captcha.keys_help');
    }

    public function scoreBased(): bool
    {
        return false;
    }

    public function verify(CaptchaVerification $verification): bool
    {
        try {
            $response = Http::asForm()->timeout(8)->post(self::API.'/siteverify', array_filter([
                'secret' => $verification->secretKey,
                'response' => $verification->token,
                'sitekey' => $verification->siteKey,
                'remoteip' => $verification->ip,
            ]));
        } catch (Throwable) {
            return false;
        }

        // Refuse anything but an explicit success: an outage must not let bots through.
        return $response->successful() && $response->json('success') === true;
    }

    public function browserOrigins(): array
    {
        return [
            'script' => [self::CDN],
            'frame' => [self::CDN],
            'connect' => [self::API],
            'style' => [self::CDN],
        ];
    }

    public function widget(string $siteKey): CaptchaWidget
    {
        return new CaptchaWidget(self::CDN.'/v1/widget.js', 'acmeCaptcha', CaptchaWidget::RENDER, ['theme' => 'auto']);
    }
}
