<?php

namespace App\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

class Devices extends Model
{
    protected $table = 'devices';


    protected $fillable = [
        'id',
        'module_id',
        'user_id',
        'device_type_id',
        'device_status',
        'device_state_id',
        'name',
        'error',
        'error_name',
        'mac_address',
        'conf',
        'ip_address',
        'owner',
        'updated_by'
    ];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'created_at' => 'datetime:d/m/Y H:i',
        'updated_at' => 'datetime:d/m/Y H:i',
        'deleted_at' => 'datetime:d/m/Y H:i',
    ];

    protected $hidden = [
        'owner',
        'updated_by',
        'device_state_id',
    ];

    protected function serializeDate(DateTimeInterface $date)
    {
        return Carbon::instance($date)->toISOString(true);
    }


    public function getDeviceStatusAttribute($value)
    {
        foreach ($this->device_status_list as $row) {
            if ((string) $row->status === (string) $value) {
                return $row;
            }
        }
    }

    public function getConfAttribute($value) {
        return json_decode($value);
    }

    public function owner()
    {
        return $this->hasOne('App\Models\User', 'id', 'owner');
    }

    public function updatedby()
    {
        return $this->hasOne('App\Models\User', 'id', 'updated_by');
    }

    public function device_state()
    {
        return $this->hasOne('App\Models\DeviceState', 'id', 'device_state_id');
    }

    public function device_type()
    {
        return $this->hasOne('App\Models\DeviceType', 'id', 'device_type_id');
    }

    public function device_status_list()
    {
        return $this->hasMany('App\Models\DeviceStatus', 'device_type_id', 'device_type_id');
    }

    public function feedback()
    {
        return $this->hasMany('App\Models\DeviceFeedback', 'device', 'id');
    }
}
