<?php

namespace App\Feature\Auth\Dto;

use Rakit\Validation\Validator;
use Exception;

class RegisterDto
{
    public string $email;
    public string $password;
    public ?string $name;

    public function __construct(array $data)
    {
        $validator = new Validator();
        
        $validation = $validator->make($data, [
            'email'    => 'required|email',
            'password' => 'required|min:6',
            'name'     => 'nullable'
        ]);

        $validation->setMessages([
            'email:required'    => 'user.validation.email_required',
            'email:email'       => 'user.validation.email_invalid',
            'password:required' => 'user.validation.password_required',
            'password:min'      => 'user.validation.password_min',
        ]);

        $validation->validate();

        if ($validation->fails()) {
            $errors = $validation->errors()->firstOfAll();
            throw new \InvalidArgumentException(json_encode($errors));
        }

        $this->email = $data['email'];
        $this->password = $data['password'];
        $this->name = $data['name'] ?? null;
    }
}
