<?php

namespace App\Models;

use Illuminate\Notifications\DatabaseNotification;

class HrisNotification extends DatabaseNotification
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'hris_notifications';
}
