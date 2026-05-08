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

    public function findAll(int $limit = 10, int $offset = 0)
    {
        AppLogger::trace('UserRepository@findAll');
        return User::with('role')->limit($limit)->offset($offset)->get();
    }

    public function findById(int $id): ?User
    {
        AppLogger::trace('UserRepository@findById', ['id' => $id]);
        return User::with('role')->find($id);
    }

    public function update(User $user, array $data): User
    {
        AppLogger::trace('UserRepository@update', ['id' => $user->id]);

        if (isset($data['email'])) $user->email = $data['email'];
        if (isset($data['name'])) $user->name = $data['name'];
        if (isset($data['password']) && !empty($data['password'])) {
            $user->password = password_hash($data['password'], PASSWORD_BCRYPT);
        }
        if (isset($data['is_active'])) $user->is_active = $data['is_active'];
        if (isset($data['role_id'])) $user->role_id = $data['role_id'];

        $user->save();

        return $user;
    }

    public function delete(User $user): bool
    {
        AppLogger::trace('UserRepository@delete', ['id' => $user->id]);
        return $user->delete();
    }
}
