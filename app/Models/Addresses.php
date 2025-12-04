<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Addresses extends Model
{
    protected $table = 'addresses';

    protected $fillable = [
        'id',
        'country',
        'zipcode',
        'state',
        'city',
        'district',
        'address',
        'number',
        'complement',
        'observation',
        'owner' , 
        'updated_by',
        'addresses_list_id',
        'address_type_id',
    ];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'created_at' => 'datetime:d/m/Y H:i',
        'updated_at' => 'datetime:d/m/Y H:i',
        'deleted_at' => 'datetime:d/m/Y H:i',
    ];

    protected $hidden = [ 
        'owner' , 
        'updated_by',
        'addresses_list_id',
        'address_type_id'
    ];

    
    public function address_type()
    {
        return $this->hasMany('App\Models\AddressType', 'id', 'address_type_id');
    }
}
