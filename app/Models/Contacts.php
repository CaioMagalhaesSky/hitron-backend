<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contacts extends Model
{
    protected $table = 'contacts';

    protected $fillable = [
        'id',
        'from_user_id',
        'to_user_id',
        'contact_status_id',
    ];

    protected $dates = ['created_at', 'updated_at', 'deleted_at'];

    protected $casts = [
        'created_at' => 'datetime:d/m/Y H:i',
        'updated_at' => 'datetime:d/m/Y H:i',
        'deleted_at' => 'datetime:d/m/Y H:i',
    ];

    protected $hidden = [

    ];

    public function from()
    {
        return $this->hasOne('App\Models\User', 'id', 'from_user_id');
    }

    public function to()
    {
        return $this->hasOne('App\Models\User', 'id', 'to_user_id');
    }

    public function status()
    {
        return $this->hasOne('App\Models\ContactStatus', 'id', 'contact_status_id');
    }
}
