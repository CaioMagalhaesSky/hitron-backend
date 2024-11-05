<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AmbientDevices extends Model
{
    protected $table = 'ambient_devices';

    protected $fillable = [
        'id',
        'ambient_id',
        'device_id',
        'owner',
        'updated_by',
        'deleted_at',
        'created_at'
    ];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'created_at' => 'datetime:d/m/Y H:i',
        'updated_at' => 'datetime:d/m/Y H:i',
        'deleted_at' => 'datetime:d/m/Y H:i',
    ];

  

    public function owner()
    {
        return $this->hasOne('App\Models\User', 'id', 'owner');
    }

    public function updatedby()
    {
        return $this->hasOne('App\Models\User', 'id', 'updated_by');
    }

    public function device()
    {
        return $this->hasOne('App\Models\Devices', 'id', 'device_id');
    }

    
}
