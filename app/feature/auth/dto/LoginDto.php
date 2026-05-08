<?php

namespace App\Feature\Auth\Dto;

use Rakit\Validation\Validator;
use Exception;

class LoginDto
{
    public string $email;
    public string $password;

    public function __construct(array $data)
    {
        $validator = new Validator();
        
        $validation = $validator->make($data, [
            'email'    => 'required|email',
            'password' => 'required'
        ]);

        $validation->setMessages([
            'email:required'    => 'user.validation.email_required',
            'email:email'       => 'user.validation.email_invalid',
            'password:required' => 'user.validation.password_required',
        ]);

        $validation->validate();

        if ($validation->fails()) {
            $errors = $validation->errors()->firstOfAll();
            throw new \InvalidArgumentException(json_encode($errors));
        }

        $this->email = $data['email'];
        $this->password = $data['password'];
    }
}
