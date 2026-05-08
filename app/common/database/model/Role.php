<?php

namespace App\Common\Database\Model;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $table = 'roles';

    protected $keyType = 'int';
    public $incrementing = true;

    protected $fillable = [
        'name'
    ];

    public $timestamps = true;

    public function users()
    {
        return $this->hasMany(User::class, 'role_id', 'id');
    }
}
