<?php

namespace App\Feature\User\Dto;

use Rakit\Validation\Validator;

class UpdateUserDto
{
    public ?string $email;
    public ?string $password;
    public ?string $name;
    public ?int $role_id;
    public ?bool $is_active;

    public function __construct(array $data)
    {
        $validator = new Validator();
        
        $validation = $validator->make($data, [
            'email'     => 'email',
            'password'  => 'min:8',
            'role_id'   => 'integer',
            'is_active' => 'boolean'
        ]);

        $validation->setMessages([
            'email:email'       => 'user.validation.email_invalid',
            'password:min'      => 'user.validation.password_min',
            'role_id:integer'   => 'user.validation.role_id_integer',
            'is_active:boolean' => 'user.validation.is_active_boolean',
        ]);

        $validation->validate();

        if ($validation->fails()) {
            $errors = $validation->errors()->firstOfAll();
            throw new \InvalidArgumentException(json_encode($errors));
        }

        $this->email = $data['email'] ?? null;
        $this->password = $data['password'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->role_id = $data['role_id'] ?? null;
        $this->is_active = isset($data['is_active']) ? (bool)$data['is_active'] : null;
    }

    public function toArray(): array
    {
        $array = [];
        if ($this->email !== null) $array['email'] = $this->email;
        if ($this->password !== null) $array['password'] = $this->password;
        if ($this->name !== null) $array['name'] = $this->name;
        if ($this->role_id !== null) $array['role_id'] = $this->role_id;
        if ($this->is_active !== null) $array['is_active'] = $this->is_active;
        return $array;
    }
}
