<?php

namespace App\Feature\User\Controller;

use App\Common\Logger\AppLogger;
use App\Common\Response\ApiResponse;
use App\Feature\User\Repository\UserRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class UserController
{
    private UserRepository $userRepository;

    public function __construct()
    {
        $this->userRepository = new UserRepository();
    }

    public function profile(Request $request, Response $response): Response
    {
        try {
            // Get decoded JWT payload from middleware
            $tokenPayload = $request->getAttribute('user');
            
            if (!$tokenPayload || !isset($tokenPayload->email)) {
                return ApiResponse::error($response, $request, 'auth.unauthorized', 401);
            }

            // Fetch the latest user data from DB
            $user = $this->userRepository->findByEmail($tokenPayload->email);
            
            if (!$user) {
                return ApiResponse::error($response, $request, 'user.profile.error', 404);
            }

            $userData = [
                "id" => $user->id,
                "email" => $user->email,
                "name" => $user->name,
                "is_active" => $user->is_active,
                "created_at" => $user->created_at ? $user->created_at->toIso8601String() : null
            ];

            return ApiResponse::success($response, $request, 'user.profile.success', $userData);

        } catch (\Exception $e) {
            AppLogger::error('UserController@profile: Internal Error', ['exception' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return ApiResponse::error($response, $request, 'auth.internal_error', 500);
        }
    }
}
