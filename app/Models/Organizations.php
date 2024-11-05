<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Organizations extends Model
{
    protected $table = 'organizations';

    protected $fillable = [
        'id',
        'social_name',
        'surname',
        'taxid',
        'ie',
        'im',
        'email',
        'site',
        'owner' , 
        'address_list_id',
        'organization_type_id',
        'organization_status_id',
    ];

    
    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'created_at' => 'datetime:d/m/Y H:i',
        'updated_at' => 'datetime:d/m/Y H:i',
        'deleted_at' => 'datetime:d/m/Y H:i',
    ];

    protected $hidden = [ 
        'owner' , 
        'address_list_id',
        'organization_type_id',
        'organization_status_id',
        'updated_by',
        'deleted_at'
    ];

    public function configuration()
    {
        return $this->hasOne('App\Models\OrganizationConfiguration', 'organization_id', 'id')->where('active', true);
    }

    public function addresses_list()
    {
        return $this->hasOne('App\Models\AddressesList', 'id', 'addresses_list_id');
    }

   
    

}
