<?php

namespace App\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

class DeviceNotificationConfiguration extends Model
{
    protected $table = 'device_notification_configuration';

    protected $fillable = [
        'id',
        'user',
        'device',
        'configuration',
        'notifications',
        'notification',
        'feedback',
        'status'
    ];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'created_at' => 'datetime:d/m/Y H:i',
        'updated_at' => 'datetime:d/m/Y H:i',
        'deleted_at' => 'datetime:d/m/Y H:i',
    ];

    public function getConfigurationAttribute($value)
    {
        return json_decode($value);
    }

    protected function serializeDate(DateTimeInterface $date)
    {
        return Carbon::instance($date)->toISOString(true);
    }

}
