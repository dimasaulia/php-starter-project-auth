<?php

error_reporting(E_ALL & ~E_DEPRECATED);

use Slim\Factory\AppFactory;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

require __DIR__ . '/../vendor/autoload.php';

// Load Environment Variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->safeLoad();

// Boot Database
\App\Common\Database\Database::boot();

// Instantiate App
$app = AppFactory::create();

// Add Body Parsing Middleware so we can parse JSON
$app->addBodyParsingMiddleware();

// Add RequestTraceMiddleware (outermost layer so it wraps everything)
$app->add(new \App\Common\Middleware\RequestTraceMiddleware());

// Add error middleware
$app->addErrorMiddleware(true, true, true);

// Feature: Auth Routes
$app->group('/auth', function (\Slim\Routing\RouteCollectorProxy $group) {
    $group->post('/login', \App\Feature\Auth\Controller\AuthController::class . ':login');
    $group->post('/register', \App\Feature\Auth\Controller\AuthController::class . ':register');
    $group->get('/captcha', \App\Feature\Auth\Controller\AuthController::class . ':captcha');
});

// Feature: User Routes
$app->group('/user', function (\Slim\Routing\RouteCollectorProxy $group) {
    $group->get('/profile', \App\Feature\User\Controller\UserController::class . ':profile');

    // CRUD Operations (Protected by RoleMiddleware)
    $group->group('', function (\Slim\Routing\RouteCollectorProxy $crudGroup) {
        $crudGroup->get('/roles', \App\Feature\User\Controller\UserController::class . ':roles');
        $crudGroup->get('', \App\Feature\User\Controller\UserController::class . ':index');
        $crudGroup->post('', \App\Feature\User\Controller\UserController::class . ':store');
        $crudGroup->get('/{id:[0-9]+}', \App\Feature\User\Controller\UserController::class . ':show');
        $crudGroup->put('/{id:[0-9]+}', \App\Feature\User\Controller\UserController::class . ':update');
        $crudGroup->delete('/{id:[0-9]+}', \App\Feature\User\Controller\UserController::class . ':destroy');
    })->add(new \App\Common\Middleware\RoleMiddleware(['Super Admin']));

})->add(new \App\Common\Middleware\AuthMiddleware());

// Feature: Compute Routes
$app->group('/compute', function (\Slim\Routing\RouteCollectorProxy $group) {
    $group->get('/fibonacci', \App\Feature\Compute\Controller\ComputeController::class . ':fibonacci');
})->add(new \App\Common\Middleware\AuthMiddleware());

// Home/Healthcheck route
$app->get('/', function (Request $request, Response $response) {
    if (strpos($request->getHeaderLine('Accept'), 'text/html') !== false) {
        return $response->withHeader('Location', '/compute.html')->withStatus(302);
    }
    $response->getBody()->write(json_encode(["status" => "health"]));
    return $response->withHeader('Content-Type', 'application/json');
});

$app->run();
