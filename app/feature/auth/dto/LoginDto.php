<?php

namespace App\Feature\Auth\Dto;

use Rakit\Validation\Validator;
use Exception;

class LoginDto
{
    public string $email;
    public string $password;

    public string $captcha_code;
    public string $captcha_signature;
    public int $captcha_expires;

    public function __construct(array $data)
    {
        $validator = new Validator();
        
        $validation = $validator->make($data, [
            'email'             => 'required|email',
            'password'          => 'required',
            'captcha_code'      => 'required',
            'captcha_signature' => 'required',
            'captcha_expires'   => 'required|integer'
        ]);

        $validation->setMessages([
            'email:required'             => 'user.validation.email_required',
            'email:email'                => 'user.validation.email_invalid',
            'password:required'          => 'user.validation.password_required',
            'captcha_code:required'      => 'auth.captcha.required',
            'captcha_signature:required' => 'auth.captcha.signature_required',
            'captcha_expires:required'   => 'auth.captcha.expires_required',
            'captcha_expires:integer'    => 'auth.captcha.expires_invalid',
        ]);

        $validation->validate();

        if ($validation->fails()) {
            $errors = $validation->errors()->firstOfAll();
            throw new \InvalidArgumentException(json_encode($errors));
        }

        $this->email = $data['email'];
        $this->password = $data['password'];
        $this->captcha_code = $data['captcha_code'];
        $this->captcha_signature = $data['captcha_signature'];
        $this->captcha_expires = (int)$data['captcha_expires'];
    }
}
