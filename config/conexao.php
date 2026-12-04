<?php

$lerAmbiente = static function (string $chave, string $padrao = ''): string {
    $valor = getenv($chave);

    return ($valor === false || $valor === '') ? $padrao : $valor;
};

$host    = $lerAmbiente('DB_HOST', 'sql205.infinityfree.com');
$porta   = $lerAmbiente('DB_PORT', '3306');
$usuario = $lerAmbiente('DB_USER', 'if0_43611761');
$senha   = $lerAmbiente('DB_PASS', 'Murilo364');
$banco   = $lerAmbiente('DB_NAME', 'if0_43611761_ecosp');

$opcoes = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

if (filter_var($lerAmbiente('DB_SSL', 'false'), FILTER_VALIDATE_BOOLEAN)) {
    $opcoes[PDO::MYSQL_ATTR_SSL_CA] = $lerAmbiente('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt');
    $opcoes[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = filter_var($lerAmbiente('DB_SSL_VERIFY', 'true'), FILTER_VALIDATE_BOOLEAN);
}

try {
    $conn = new PDO(
        "mysql:host=$host;port=$porta;dbname=$banco;charset=utf8mb4",
        $usuario,
        $senha,
        $opcoes
    );
} catch (PDOException $e) {
    error_log('[EcoSP API] Falha na conexão: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Não foi possível conectar ao banco de dados.'], JSON_UNESCAPED_UNICODE);
    exit;
}

unset($lerAmbiente, $host, $porta, $usuario, $senha, $banco, $opcoes);
