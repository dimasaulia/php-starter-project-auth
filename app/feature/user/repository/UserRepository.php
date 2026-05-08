<?php

namespace App\Feature\User\Repository;

use App\Common\Database\Model\Role;
use App\Common\Database\Model\User;
use App\Common\Logger\AppLogger;

class UserRepository
{
    public function findByEmail(string $email): ?User
    {
        AppLogger::trace('UserRepository@findByEmail', ['email' => $email]);
        return User::where('email', $email)->first();
    }

    public function create(array $data): User
    {
        AppLogger::trace('UserRepository@create', ['email' => $data['email'] ?? null]);
        
        $user = new User();
        $user->email = $data['email'];
        $user->password = $data['password'];
        $user->name = $data['name'] ?? null;
        
        if (isset($data['role_id'])) {
            $user->role_id = $data['role_id'];
        } else {
            $userRole = Role::where('name', 'User')->first();
            if ($userRole) {
                $user->role_id = $userRole->id;
            }
        }
        
        $user->save();

        return $user;
    }

    public function getDefaultRole(): Role
    {
        AppLogger::trace('UserRepository@getDefaultRole', ['name' => 'User']);
        $defaultRole = Role::where('name', 'User')->first();

        if (!$defaultRole) {
            AppLogger::error('Role User not found');
            throw new \Exception('user.default_role_not_found.error');
        }

        return $defaultRole;
    }
}
