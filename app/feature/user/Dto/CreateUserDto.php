<?php

namespace App\Feature\User\Dto;

use Rakit\Validation\Validator;

class CreateUserDto
{
    public string $email;
    public string $password;
    public string $name;
    public ?int $role_id;

    public function __construct(array $data)
    {
        $validator = new Validator();
        
        $validation = $validator->make($data, [
            'email'    => 'required|email',
            'password' => 'required|min:8',
            'name'     => 'required',
            'role_id'  => 'integer'
        ]);

        $validation->setMessages([
            'email:required'    => 'user.validation.email_required',
            'email:email'       => 'user.validation.email_invalid',
            'password:required' => 'user.validation.password_required',
            'password:min'      => 'user.validation.password_min',
            'name:required'     => 'user.validation.name_required',
            'role_id:integer'   => 'user.validation.role_id_integer',
        ]);

        $validation->validate();

        if ($validation->fails()) {
            $errors = $validation->errors()->firstOfAll();
            throw new \InvalidArgumentException(json_encode($errors));
        }

        $this->email = $data['email'];
        $this->password = $data['password'];
        $this->name = $data['name'];
        $this->role_id = $data['role_id'] ?? null;
    }
    
    public function toArray(): array
    {
        $array = [
            'email' => $this->email,
            'password' => $this->password,
            'name' => $this->name
        ];
        if ($this->role_id !== null) {
            $array['role_id'] = $this->role_id;
        }
        return $array;
    }
}
