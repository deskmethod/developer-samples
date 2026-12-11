<?php

namespace Modules\Acme\Mail;

use App\Platform\Contracts\MailTransport;
use App\Platform\Http\RemoteHttp;
use App\Platform\Mail\Transports\MailTransportException;
use App\Platform\Mail\Transports\OutgoingMail;
use App\Platform\Mail\Transports\OutgoingMailAttachment;
use App\Platform\Modules\Settings\ModuleSettings;
use Illuminate\Http\Client\ConnectionException;

class AcmeMailTransport implements MailTransport
{
    public function identifier(): string
    {
        return 'acme/mail';
    }

    public function send(OutgoingMail $mail): ?string
    {
        try {
            $response = app(RemoteHttp::class)->request('acme/mail:api')
                ->baseUrl('https://api.acme-mail.test/v1')
                ->withToken(ModuleSettings::of('acme/mail')->string('api_key'))
                ->post('messages', [
                    'from' => $mail->from, 'to' => $mail->to, 'cc' => $mail->cc, 'bcc' => $mail->bcc, 'reply_to' => $mail->replyTo,
                    'subject' => $mail->subject, 'html' => $mail->html, 'text' => $mail->text,
                    'headers' => $mail->headers, 'message_id' => $mail->messageId,
                    'attachments' => array_map(fn (OutgoingMailAttachment $file) => [
                        'filename' => $file->filename, 'content_type' => $file->contentType,
                        'content' => base64_encode($file->content), 'content_id' => $file->contentId,
                    ], $mail->attachments),
                ]);
        } catch (ConnectionException $e) {
            throw new MailTransportException('Acme Mail did not answer.', $e);
        }
        if (in_array($response->status(), [401, 403], true)) {
            throw new MailTransportException('Acme Mail refused the API key.');
        }
        if ($response->failed()) {
            throw new MailTransportException('Acme Mail refused the message (HTTP '.$response->status().').');
        }
        $id = $response->json('id');

        return is_string($id) && $id !== '' ? $id : null;
    }
}
