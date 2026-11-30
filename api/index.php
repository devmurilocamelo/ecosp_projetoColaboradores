<?php

declare(strict_types=1);

/**
 * EcoSP Core API — ponto de entrada único (front controller).
 *
 * O .htaccess desta pasta manda toda requisição para cá.
 * Aqui: headers comuns, tratamento de erros, conexão, rotas.
 *
 * URL base na prova: http://IP_DO_SERVIDOR/XXX_modulo_c/api/
 */

use App\Controllers\CategoryController;
use App\Controllers\EcopointController;
use App\Controllers\HistoryController;
use App\Controllers\ScheduleController;
use App\Core\Response;
use App\Core\Router;
use App\Models\ScheduleModel;

// Avisos do PHP no meio da resposta quebram o JSON: vão só para o log.
ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/../src/Core/autoload.php';

// ---------------------------------------------------------------
// Headers comuns (CORS liberado para o front-end consumir a API)
// ---------------------------------------------------------------
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204); // preflight do navegador
    exit;
}

// ---------------------------------------------------------------
// Qualquer erro não tratado vira JSON 500, sem expor detalhes.
// ---------------------------------------------------------------
set_exception_handler(function (Throwable $e): void {
    error_log('[EcoSP API] ' . $e::class . ': ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
    Response::serverError();
});

// ---------------------------------------------------------------
// Conexão (config/conexao.php define $conn como PDO)
// ---------------------------------------------------------------
require_once __DIR__ . '/../config/conexao.php';

/**
 * Cria o controller da rota. Enquanto a classe não existir no projeto,
 * a rota responde 501 em vez de quebrar a API inteira.
 */
function makeController(string $class, mixed ...$dependencies): object
{
    if (!class_exists($class)) {
        Response::error(501, 'Rota ainda não implementada.');
    }

    return new $class(...$dependencies);
}

// ---------------------------------------------------------------
// Rotas
// ---------------------------------------------------------------
// Caminho base calculado sozinho: funciona em qualquer pasta (XXX_modulo_c/api).
$basePath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api/index.php'));
$router   = new Router($basePath);

// Teste rápido: GET /api/ -> confirma que o roteamento está funcionando
$router->get('/', function (): void {
    Response::ok(['name' => 'EcoSP Core API', 'status' => 'online']);
});

// Listar categorias e pontuação por quilo
$router->get('/categories', function () use ($conn): void {
    makeController(CategoryController::class, $conn)->index();
});

// Listar ecopontos (filtros opcionais: ?category_id= & ?neighborhood=)
$router->get('/ecopoints', function () use ($conn): void {
    makeController(EcopointController::class, $conn)->index();
});

// Criar agendamento (valida, calcula EcoPoints, gera protocolo)
$router->post('/schedules', function () use ($conn): void {
    makeController(ScheduleController::class, $conn)->store();
});

// Upload da foto do resíduo (multipart/form-data: protocol + photo)
$router->post('/schedules/upload-photo', function () use ($conn): void {
    makeController(ScheduleController::class, $conn)->uploadPhoto();
});

// Histórico, total de pontos e quilos de um cidadão
$router->get('/schedules/citizen/{email}', function (array $params) use ($conn): void {
    if (!class_exists(ScheduleModel::class)) {
        Response::error(501, 'Rota ainda não implementada.');
    }

    makeController(HistoryController::class, new ScheduleModel($conn))->show($params['email']);
});

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
