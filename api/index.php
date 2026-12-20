<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

session_start();
require_once __DIR__ . '/../db.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/api/index.php');
$path = trim($uri, '/');
$scriptDir = trim(str_replace('\\', '/', dirname($script)), '/');
if ($scriptDir !== '' && str_starts_with($path, $scriptDir . '/')) {
    $path = substr($path, strlen($scriptDir . '/'));
}
if (str_starts_with($path, 'api/')) {
    $path = substr($path, 4);
}
if (str_ends_with($path, 'index.php')) {
    $path = trim((string)($_GET['route'] ?? ''), '/');
} else {
    $path = trim($path, '/');
}

function respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) return [];
    $data = json_decode($raw, true);
    if (!is_array($data)) respond(400, ['success' => false, 'message' => 'Body JSON tidak valid']);
    return $data;
}

function requireText(array $data, string $key, int $max = 255): string
{
    $value = trim((string)($data[$key] ?? ''));
    if ($value === '' || mb_strlen($value) > $max) {
        respond(422, ['success' => false, 'message' => "Field {$key} wajib diisi"]);
    }
    return $value;
}

function loggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

try {
    $pdo = db();

    if ($path === 'login' && $method === 'POST') {
        $data = body();
        $username = trim((string)($data['username'] ?? ''));
        $password = (string)($data['password'] ?? '');
        $stmt = $pdo->prepare('SELECT id, username, password_hash, name FROM users WHERE username=?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            respond(401, ['success' => false, 'message' => 'Nama pengguna atau kata sandi salah']);
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['name'] = $user['name'];
        respond(200, ['success' => true, 'data' => ['id'=>(int)$user['id'], 'name'=>$user['name'], 'username'=>$user['username']]]);
    }

    if ($path === 'logout' && $method === 'POST') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        respond(200, ['success' => true, 'message' => 'Berhasil keluar']);
    }

    if ($path === 'auth/me' && $method === 'GET') {
        if (!loggedIn()) respond(401, ['success' => false, 'message' => 'Silakan masuk']);
        respond(200, ['success' => true, 'data' => ['name'=>$_SESSION['name'], 'username'=>$_SESSION['username']]]);
    }

    if (!loggedIn()) respond(401, ['success' => false, 'message' => 'Silakan masuk']);

    if ($path === 'customers' && $method === 'GET') {
        $search = trim((string)($_GET['search'] ?? ''));
        if ($search !== '') {
            $stmt = $pdo->prepare('SELECT id,name,phone,address FROM customers WHERE name LIKE ? OR phone LIKE ? ORDER BY name');
            $stmt->execute(["%{$search}%", "%{$search}%"]);
        } else {
            $stmt = $pdo->query('SELECT id,name,phone,address FROM customers ORDER BY name');
        }
        respond(200, ['success' => true, 'data' => $stmt->fetchAll()]);
    }

    if ($path === 'customers' && $method === 'POST') {
        $data = body();
        $name = requireText($data, 'name', 100);
        $phone = requireText($data, 'phone', 20);
        $address = trim((string)($data['address'] ?? ''));
        if (strlen(preg_replace('/\D/', '', $phone) ?? '') < 8) {
            respond(422, ['success' => false, 'message' => 'Nomor HP minimal 8 digit']);
        }
        $stmt = $pdo->prepare('INSERT INTO customers (name,phone,address) VALUES (?,?,?)');
        try {
            $stmt->execute([$name, $phone, $address ?: null]);
        } catch (PDOException $e) {
            if ((int)$e->getCode() === 23000) respond(409, ['success' => false, 'message' => 'Nomor HP sudah dipakai pelanggan lain']);
            throw $e;
        }
        respond(201, ['success' => true, 'data' => ['id'=>(int)$pdo->lastInsertId()]]);
    }

    if (preg_match('#^customers/([1-9][0-9]*)/history$#', $path, $m) && $method === 'GET') {
        $customer = $pdo->prepare('SELECT id,name,phone,address FROM customers WHERE id=?');
        $customer->execute([(int)$m[1]]);
        $detail = $customer->fetch();
        if (!$detail) respond(404, ['success' => false, 'message' => 'Pelanggan tidak ditemukan']);
        $orders = $pdo->prepare('SELECT id,weight,package,notes,category,status,created_at FROM orders WHERE customer_id=? ORDER BY created_at DESC');
        $orders->execute([(int)$m[1]]);
        respond(200, ['success' => true, 'data' => ['customer'=>$detail, 'orders'=>$orders->fetchAll()]]);
    }

    if ($path === 'orders' && $method === 'GET') {
        $status = trim((string)($_GET['status'] ?? ''));
        $sql = 'SELECT o.id,c.name customer_name,c.phone,o.weight,o.package,o.notes,o.category,o.ai_suggestion,o.status,o.created_at
                FROM orders o JOIN customers c ON c.id=o.customer_id';
        if ($status !== '') {
            $sql .= ' WHERE o.status=?';
            $stmt = $pdo->prepare($sql . ' ORDER BY o.created_at DESC');
            $stmt->execute([$status]);
        } else {
            $stmt = $pdo->query($sql . ' WHERE o.status NOT IN (\'diambil\',\'batal\')
                                      ORDER BY (o.package=\'kilat\') DESC, o.created_at ASC');
        }
        respond(200, ['success' => true, 'data' => $stmt->fetchAll()]);
    }

    if ($path === 'orders' && $method === 'POST') {
        $data = body();
        $customerId = filter_var($data['customer_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $weight = filter_var($data['weight'] ?? null, FILTER_VALIDATE_FLOAT);
        $package = (string)($data['package'] ?? '');
        $category = (string)($data['category'] ?? '');
        if ($customerId === false || $weight === false || $weight <= 0) respond(422, ['success'=>false,'message'=>'customer_id dan berat wajib valid']);
        if (!in_array($package, ['reguler','kilat'], true)) respond(422, ['success'=>false,'message'=>'Paket harus reguler atau kilat']);
        if (!in_array($category, ['biasa','noda','rawan_luntur'], true)) respond(422, ['success'=>false,'message'=>'Kategori harus biasa, noda, atau rawan_luntur']);
        $check = $pdo->prepare('SELECT id FROM customers WHERE id=?');
        $check->execute([$customerId]);
        if (!$check->fetch()) respond(404, ['success'=>false,'message'=>'Pelanggan tidak ditemukan']);
        $notes = trim((string)($data['notes'] ?? ''));
        $suggestion = trim((string)($data['ai_suggestion'] ?? ''));
        $stmt = $pdo->prepare('INSERT INTO orders (customer_id,weight,package,notes,category,ai_suggestion) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$customerId,$weight,$package,$notes ?: null,$category,$suggestion ?: null]);
        respond(201, ['success'=>true,'message'=>'Pesanan dibuat','data'=>['id'=>(int)$pdo->lastInsertId()]]);
    }

    if (preg_match('#^orders/([1-9][0-9]*)/status$#', $path, $m) && $method === 'PATCH') {
        $allowed = ['diterima','dicuci','disetrika','siap','diambil','batal'];
        $status = (string)(body()['status'] ?? '');
        if (!in_array($status, $allowed, true)) respond(422, ['success'=>false,'message'=>'Status tidak valid']);
        $stmt = $pdo->prepare('UPDATE orders SET status=? WHERE id=?');
        $stmt->execute([$status,(int)$m[1]]);
        if ($stmt->rowCount() === 0) {
            $exists = $pdo->prepare('SELECT 1 FROM orders WHERE id=?');
            $exists->execute([(int)$m[1]]);
            if (!$exists->fetchColumn()) respond(404,['success'=>false,'message'=>'Pesanan tidak ditemukan']);
        }
        respond(200, ['success'=>true,'data'=>['id'=>(int)$m[1],'status'=>$status]]);
    }

    if (preg_match('#^orders/([1-9][0-9]*)/category$#', $path, $m) && $method === 'PATCH') {
        $category = (string)(body()['category'] ?? '');
        if (!in_array($category, ['biasa','noda','rawan_luntur'], true)) respond(422, ['success'=>false,'message'=>'Kategori tidak valid']);
        $stmt = $pdo->prepare('UPDATE orders SET category=? WHERE id=?');
        $stmt->execute([$category,(int)$m[1]]);
        if ($stmt->rowCount() === 0) {
            $exists = $pdo->prepare('SELECT 1 FROM orders WHERE id=?');
            $exists->execute([(int)$m[1]]);
            if (!$exists->fetchColumn()) respond(404,['success'=>false,'message'=>'Pesanan tidak ditemukan']);
        }
        respond(200, ['success'=>true,'data'=>['id'=>(int)$m[1],'category'=>$category]]);
    }

    if ($path === 'dashboard' && $method === 'GET') {
        $data = $pdo->query("SELECT COUNT(*) total,
            SUM(status='diterima') diterima,
            SUM(status IN ('dicuci','disetrika')) diproses,
            SUM(status='siap') siap
            FROM orders WHERE status NOT IN ('diambil','batal')")->fetch();
        respond(200,['success'=>true,'data'=>$data]);
    }

    if ($path === 'ai/classify' && $method === 'POST') {
        $data = body();
        $notes = requireText($data, 'notes', 1000);
        $apiKey = env_value('OMNI_API_KEY', '');
        $model = env_value('OMNI_MODEL', '');
        $url = env_value('OMNI_URL', 'https://omni.ib-center.com/v1/chat/completions');
        if ($apiKey === '' || $model === '') respond(503,['success'=>false,'message'=>'AI gagal dikonfigurasi. Pilih kategori secara manual.']);
        $prompt = "Baca catatan cucian berikut dan jawab hanya JSON valid: "
            . "{\"category\":\"biasa|noda|rawan_luntur\",\"suggestion\":\"saran pendek\"}. "
            . "Jangan menjanjikan noda pasti hilang. Catatan: " . $notes;
        $payload = json_encode(['model'=>$model,'messages'=>[
            ['role'=>'system','content'=>'Balas hanya JSON valid tanpa markdown.'],
            ['role'=>'user','content'=>$prompt]
        ],'temperature'=>0.1], JSON_UNESCAPED_UNICODE);
        $ch = curl_init($url);
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20,
            CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$apiKey,'Content-Type: application/json'],CURLOPT_POSTFIELDS=>$payload]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if ($raw === false || $error !== '') respond(504,['success'=>false,'message'=>'AI gagal atau lambat. Pilih kategori secara manual.']);
        if ($code < 200 || $code >= 300) respond(502,['success'=>false,'message'=>'AI gagal. Pilih kategori secara manual.']);
        $result = json_decode($raw,true);
        $content = trim((string)($result['choices'][0]['message']['content'] ?? ''));
        $content = preg_replace('/^```(?:json)?\s*/i','',$content);
        $content = preg_replace('/\s*```$/','',$content);
        $ai = json_decode($content,true);
        if (!is_array($ai) || !in_array($ai['category'] ?? '', ['biasa','noda','rawan_luntur'], true)
            || !is_string($ai['suggestion'] ?? null) || trim($ai['suggestion']) === '') {
            respond(502,['success'=>false,'message'=>'Jawaban AI tidak valid. Pilih kategori secara manual.']);
        }
        respond(200,['success'=>true,'data'=>['category'=>$ai['category'],'suggestion'=>trim($ai['suggestion'])]]);
    }

    respond(404,['success'=>false,'message'=>'Endpoint tidak ditemukan']);
} catch (Throwable $e) {
    respond(500,['success'=>false,'message'=>'Terjadi kesalahan server']);
}
