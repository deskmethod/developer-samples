<?php

namespace Modules\Acme\Mail;

use App\Platform\Contracts\DefinesMailTransport;
use App\Platform\Mail\Transports\MailTransportDefinition;
use App\Platform\Modules\Module;

class AcmeMailModule extends Module implements DefinesMailTransport
{
    public static function mailTransport(): MailTransportDefinition
    {
        return new MailTransportDefinition('acme/mail', AcmeMailTransport::class, 'Acme Mail', 'Transactional e-mail API.');
    }
}
