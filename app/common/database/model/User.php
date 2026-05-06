<?php

namespace App\Common\Database\Model;

use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    protected $table = 'users';

    // Since we are using UUID, we must tell Eloquent not to expect auto-incrementing integer IDs
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'email',
        'password',
        'name',
        'is_active',
    ];

    protected $hidden = [
        'password',
    ];

    // Disable default Eloquent timestamps if we want to manage it ourselves or let DB do it, 
    // but by default Eloquent expects created_at and updated_at. We leave it true.
    public $timestamps = true;
}
