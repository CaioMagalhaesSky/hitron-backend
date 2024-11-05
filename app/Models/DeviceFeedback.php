<?php

namespace App\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

class DeviceFeedback extends Model
{
    protected $table = 'device_feedback';

    protected $fillable = [
        'id',
        'device',
        'device_secondary',
        'function',
        'name',
        'alias',
        'status',
        'value',
        'critical_alert',
        'error',
        'error_name',
        'type' , 
        'configuration',
        'extra',
        'extra_values',
        'last_update',
        'owner',
        'updated_by',
        'updated_at'
    ];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'created_at' => 'datetime:d/m/Y H:i',
        'updated_at' => 'datetime:d/m/Y H:i',
        'deleted_at' => 'datetime:d/m/Y H:i',
    ];

    protected $hidden = [ 
        'owner' , 
        'updated_by'
    ];

    protected function serializeDate(DateTimeInterface $date)
    {
        return Carbon::instance($date)->toISOString(true);
    }

    public function getConfigurationAttribute($value) {
        return json_decode($value);
    }

    public function getExtraAttribute($value) {
        return json_decode($value);
    }

    public function getExtraValuesAttribute($value) {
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
}
