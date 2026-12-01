<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

// BLOCO 1: validar método HTTP (apenas GET)
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Método não permitido.']);
    exit;
}

// BLOCO 2: Conexão com o banco (PDO)
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=ecosp_db;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao conectar ao banco de dados.']);
    exit;
}

// BLOCO 3: Capturar e limpar os filtros opcionais da URL
$category_id = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT);
$neighborhood = isset($_GET['neighborhood']) ? trim((string) $_GET['neighborhood']) : '';

// BLOCO 4: Consulta 1 (Cursos com filtros dinâmicos)
$conditions = [];
$params = [];

if ($neighborhood !== '') {
    $conditions[] = 'e.neighborhood LIKE :neighborhood';
    $params[':neighborhood'] = '%' . $neighborhood . '%';
}

if ($category_id !== false && $category_id !== null && $category_id > 0) {
    $conditions[] = 'EXISTS (
        SELECT 1 
        FROM ecopoint_categories ec 
        WHERE ec.ecopoint_id = e.id 
          AND ec.category_id = :category_id
    )';
    $params[':category_id'] = $category_id;
}

$where = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

$sql = "
    SELECT 
        e.id, 
        e.name, 
        e.address, 
        e.neighborhood, 
        e.latitude, 
        e.longitude, 
        e.operating_hours, 
        e.contact_phone
    FROM ecopoints e
    {$where}
    ORDER BY e.name ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ecopoints = $stmt->fetchAll();

// Se nenhum ecoponto bater com o filtro, já devolve 200 OK com array vazio
if (empty($ecopoints)) {
    http_response_code(200);
    echo json_encode([]);
    exit;
}

// BLOCO 5: Consulta 2 (Categorias aceitas em lote) + Montagem da resposta JSON
$ecopointIds  = array_column($ecopoints, 'id');
$placeholders = implode(',', array_fill(0, count($ecopointIds), '?'));

$sqlCategories = "
    SELECT 
        ec.ecopoint_id,
        c.id,
        c.name,
        c.slug,
        c.points_per_kg,
        c.icon_name
    FROM ecopoint_categories ec
    INNER JOIN categories c ON c.id = ec.category_id
    WHERE ec.ecopoint_id IN ({$placeholders})
    ORDER BY c.name ASC
";

$stmtCat = $pdo->prepare($sqlCategories);
$stmtCat->execute($ecopointIds);
$categoryRows = $stmtCat->fetchAll();

// Agrupa as categorias pelo ID do ecoponto
$categoriesByEcopoint = [];
foreach ($categoryRows as $row) {
    $ecopointId = (int) $row['ecopoint_id'];
    $categoriesByEcopoint[$ecopointId][] = [
        'id'            => (int) $row['id'],
        'name'          => $row['name'],
        'slug'          => $row['slug'],
        'points_per_kg' => (int) $row['points_per_kg'],
        'icon_name'     => $row['icon_name'],
    ];
}

// Formata os tipos e anexa accepted_categories em cada ecoponto
$response = array_map(function (array $ecopoint) use ($categoriesByEcopoint): array {
    $id = (int) $ecopoint['id'];
    return [
        'id'                  => $id,
        'name'                => $ecopoint['name'],
        'address'             => $ecopoint['address'],
        'neighborhood'        => $ecopoint['neighborhood'],
        'latitude'            => (float) $ecopoint['latitude'],
        'longitude'           => (float) $ecopoint['longitude'],
        'operating_hours'     => $ecopoint['operating_hours'],
        'contact_phone'       => $ecopoint['contact_phone'],
        'accepted_categories' => $categoriesByEcopoint[$id] ?? [],
    ];
}, $ecopoints);

http_response_code(200);
echo json_encode($response, JSON_UNESCAPED_UNICODE);