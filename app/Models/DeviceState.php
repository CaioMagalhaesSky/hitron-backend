<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceState extends Model
{
    protected $table = 'device_state';

    protected $fillable = [
        'id',
        'name',
        'status',
        'icon',
        'color',
        'default',
        'list',
        'delete',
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
        'owner' , 
        'updated_by'
    ];

    public function owner()
    {
        return $this->hasOne('App\Models\User', 'id', 'owner');
    }

    public function updatedby()
    {
        return $this->hasOne('App\Models\User', 'id', 'updated_by');
    }
}
