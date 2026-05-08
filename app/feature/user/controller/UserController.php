<?php

namespace App\Feature\User\Controller;

use App\Common\Logger\AppLogger;
use App\Common\Response\ApiResponse;
use App\Feature\User\Repository\UserRepository;
use App\Feature\User\Dto\CreateUserDto;
use App\Feature\User\Dto\UpdateUserDto;
use App\Common\Database\Model\Role;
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

    public function index(Request $request, Response $response): Response
    {
        try {
            $queryParams = $request->getQueryParams();
            $limit = isset($queryParams['limit']) ? (int)$queryParams['limit'] : 10;
            $offset = isset($queryParams['offset']) ? (int)$queryParams['offset'] : 0;

            $users = $this->userRepository->findAll($limit, $offset);
            
            $result = [];
            foreach ($users as $user) {
                $result[] = [
                    "id" => $user->id,
                    "email" => $user->email,
                    "name" => $user->name,
                    "is_active" => $user->is_active,
                    "role" => $user->role ? $user->role->name : null,
                    "created_at" => $user->created_at ? $user->created_at->toIso8601String() : null
                ];
            }

            return ApiResponse::success($response, $request, 'user.index.success', $result);
        } catch (\Exception $e) {
            AppLogger::error('UserController@index: Internal Error', ['exception' => $e->getMessage()]);
            return ApiResponse::error($response, $request, 'auth.internal_error', 500);
        }
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $user = $this->userRepository->findById($id);

            if (!$user) {
                return ApiResponse::error($response, $request, 'user.not_found', 404);
            }

            $userData = [
                "id" => $user->id,
                "email" => $user->email,
                "name" => $user->name,
                "is_active" => $user->is_active,
                "role" => $user->role ? $user->role->name : null,
                "created_at" => $user->created_at ? $user->created_at->toIso8601String() : null
            ];

            return ApiResponse::success($response, $request, 'user.show.success', $userData);
        } catch (\Exception $e) {
            AppLogger::error('UserController@show: Internal Error', ['exception' => $e->getMessage()]);
            return ApiResponse::error($response, $request, 'auth.internal_error', 500);
        }
    }

    public function store(Request $request, Response $response): Response
    {
        try {
            $body = $request->getParsedBody() ?? [];
            $dto = new CreateUserDto($body);

            $existingUser = $this->userRepository->findByEmail($dto->email);
            if ($existingUser) {
                return ApiResponse::error($response, $request, 'auth.email_exists', 400);
            }

            $data = $dto->toArray();
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);

            $user = $this->userRepository->create($data);

            return ApiResponse::success($response, $request, 'user.create.success', ['id' => $user->id]);
        } catch (\InvalidArgumentException $e) {
            return ApiResponse::validationError($response, $request, 'auth.invalid_form', $e->getMessage());
        } catch (\Exception $e) {
            AppLogger::error('UserController@store: Internal Error', ['exception' => $e->getMessage()]);
            return ApiResponse::error($response, $request, 'auth.internal_error', 500);
        }
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $body = $request->getParsedBody() ?? [];
            $dto = new UpdateUserDto($body);

            $user = $this->userRepository->findById($id);
            if (!$user) {
                return ApiResponse::error($response, $request, 'user.not_found', 404);
            }

            if ($dto->email !== null && $dto->email !== $user->email) {
                $existingUser = $this->userRepository->findByEmail($dto->email);
                if ($existingUser) {
                    return ApiResponse::error($response, $request, 'auth.email_exists', 400);
                }
            }

            $user = $this->userRepository->update($user, $dto->toArray());

            return ApiResponse::success($response, $request, 'user.update.success', ['id' => $user->id]);
        } catch (\InvalidArgumentException $e) {
            return ApiResponse::validationError($response, $request, 'auth.invalid_form', $e->getMessage());
        } catch (\Exception $e) {
            AppLogger::error('UserController@update: Internal Error', ['exception' => $e->getMessage()]);
            return ApiResponse::error($response, $request, 'auth.internal_error', 500);
        }
    }

    public function destroy(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $user = $this->userRepository->findById($id);

            if (!$user) {
                return ApiResponse::error($response, $request, 'user.not_found', 404);
            }

            $this->userRepository->delete($user);

            return ApiResponse::success($response, $request, 'user.delete.success');
        } catch (\Exception $e) {
            AppLogger::error('UserController@destroy: Internal Error', ['exception' => $e->getMessage()]);
            return ApiResponse::error($response, $request, 'auth.internal_error', 500);
        }
    }

    public function roles(Request $request, Response $response): Response
    {
        try {
            $roles = Role::all();
            $result = [];
            foreach ($roles as $role) {
                $result[] = [
                    'id' => $role->id,
                    'name' => $role->name
                ];
            }
            return ApiResponse::success($response, $request, 'user.roles.success', $result);
        } catch (\Exception $e) {
            AppLogger::error('UserController@roles: Internal Error', ['exception' => $e->getMessage()]);
            return ApiResponse::error($response, $request, 'auth.internal_error', 500);
        }
    }
}
