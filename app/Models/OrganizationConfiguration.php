<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrganizationConfiguration extends Model
{
    protected $table = 'organization_configuration';

    protected $fillable = [
        'id',
        'organization_id',
        'configuration',
        'active',
        'organization_id',
        'updated_at',
        'created_at' , 
        'updated_by',
        'deleted_at'
    ];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'created_at' => 'datetime:d/m/Y H:i',
        'updated_at' => 'datetime:d/m/Y H:i',
        'deleted_at' => 'datetime:d/m/Y H:i',
    ];

    protected $hidden = [ 
        'active',
        'organization_id',
        'updated_at',
        'created_at' , 
        'updated_by',
        'deleted_at'
    ];

    public function getConfigurationAttribute($value) {
        return json_decode($value);
    }
}
