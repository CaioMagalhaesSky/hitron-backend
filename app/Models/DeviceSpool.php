<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceSpool extends Model
{
    protected $table = 'device_spool';

    protected $fillable = [
        'id',
        'user_id',
        'mac_address',
        'command',
        'configuration',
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

}
