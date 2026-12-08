<?php
ini_set('display_errors', '0');
function respond($status, $data = null) {
    http_response_code($status);
    if ($data !== null) {
        header('Content-Type: application/json');
        echo json_encode($data);
    }
    exit;
}
set_exception_handler(function ($e) {
    error_log($e->getMessage());
    respond(500, ['error' => 'Server error. Check the terminal and your .env settings.']);
});
// Connect to MySQL using the settings in .env
function db() {
    $env = [];
    foreach (file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if ($line[0] === '#' || strpos($line, '=') === false) continue;
        [$key, $value] = explode('=', $line, 2);
        $env[trim($key)] = trim($value);
    }
    $dsn = "mysql:host={$env['DB_HOST']};port={$env['DB_PORT']};dbname={$env['DB_NAME']};charset=utf8mb4";
    return new PDO($dsn, $env['DB_USER'], $env['DB_PASSWORD'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}
// Read and validate the JSON body
function input() {
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) respond(400, ['error' => 'Send a valid JSON body.']);
    $clean = [];
    if (array_key_exists('title', $body)) {
        $title = is_string($body['title']) ? trim($body['title']) : '';
        if (!preg_match('/^.{1,255}$/us', $title)) respond(400, ['error' => 'Title must be 1 to 255 characters.']);
        $clean['title'] = $title;
    }
    if (array_key_exists('description', $body)) {
        $d = $body['description'];
        if ($d !== null && !is_string($d)) respond(400, ['error' => 'Description must be text.']);
        $clean['description'] = trim((string) $d) === '' ? null : trim($d);
    }
    if (array_key_exists('is_completed', $body)) {
        if (!is_bool($body['is_completed'])) respond(400, ['error' => 'is_completed must be true or false.']);
        $clean['is_completed'] = $body['is_completed'] ? 1 : 0;
    }
    return $clean;
}
// Turn database values into proper JSON numbers and true/false
function format($row) {
    $row['id'] = (int) $row['id'];
    $row['is_completed'] = (bool) $row['is_completed'];
    return $row;
}
function run($pdo, $sql, $params = []) {
    $q = $pdo->prepare($sql);
    $q->execute($params);
    return $q;
}
function find($pdo, $id) {
    $row = run($pdo, 'SELECT * FROM todos WHERE id = ?', [$id])->fetch();
    if (!$row) respond(404, ['error' => 'Todo not found.']);
    return format($row);
}
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (!preg_match('#^/api/todos(?:/(\d{1,9}))?/?$#', $path, $m)) respond(404, ['error' => 'Not found.']);
$id = $m[1] ?? null;
if ($id === null && $method === 'GET') {
    $sql = 'SELECT * FROM todos';
    $params = [];
    if (isset($_GET['completed'])) {
        if (!in_array($_GET['completed'], ['true', 'false'], true)) respond(400, ['error' => 'completed must be true or false.']);
        $sql .= ' WHERE is_completed = ?';
        $params[] = $_GET['completed'] === 'true' ? 1 : 0;
    }
    $rows = run(db(), "$sql ORDER BY created_at DESC, id DESC", $params)->fetchAll();
    respond(200, array_map('format', $rows));
}
if ($id === null && $method === 'POST') {
    $data = input();
    if (!isset($data['title'])) respond(400, ['error' => 'Title is required.']);
    $pdo = db();
    run($pdo, 'INSERT INTO todos (title, description) VALUES (?, ?)', [$data['title'], $data['description'] ?? null]);
    respond(201, find($pdo, $pdo->lastInsertId()));
}
if ($id !== null && $method === 'GET') respond(200, find(db(), $id));
if ($id !== null && $method === 'PATCH') {
    $data = input();
    if (!$data) respond(400, ['error' => 'Nothing to update.']);
    // Column names come only from input(), values are bound safely
    $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($data)));
    $params = array_values($data);
    $params[] = $id;
    $pdo = db();
    run($pdo, "UPDATE todos SET $set, updated_at = CURRENT_TIMESTAMP WHERE id = ?", $params);
    respond(200, find($pdo, $id));
}
if ($id !== null && $method === 'DELETE') {
    $pdo = db();
    find($pdo, $id);
    run($pdo, 'DELETE FROM todos WHERE id = ?', [$id]);
    respond(204);
}
respond(405, ['error' => 'Method not allowed.']);