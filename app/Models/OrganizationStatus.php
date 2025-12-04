<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrganizationStatus extends Model
{
    protected $table = 'organization_status';

    protected $fillable = [
        'id',
        'name',
        'color',
        'icon',
        'default',
        'list',
        'default_status_delete'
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
        'default_status_delete'
    ];

    public function owner()
    {
        return $this->hasOne('App\Models\User', 'id', 'owner');
    }
}
