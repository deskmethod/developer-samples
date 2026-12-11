<?php

namespace Modules\Acme\Chat;

use App\Platform\Contracts\DefinesNotificationChannel;
use App\Platform\Modules\Module;
use App\Platform\Notifications\NotificationDriverDefinition;

class AcmeChatModule extends Module implements DefinesNotificationChannel
{
    public static function notificationDriver(): NotificationDriverDefinition
    {
        return new NotificationDriverDefinition('acme/chat', AcmeChatChannel::class, 'Acme Chat');
    }
}
