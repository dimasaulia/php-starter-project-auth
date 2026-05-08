<?php

namespace App\Common\Database\Model;

use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    protected $table = 'users';

    // We are using auto-incrementing integer IDs (Eloquent default)
    protected $keyType = 'int';
    public $incrementing = true;

    protected $fillable = [
        'id',
        'role_id',
        'email',
        'password',
        'name',
        'is_active',
    ];

    protected $hidden = [
        'password',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id', 'id');
    }

    // Disable default Eloquent timestamps if we want to manage it ourselves or let DB do it, 
    // but by default Eloquent expects created_at and updated_at. We leave it true.
    public $timestamps = true;
}
