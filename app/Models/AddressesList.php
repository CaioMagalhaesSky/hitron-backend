<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AddressesList extends Model
{
    protected $table = 'addresses_list';

    protected $fillable = [
        'id',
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


    public function addresses_list()
    {
        return $this->hasMany('App\Models\Addresses', 'addresses_list_id', 'id');
    }

    public function addresses()
    {
        return $this->hasMany('App\Models\Addresses', 'addresses_list_id', 'id');
    }
    
}
