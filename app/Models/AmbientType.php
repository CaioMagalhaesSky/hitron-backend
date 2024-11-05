<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AmbientType extends Model
{
    protected $table = 'ambient_type';

    protected $fillable = [
        'id',
        'name',
        'label',
        'type',
        'icon',
        'color',
        'default',
        'list',
        'owner',
        'updated_by'
    ];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'created_at' => 'datetime:d/m/Y H:i',
        'updated_at' => 'datetime:d/m/Y H:i',
        'deleted_at' => 'datetime:d/m/Y H:i',
    ];

    protected $hidden = [
        'owner',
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
