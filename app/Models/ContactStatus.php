<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactStatus extends Model
{
    protected $table = 'contact_status';

    protected $fillable = [
        'id',
        'name',
        'status',
        'icon',
        'color',
    ];

    protected $dates = ['created_at', 'updated_at'];

    protected $casts = [
        'created_at' => 'datetime:d/m/Y H:i',
        'updated_at' => 'datetime:d/m/Y H:i',
    ];

    protected $hidden = [ 
        'owner' , 
        'updated_by'
    ];
    
}
