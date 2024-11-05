<?php

namespace App\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

class Ambients extends Model
{
    protected $table = 'ambients';

    protected $fillable = [
        'id',
        'user_id',
        'ambient_status_id',
        'ambient_type_id',
        'name',
        'icon',
        'color',
        'configuration',
        'has_password',
        'password',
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
        'updated_by'
    ];

    protected function serializeDate(DateTimeInterface $date)
    {
        return Carbon::instance($date)->toISOString(true);
    }

    public function getConfigurationAttribute($value)
    {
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

    public function devices()
    {
        return $this->hasMany('App\Models\AmbientDevices', 'ambient_id', 'id')->whereNull('deleted_at');
    }

    public function ambient_status()
    {
        return $this->hasOne('App\Models\AmbientStatus', 'id', 'ambient_status_id');
    }

    public function ambient_type()
    {
        return $this->hasOne('App\Models\AmbientType', 'id', 'ambient_type_id');
    }
}
