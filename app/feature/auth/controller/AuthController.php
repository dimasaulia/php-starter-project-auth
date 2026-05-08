<?php

namespace App\Feature\Auth\Controller;

use App\Common\Logger\AppLogger;
use App\Common\Response\ApiResponse;
use App\Feature\Auth\Dto\LoginDto;
use App\Feature\Auth\Dto\RegisterDto;
use App\Feature\Auth\Service\AuthService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthController
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function captcha(Request $request, Response $response): Response
    {
        $builder = new \Gregwar\Captcha\CaptchaBuilder;
        $builder->build();
        $phrase = $builder->getPhrase();
        
        $secret = $_ENV['JWT_SECRET'] ?? 'default_secret';
        $expires = time() + 300; // 5 mins
        $signature = hash_hmac('sha256', strtoupper($phrase) . '|' . $expires, $secret);

        return ApiResponse::success($response, $request, 'auth.captcha.generated', [
            'image' => $builder->inline(),
            'signature' => $signature,
            'expires' => $expires
        ]);
    }

    public function login(Request $request, Response $response): Response
    {
        try {
            $body = $request->getParsedBody() ?? [];
            $dto = new LoginDto($body);

            $result = $this->authService->login($dto);

            return ApiResponse::success($response, $request, 'auth.login.success', $result);
        } catch (\InvalidArgumentException $e) {
            // Validation Error
            AppLogger::info('Validation Failed', ['error' => $e->getMessage()]);
            return ApiResponse::validationError($response, $request, 'auth.invalid_form', $e->getMessage());
        } catch (\Exception $e) {
            $message = $e->getMessage();
            if (in_array($message, ['auth.invalid_credentials'])) {
                return ApiResponse::error($response, $request, $message, 401);
            }
            if (in_array($message, ['auth.captcha.invalid', 'auth.captcha.expired'])) {
                return ApiResponse::error($response, $request, $message, 400);
            }

            // Complex error (e.g. DB connection) logged here, but generic response given
            AppLogger::error('AuthController@login: Internal Error', ['exception' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return ApiResponse::error($response, $request, 'auth.internal_error', 500);
        }
    }

    public function register(Request $request, Response $response): Response
    {
        try {
            $body = $request->getParsedBody() ?? [];
            $dto = new RegisterDto($body);

            $result = $this->authService->register($dto);

            return ApiResponse::success($response, $request, 'auth.register.success', $result)->withStatus(201);
        } catch (\InvalidArgumentException $e) {
            // Validation Error
            AppLogger::info('Validation Failed', ['error' => $e->getMessage()]);
            return ApiResponse::validationError($response, $request, 'auth.invalid_form', $e->getMessage());
        } catch (\Exception $e) {
            $message = $e->getMessage();
            if (in_array($message, ['auth.email_exists', 'user.default_role_not_found.error'])) {
                return ApiResponse::error($response, $request, $message, 400);
            }

            // Complex error (e.g. DB connection) logged here, but generic response given
            AppLogger::error('AuthController@register: Internal Error', ['exception' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return ApiResponse::error($response, $request, 'auth.internal_error', 500);
        }
    }
}
