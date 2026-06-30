<?php
// IRCC Unified API Backend (v4.0 - PHP + JSON Edition)
// Pure JSON-based storage. No MySQL. All data lives in /api/data/*.json

// --- SECURITY HEADERS & CORS ---
$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header("Access-Control-Allow-Origin: $origin");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Credentials: true");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }

// --- ERROR LOGGING ---
function log_api_error(string $msg): void {
    file_put_contents(__DIR__ . '/api_error.log', date('[Y-m-d H:i:s] ') . $msg . PHP_EOL, FILE_APPEND);
}

// --- FILE-LOCKED JSON HELPERS ---
function json_read(string $path): array {
    if (!file_exists($path)) return [];
    $data = json_decode(file_get_contents($path), true);
    return is_array($data) ? $data : [];
}

function json_write_locked(string $path, $data): bool {
    $fp = fopen($path, 'c+');
    if (!$fp) return false;
    flock($fp, LOCK_EX);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fp, LOCK_UN);
    fclose($fp);
    return true;
}

function get_json_db(): array {
    return json_read(__DIR__ . '/data/db.json');
}

function save_json_db(array $data): bool {
    return json_write_locked(__DIR__ . '/data/db.json', $data);
}

function get_users_db(): array {
    return json_read(__DIR__ . '/data/users.json');
}

function save_users_db(array $data): bool {
    return json_write_locked(__DIR__ . '/data/users.json', $data);
}

function get_sessions_db(): array {
    return json_read(__DIR__ . '/data/sessions.json');
}

function save_sessions_db(array $data): bool {
    return json_write_locked(__DIR__ . '/data/sessions.json', $data);
}

// --- ALLOWED UPLOAD MIME TYPES ---
const ALLOWED_MIME = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'];

$uploadDir = __DIR__ . '/uploads/';
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? '';

try {

    // ───────────────────────────────────────────────
    // AUTH: LOGIN
    // ───────────────────────────────────────────────
    if ($action === 'login') {
        $email = $input['email'] ?? '';
        $pass  = $input['password'] ?? '';

        $users = get_users_db();
        $user  = null;
        foreach ($users as $u) {
            if ($u['email'] === $email) { $user = $u; break; }
        }

        if ($user && password_verify($pass, $user['password'])) {
            $token = bin2hex(random_bytes(32));
            $role  = $user['role'] ?? 'user';

            // Store session
            $sessions = get_sessions_db();
            $now = time();
            $sessions = array_values(array_filter($sessions, fn($s) => strtotime($s['expires_at']) > $now));
            $sessions[] = [
                'token'      => $token,
                'user_id'    => $user['id'],
                'role'       => $role,
                'created_at' => date('Y-m-d H:i:s'),
                'expires_at' => date('Y-m-d H:i:s', $now + 3600),
            ];
            save_sessions_db($sessions);

            unset($user['password']);
            echo json_encode(['user' => $user, 'session' => ['access_token' => $token, 'expires_at' => $now + 3600, 'user' => $user]]);
            exit;
        }
        http_response_code(401);
        echo json_encode(['error' => 'Invalid email or password']);
        exit;
    }

    // ───────────────────────────────────────────────
    // AUTH: SIGNUP
    // ───────────────────────────────────────────────
    if ($action === 'signup') {
        $email = $input['email'] ?? '';
        $pass  = password_hash($input['password'] ?? '', PASSWORD_DEFAULT);
        $id    = uniqid('u_');

        $users = get_users_db();
        foreach ($users as $u) {
            if ($u['email'] === $email) {
                http_response_code(400);
                echo json_encode(['error' => 'Email already exists']);
                exit;
            }
        }

        $newUser = ['id' => $id, 'email' => $email, 'password' => $pass, 'role' => 'user', 'created_at' => date('Y-m-d H:i:s')];
        $users[] = $newUser;
        save_users_db($users);

        $db = get_json_db();
        if (!isset($db['profiles'])) $db['profiles'] = [];
        $db['profiles'][] = ['id' => uniqid('p_'), 'user_id' => $id, 'email' => $email, 'created_at' => date('Y-m-d H:i:s')];
        save_json_db($db);

        unset($newUser['password']);
        echo json_encode(['user' => $newUser]);
        exit;
    }

    // ───────────────────────────────────────────────
    // AUTH: LOGOUT
    // ───────────────────────────────────────────────
    if ($action === 'logout') {
        $token = $input['token'] ?? ($_GET['token'] ?? '');
        if ($token) {
            $sessions = array_values(array_filter(get_sessions_db(), fn($s) => $s['token'] !== $token));
            save_sessions_db($sessions);
        }
        echo json_encode(['success' => true]);
        exit;
    }

    // ───────────────────────────────────────────────
    // DB QUERY (JSON-based CRUD)
    // ───────────────────────────────────────────────
    if ($action === 'query') {
        $table  = $input['table'] ?? '';
        $method = $input['method'] ?? 'select';

        $db = get_json_db();
        if (!isset($db[$table])) $db[$table] = [];

        switch ($method) {
            case 'select':
                $data = $db[$table];
                if (!empty($input['match'])) {
                    $data = array_values(array_filter($data, function ($item) use ($input) {
                        foreach ($input['match'] as $k => $v) {
                            if (!isset($item[$k]) || $item[$k] != $v) return false;
                        }
                        return true;
                    }));
                }
                if (!empty($input['order'])) {
                    $parts = explode(' ', $input['order']);
                    $field = trim($parts[0], '`');
                    $dir   = strtoupper($parts[1] ?? 'ASC');
                    usort($data, fn($a, $b) => $dir === 'DESC'
                        ? strcmp($b[$field] ?? '', $a[$field] ?? '')
                        : strcmp($a[$field] ?? '', $b[$field] ?? ''));
                }
                echo json_encode(['data' => $data]);
                break;

            case 'insert':
                $newItem = $input['data'];
                if (empty($newItem['id'])) $newItem['id'] = uniqid($table . '_');
                if (empty($newItem['created_at'])) $newItem['created_at'] = date('Y-m-d H:i:s');
                $db[$table][] = $newItem;
                save_json_db($db);
                echo json_encode(['data' => $newItem]);
                break;

            case 'update':
                $updates = $input['data'];
                $match   = $input['match'] ?? [];
                if (empty($match)) throw new Exception('Update requires match criteria');
                $updated = false;
                foreach ($db[$table] as &$item) {
                    $ok = true;
                    foreach ($match as $k => $v) { if (($item[$k] ?? null) != $v) { $ok = false; break; } }
                    if ($ok) { foreach ($updates as $k => $v) $item[$k] = $v; $updated = true; }
                }
                unset($item);
                if ($updated) { save_json_db($db); echo json_encode(['success' => true]); }
                else echo json_encode(['success' => false, 'error' => 'No matching record found']);
                break;

            case 'delete':
                $match = $input['match'] ?? [];
                if (empty($match)) throw new Exception('Delete requires match criteria');
                $orig = count($db[$table]);
                $db[$table] = array_values(array_filter($db[$table], function ($item) use ($match) {
                    foreach ($match as $k => $v) { if (($item[$k] ?? null) == $v) return false; }
                    return true;
                }));
                if (count($db[$table]) < $orig) { save_json_db($db); echo json_encode(['success' => true]); }
                else echo json_encode(['success' => false, 'error' => 'No matching record found']);
                break;

            case 'rpc':
                if (($input['name'] ?? '') === 'has_role') {
                    $uid  = $input['args']['_user_id'] ?? '';
                    $role = $input['args']['_role'] ?? '';
                    $users = get_users_db();
                    $hasRole = false;
                    foreach ($users as $u) {
                        if ($u['id'] === $uid && ($u['role'] ?? '') === $role) { $hasRole = true; break; }
                    }
                    echo json_encode(['data' => $hasRole]);
                } else {
                    echo json_encode(['data' => null]);
                }
                break;
        }
        exit;
    }

    // ───────────────────────────────────────────────
    // STORAGE: FILE UPLOAD
    // ───────────────────────────────────────────────
    if ($action === 'upload') {
        if (!isset($_FILES['file'])) {
            http_response_code(400); echo json_encode(['error' => 'No file uploaded']); exit;
        }
        $file = $_FILES['file'];

        // MIME type validation
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, ALLOWED_MIME)) {
            http_response_code(400); echo json_encode(['error' => 'File type not allowed']); exit;
        }

        // Sanitize path — prevent traversal
        $rawPath  = $input['path'] ?? 'documents/';
        $safePath = preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $rawPath);
        if (strpos($safePath, '..') !== false) $safePath = 'documents/';

        $filename = $input['filename'] ?? (time() . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '', basename($file['name'])));
        $fullPath = $uploadDir . $safePath;
        if (!is_dir($fullPath)) mkdir($fullPath, 0755, true);

        if (move_uploaded_file($file['tmp_name'], $fullPath . $filename)) {
            echo json_encode(['data' => ['path' => $safePath . $filename]]);
        } else {
            throw new Exception('Failed to move uploaded file');
        }
        exit;
    }

    // ───────────────────────────────────────────────
    // STORAGE: GET PUBLIC URL
    // ───────────────────────────────────────────────
    if ($action === 'get_url') {
        $path     = preg_replace('/[^a-zA-Z0-9_\-\/\.]/', '', $_GET['path'] ?? '');
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
        $host     = $_SERVER['HTTP_HOST'];
        echo json_encode(['data' => ['publicUrl' => "$protocol://$host/api/uploads/$path"]]);
        exit;
    }

    http_response_code(404);
    echo json_encode(['error' => 'Action not found']);

} catch (Exception $e) {
    log_api_error('Runtime error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'An internal server error occurred', 'debug' => $e->getMessage()]);
}
