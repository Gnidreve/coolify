<?php

namespace App\Notifications\Channels;

interface SendsFcm
{
    public function routeNotificationForFcm();
}
