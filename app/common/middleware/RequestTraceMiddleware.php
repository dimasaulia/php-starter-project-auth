<?php

namespace App\Common\Middleware;

use App\Common\Logger\AppLogger;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Ramsey\Uuid\Uuid;

class RequestTraceMiddleware implements MiddlewareInterface
{
    public function process(Request $request, RequestHandler $handler): Response
    {
        // 1. Generate request_id
        $requestId = Uuid::uuid4()->toString();
        
        // 2. Set to logger context
        AppLogger::setRequestId($requestId);

        // 3. Log incoming request
        $startTime = microtime(true);
        AppLogger::info('Incoming Request', [
            'method' => $request->getMethod(),
            'uri' => (string) $request->getUri(),
            'ip' => $this->getIpAddress($request),
            'headers' => $request->getHeaders(),
            'body' => $this->getParsedBody($request)
        ]);

        try {
            // 4. Pass to next layer
            $response = $handler->handle($request);
            
            // 5. Log outgoing response
            $duration = microtime(true) - $startTime;
            $responseBody = $this->getResponseBody($response);
            
            AppLogger::info('Outgoing Response', [
                'status_code' => $response->getStatusCode(),
                'duration_ms' => round($duration * 1000, 2),
                'body' => $responseBody
            ]);

            return $response;

        } catch (\Throwable $e) {
            // Log uncaught exception
            $duration = microtime(true) - $startTime;
            AppLogger::error('Uncaught Exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'duration_ms' => round($duration * 1000, 2)
            ]);
            throw $e;
        }
    }

    private function getIpAddress(Request $request): string
    {
        $serverParams = $request->getServerParams();
        return $serverParams['REMOTE_ADDR'] ?? 'unknown';
    }

    private function getParsedBody(Request $request): ?array
    {
        $body = $request->getParsedBody();
        if (is_array($body)) {
            return $body;
        }
        
        // Fallback if parsed body is null but body content exists
        $content = (string) $request->getBody();
        $json = json_decode($content, true);
        return is_array($json) ? $json : null;
    }

    private function getResponseBody(Response $response): ?array
    {
        $body = (string) $response->getBody();
        // Rewind the body stream so it can be read by the client later
        $response->getBody()->rewind();

        $json = json_decode($body, true);
        return is_array($json) ? $json : null;
    }
}
