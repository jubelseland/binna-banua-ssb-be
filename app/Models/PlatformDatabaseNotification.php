<?php

namespace App\Models;

use Illuminate\Notifications\DatabaseNotification;

class PlatformDatabaseNotification extends DatabaseNotification
{
    protected $table = 'platform_notifications';
}
