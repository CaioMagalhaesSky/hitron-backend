<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailType extends Model
{
    protected $table = 'email_type';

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
        'owner' , 
        'updated_by'
    ];

    public function owner()
    {
        return $this->hasOne('App\Models\User', 'id', 'owner');
    }
}
