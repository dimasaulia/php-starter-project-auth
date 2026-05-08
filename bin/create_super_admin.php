#!/usr/bin/env php
<?php

error_reporting(E_ALL & ~E_DEPRECATED);

require __DIR__ . '/../vendor/autoload.php';

use App\Common\Database\Model\Role;
use App\Feature\User\Repository\UserRepository;
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->safeLoad();

\App\Common\Database\Database::boot();

echo "Creating Super Admin...\n";

echo "Enter Email: ";
$email = trim(fgets(STDIN));

echo "Enter Name: ";
$name = trim(fgets(STDIN));

echo "Enter Password: ";
$password = trim(fgets(STDIN));

if (empty($email) || empty($password)) {
    echo "Error: Email and Password are required.\n";
    exit(1);
}

$role = Role::where('name', 'Super Admin')->first();

if (!$role) {
    echo "Error: Super Admin role not found. Did you run the migrations and seeders?\n";
    exit(1);
}

$repository = new UserRepository();

try {
    $existing = $repository->findByEmail($email);
    if ($existing) {
        echo "Error: User with this email already exists.\n";
        exit(1);
    }
    
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    $user = $repository->create([
        'email' => $email,
        'name' => $name,
        'password' => $hashedPassword,
        'role_id' => $role->id
    ]);

    echo "Super Admin created successfully with ID: " . $user->id . "\n";
} catch (\Exception $e) {
    echo "Error creating user: " . $e->getMessage() . "\n";
    exit(1);
}
