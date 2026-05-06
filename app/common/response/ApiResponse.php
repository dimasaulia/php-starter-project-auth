<?php

namespace App\Common\Response;

use App\Common\Utils\Translator;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ApiResponse
{
    public static function success(Response $response, Request $request, string $messageKey, array $data = [], int $status = 200): Response
    {
        $lang = self::getLanguage($request);
        
        $payload = [
            'success' => true,
            'message' => Translator::translate($messageKey, $lang)
        ];

        if (!empty($data)) {
            $payload['data'] = $data;
        }

        $response->getBody()->write(json_encode($payload));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($status);
    }

    public static function error(Response $response, Request $request, string $messageKey, int $status = 400): Response
    {
        $lang = self::getLanguage($request);

        $payload = [
            'success' => false,
            'message' => Translator::translate($messageKey, $lang)
        ];

        $response->getBody()->write(json_encode($payload));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($status);
    }

    private static function getLanguage(Request $request): string
    {
        $acceptLanguage = $request->getHeaderLine('Accept-Language');
        if (empty($acceptLanguage)) {
            return 'id'; // default
        }

        // e.g., "id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7"
        $parts = explode(',', $acceptLanguage);
        $primary = explode(';', $parts[0])[0];
        $primary = explode('-', $primary)[0];

        return strtolower(trim($primary));
    }
}
