<?php

namespace App\Feature\Compute\Controller;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ComputeController
{
    public function fibonacci(Request $request, Response $response): Response
    {
        // TODO: Extract logic into a service
        // For now, let's just return a simple computation
        $params = $request->getQueryParams();
        $n = isset($params['n']) ? (int)$params['n'] : 10;
        
        $result = $this->calculateFibonacci($n);

        $data = [
            "success" => true,
            "message" => "compute.fibonacci.success",
            "data" => [
                "n" => $n,
                "result" => $result
            ]
        ];

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    private function calculateFibonacci(int $n): array
    {
        if ($n <= 0) return [];
        if ($n === 1) return [0];
        
        $fib = [0, 1];
        for ($i = 2; $i < $n; $i++) {
            $fib[$i] = $fib[$i - 1] + $fib[$i - 2];
        }
        return $fib;
    }
}
