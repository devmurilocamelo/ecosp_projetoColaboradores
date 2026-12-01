<?php

declare(strict_types=1);

use App\Controllers\CategoryController;
use App\Controllers\EcopointController;
use App\Controllers\HistoryController;
use App\Controllers\ScheduleController;
use App\Core\HttpException;
use App\Core\Response;
use App\Core\Router;
use App\Models\CategoryModel;
use App\Models\EcopointModel;
use App\Models\ScheduleModel;
use App\Services\PhotoUploadService;
use App\Services\ScheduleService;
use App\Validators\ScheduleValidator;

ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/../src/Core/autoload.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');
header('Access-Control-Max-Age: 86400');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

set_exception_handler(function (Throwable $e): void {
    if ($e instanceof HttpException) {
        Response::error($e->status(), $e->getMessage(), $e->details());
    }

    error_log('[EcoSP API] ' . $e::class . ': ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
    Response::serverError();
});

require_once __DIR__ . '/../config/conexao.php';

$categoryModel = new CategoryModel($conn);
$ecopointModel = new EcopointModel($conn);
$scheduleModel = new ScheduleModel($conn);

$basePath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api/index.php'));
$router = new Router($basePath);

$router->get('/', function (): void {
    Response::ok(['name' => 'EcoSP Core API', 'status' => 'online']);
});

$router->get('/categories', function () use ($categoryModel): void {
    (new CategoryController($categoryModel))->index();
});

$router->get('/ecopoints', function () use ($ecopointModel): void {
    (new EcopointController($ecopointModel))->index();
});

$scheduleController = function () use ($scheduleModel, $ecopointModel, $categoryModel): ScheduleController {
    return new ScheduleController(
        new ScheduleService($scheduleModel, $ecopointModel, $categoryModel, new ScheduleValidator()),
        $scheduleModel,
        new PhotoUploadService(dirname(__DIR__) . '/uploads')
    );
};

$router->post('/schedules', function () use ($scheduleController): void {
    $scheduleController()->store();
});

$router->post('/schedules/upload-photo', function () use ($scheduleController): void {
    $scheduleController()->uploadPhoto();
});

$router->get('/schedules/citizen/{email}', function (array $params) use ($scheduleModel): void {
    (new HistoryController($scheduleModel))->show($params['email']);
});

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
