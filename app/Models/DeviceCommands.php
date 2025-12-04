<?php

namespace App\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

class DeviceCommands extends Model
{
    protected $table = 'device_commands';

    protected $fillable = [
        'id',
        'device_type_id',
        'name',
        'command',
        'color',
        'icon',
        'owner' , 
        'updated_by'
    ];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'created_at' => 'datetime:d/m/Y H:i',
        'updated_at' => 'datetime:d/m/Y H:i',
        'deleted_at' => 'datetime:d/m/Y H:i',
    ];

    protected $hidden = [ 
        'device_type_id',
        'owner' , 
        'updated_by'
    ];

    protected function serializeDate(DateTimeInterface $date)
    {
        return Carbon::instance($date)->toISOString(true);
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
