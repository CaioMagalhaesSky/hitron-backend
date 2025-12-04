<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;

class Logs extends Model
{
    protected $table = 'logs';

    protected $fillable = [
        'id',
        'user_id',
        'ip_address',
        'so', 
        'browser',
        'action',
        'request',
        'headers'
    ];

    protected $dates = ['created_at', 'updated_at'];

    protected $casts = [
        'created_at' => 'datetime:d/m/Y H:i',
        'updated_at' => 'datetime:d/m/Y H:i',
    ];

    protected $hidden = [ 
        'updated_at',
        'created_at' , 
    ];

    public function getRequestAttribute($value) {
        return json_decode($value);
    }

    public function getHeadersAttribute($value) {
        return json_decode($value);
    }

   
}
