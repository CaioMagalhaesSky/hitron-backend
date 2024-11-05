<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PushNotificationToken extends Model
{
    protected $table = 'push_notification_token';

    protected $fillable = [
        'id',
        'user_id',
        'token',
        'device',
        'model_name',
        'system_name',
        'system_version'
    ];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'created_at' => 'datetime:d/m/Y H:i',
        'updated_at' => 'datetime:d/m/Y H:i',
        'deleted_at' => 'datetime:d/m/Y H:i',
    ];
}
