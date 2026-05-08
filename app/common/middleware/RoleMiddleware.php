<?php

namespace App\Common\Middleware;

use App\Common\Logger\AppLogger;
use App\Common\Response\ApiResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Psr7\Response as SlimResponse;

class RoleMiddleware implements MiddlewareInterface
{
    private array $allowedRoles;

    public function __construct(array $allowedRoles)
    {
        $this->allowedRoles = $allowedRoles;
    }

    public function process(Request $request, RequestHandler $handler): Response
    {
        $userPayload = $request->getAttribute('user');

        if (!$userPayload || !isset($userPayload->role)) {
            AppLogger::info('RoleMiddleware: User payload or role not found in request attributes');
            return ApiResponse::error(new SlimResponse(), $request, 'auth.forbidden', 403);
        }

        if (!in_array($userPayload->role, $this->allowedRoles)) {
            AppLogger::info('RoleMiddleware: Access denied for role', ['role' => $userPayload->role, 'allowed' => $this->allowedRoles]);
            return ApiResponse::error(new SlimResponse(), $request, 'auth.forbidden', 403);
        }

        return $handler->handle($request);
    }
}
