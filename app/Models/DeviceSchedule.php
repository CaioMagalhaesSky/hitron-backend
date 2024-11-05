<?php

namespace App\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

class DeviceSchedule extends Model
{
    protected $table = 'device_schedule';

    protected $fillable = [
        'id',
        'device',
        'description',
        'command',
        'configuration',
        'last_execution',
        'time',
        'owner',
        'updated_by',
        'deleted_at'
    ];

    protected $dates = ['created_at', 'updated_at'];

    protected $casts = [
        'created_at' => 'datetime:d/m/Y H:i',
        'updated_at' => 'datetime:d/m/Y H:i',
        'deleted_at' => 'datetime:d/m/Y H:i',
        'last_execution' => 'datetime:d/m/Y H:i'
    ];

    protected function serializeDate(DateTimeInterface $date)
    {
        return Carbon::instance($date)->toISOString(true);
    }


    public function getConfigurationAttribute($value)
    {
        return json_decode($value);
    }

    public function device()
    {
        return $this->hasOne('App\Models\Devices', 'id', 'device');
    }
}
