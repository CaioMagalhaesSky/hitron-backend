<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AddressType extends Model
{
    protected $table = 'address_type';

    protected $fillable = [
        'id',
        'name',
        'color',
        'icon',
        'default',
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
        'updated_by'
    ];

    
    public function owner()
    {
        return $this->hasOne('App\Models\User', 'id', 'owner');
    }
}
