<?php

namespace App\Feature\User\Repository;

use App\Common\Database\Model\User;
use App\Common\Logger\AppLogger;
use Ramsey\Uuid\Uuid;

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
        $user->id = Uuid::uuid4()->toString();
        $user->email = $data['email'];
        $user->password = $data['password'];
        $user->name = $data['name'] ?? null;
        $user->save();

        return $user;
    }
}
