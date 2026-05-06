<?php

namespace App\Common\Middleware;

use App\Common\Logger\AppLogger;
use App\Common\Response\ApiResponse;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Psr7\Response as SlimResponse;

class AuthMiddleware implements MiddlewareInterface
{
    public function process(Request $request, RequestHandler $handler): Response
    {
        $header = $request->getHeaderLine('Authorization');

        if (empty($header) || !preg_match('/Bearer\s+(.*)$/i', $header, $matches)) {
            AppLogger::error('AuthMiddleware: Missing or invalid Authorization header');
            return ApiResponse::error(new SlimResponse(), $request, 'auth.unauthorized', 401);
        }

        $token = $matches[1];
        $secret = $_ENV['JWT_SECRET'] ?? 'default_secret';

        try {
            $decoded = JWT::decode($token, new Key($secret, 'HS256'));

            // Add user info to request attributes so controllers can use it
            $request = $request->withAttribute('user', $decoded);

            return $handler->handle($request);
        } catch (\Exception $e) {
            AppLogger::error('AuthMiddleware: Token verification failed', ['exception' => $e->getMessage()]);
            return ApiResponse::error(new SlimResponse(), $request, 'auth.unauthorized', 401);
        }
    }
}
