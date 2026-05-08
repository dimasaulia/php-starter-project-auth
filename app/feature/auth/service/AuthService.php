<?php

namespace App\Feature\Auth\Service;

use App\Feature\User\Repository\UserRepository;
use App\Feature\Auth\Dto\LoginDto;
use App\Feature\Auth\Dto\RegisterDto;
use App\Common\Logger\AppLogger;
use Firebase\JWT\JWT;
use Exception;

class AuthService
{
    private UserRepository $userRepository;

    public function __construct()
    {
        $this->userRepository = new UserRepository();
    }

    public function register(RegisterDto $dto): array
    {
        AppLogger::trace('AuthService@register', ['email' => $dto->email]);

        $existingUser = $this->userRepository->findByEmail($dto->email);
        if ($existingUser) {
            throw new Exception("auth.email_exists");
        }

        $defaultRole = $this->userRepository->getDefaultRole();

        $hashedPassword = password_hash($dto->password, PASSWORD_BCRYPT);

        $user = $this->userRepository->create([
            'email' => $dto->email,
            'password' => $hashedPassword,
            'name' => $dto->name,
            'role_id' => $defaultRole->id,
        ]);

        return [
            'id' => $user->id,
            'email' => $user->email,
            'name' => $user->name
        ];
    }

    public function login(LoginDto $dto): array
    {
        AppLogger::trace('AuthService@login', ['email' => $dto->email]);

        // 1. Verify Captcha
        $secret = $_ENV['JWT_SECRET'] ?? 'default_secret';
        
        if (time() > $dto->captcha_expires) {
            throw new Exception("auth.captcha.expired");
        }
        
        $expectedSignature = hash_hmac('sha256', strtoupper($dto->captcha_code) . '|' . $dto->captcha_expires, $secret);
        if (!hash_equals($expectedSignature, $dto->captcha_signature)) {
            throw new Exception("auth.captcha.invalid");
        }

        $user = $this->userRepository->findByEmail($dto->email);
        if (!$user) {
            throw new Exception("auth.invalid_credentials");
        }

        if (!password_verify($dto->password, $user->password)) {
            throw new Exception("auth.invalid_credentials");
        }

        // Generate JWT
        $secret = $_ENV['JWT_SECRET'] ?? 'default_secret';
        $expiresIn = (int)($_ENV['JWT_EXPIRES_IN'] ?? 3600);

        $payload = [
            'iss' => 'auth_system',
            'sub' => $user->id,
            'email' => $user->email,
            'role' => $user->role ? $user->role->name : 'User',
            'iat' => time(),
            'exp' => time() + $expiresIn
        ];

        $token = JWT::encode($payload, $secret, 'HS256');

        return [
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'role' => $user->role ? $user->role->name : 'User',
            ]
        ];
    }
}
