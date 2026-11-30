<?php
$host    = 'localhost';
$usuario = 'root';
$senha   = '';
$banco   = 'ecosp_db'; // mesmo nome criado por database/schema_inicial.sql

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$banco;charset=utf8mb4",
        $usuario,
        $senha,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // O detalhe do erro vai só para o log; o cliente recebe JSON genérico.
    error_log('[EcoSP API] Falha na conexão: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Não foi possível conectar ao banco de dados.'], JSON_UNESCAPED_UNICODE);
    exit;
}
