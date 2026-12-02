<?php

// update_genres.php
header("Content-Type: application/json; charset=UTF-8");

set_time_limit(600);

// 1. Database connection — with SSL and pooler-friendly options
$envPath = __DIR__ . '/../.env';
$env = is_file($envPath)
    ? (parse_ini_file($envPath, false, INI_SCANNER_RAW) ?: [])
    : [];

if (empty($env['host']) || empty($env['database']) || empty($env['user'])) {
    http_response_code(500);
    echo json_encode(['error' => 'Database configuration is missing in .env']);
    exit;
}

$dsn = sprintf(
    'pgsql:host=%s;port=%s;dbname=%s;sslmode=require',
    $env['host'],
    $env['port'] ?? '5432',
    $env['database']
);

try {
    $pdo = new PDO($dsn, $env['user'], $env['password'] ?? '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => true,
        PDO::ATTR_TIMEOUT            => 15,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed', 'detail' => $e->getMessage()]);
    exit;
}



$createTableSql = "
    CREATE TABLE IF NOT EXISTS products (
        product_id INTEGER PRIMARY KEY,
        product_data JSONB NOT NULL
    )
";

try {
    $pdo->exec($createTableSql);
    $stmt = $pdo->prepare(
        'INSERT INTO products (product_id, product_data)
         VALUES (:product_id, CAST(:product_data AS JSONB))
         ON CONFLICT (product_id)
         DO UPDATE SET product_data = EXCLUDED.product_data'
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not prepare products table', 'detail' => $e->getMessage()]);
    exit;
}

$requested = 800;
$saved = 0;
$notFound = 0;

for ($productId = 1; $productId <= $requested; $productId++) {
    $url = "https://api.tenji.moe/v1/item/{$productId}";
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'User-Agent: WeebifyProductImporter/1.0',
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);

    $body = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        http_response_code(502);
        echo json_encode([
            'error' => 'Tenji request failed',
            'product_id' => $productId,
            'detail' => $curlError,
        ]);
        exit;
    }

    if ($httpCode === 404) {
        $notFound++;
        continue;
    }

    if ($httpCode !== 200) {
        http_response_code(502);
        echo json_encode([
            'error' => 'Tenji returned an unsuccessful response',
            'product_id' => $productId,
            'upstream_status' => $httpCode,
        ]);
        exit;
    }

    try {
        $response = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        http_response_code(502);
        echo json_encode([
            'error' => 'Tenji returned invalid JSON',
            'product_id' => $productId,
            'detail' => $e->getMessage(),
        ]);
        exit;
    }

    if (!isset($response['data']) || !is_array($response['data'])) {
        http_response_code(502);
        echo json_encode([
            'error' => 'Tenji returned an unexpected product response',
            'product_id' => $productId,
        ]);
        exit;
    }

    try {
        $stmt->execute([
            ':product_id' => $productId,
            ':product_data' => json_encode($response['data'], JSON_THROW_ON_ERROR),
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Could not save product',
            'product_id' => $productId,
            'detail' => $e->getMessage(),
        ]);
        exit;
    } catch (JsonException $e) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Could not encode product data',
            'product_id' => $productId,
            'detail' => $e->getMessage(),
        ]);
        exit;
    }

    $saved++;
}

echo json_encode([
    'message' => 'Tenji product import complete',
    'ids_requested' => $requested,
    'products_saved' => $saved,
    'ids_not_found' => $notFound,
]);
