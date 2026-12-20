<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../db.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$base = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
$path = $requestUri;
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
}
$path = trim($path, '/');

if (str_contains($path, 'api/index.php')) {
    $route = $_GET['route'] ?? '';
} elseif (str_starts_with($path, 'api/')) {
    $route = substr($path, 4);
} else {
    $route = $path;
}
$route = trim($route, '/');

function respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function read_json(): array
{
    $body = file_get_contents('php://input');
    if ($body === '' || $body === false) {
        return [];
    }
    $data = json_decode($body, true);
    if (!is_array($data)) {
        respond(400, ['success' => false, 'message' => 'Body JSON tidak valid']);
    }
    return $data;
}

function require_text(array $data, string $key, int $max = 255): string
{
    $value = trim((string)($data[$key] ?? ''));
    if ($value === '' || mb_strlen($value) > $max) {
        respond(422, ['success' => false, 'message' => "Field {$key} wajib diisi dengan maksimal {$max} karakter"]);
    }
    return $value;
}

try {
    $pdo = db();

    if ($route === 'services' && $method === 'GET') {
        $stmt = $pdo->query('SELECT id, name, unit, price, is_active FROM services ORDER BY id');
        respond(200, ['success' => true, 'data' => $stmt->fetchAll()]);
    }

    if ($route === 'services' && $method === 'POST') {
        $data = read_json();
        $name = require_text($data, 'name', 100);
        $unit = require_text($data, 'unit', 20);
        $price = filter_var($data['price'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($price === false || $price < 0) {
            respond(422, ['success' => false, 'message' => 'price harus berupa angka positif']);
        }
        $stmt = $pdo->prepare('INSERT INTO services (name, unit, price) VALUES (?, ?, ?)');
        $stmt->execute([$name, $unit, $price]);
        respond(201, ['success' => true, 'message' => 'Layanan dibuat', 'data' => ['id' => (int)$pdo->lastInsertId()]]);
    }

    if ($route === 'customers' && $method === 'GET') {
        $search = trim((string)($_GET['search'] ?? ''));
        if ($search !== '') {
            $stmt = $pdo->prepare('SELECT id, name, phone, address FROM customers WHERE name LIKE ? OR phone LIKE ? ORDER BY name');
            $stmt->execute(["%{$search}%", "%{$search}%"]);
        } else {
            $stmt = $pdo->query('SELECT id, name, phone, address FROM customers ORDER BY name');
        }
        respond(200, ['success' => true, 'data' => $stmt->fetchAll()]);
    }

    if ($route === 'customers' && $method === 'POST') {
        $data = read_json();
        $name = require_text($data, 'name', 100);
        $phone = require_text($data, 'phone', 20);
        $address = trim((string)($data['address'] ?? ''));
        if (strlen($phone) < 8) {
            respond(422, ['success' => false, 'message' => 'Nomor telepon minimal 8 digit']);
        }
        $stmt = $pdo->prepare('INSERT INTO customers (name, phone, address) VALUES (?, ?, ?)');
        try {
            $stmt->execute([$name, $phone, $address ?: null]);
        } catch (PDOException $e) {
            if ((int)$e->getCode() === 23000) {
                respond(409, ['success' => false, 'message' => 'Nomor telepon sudah terdaftar']);
            }
            throw $e;
        }
        respond(201, ['success' => true, 'message' => 'Pelanggan dibuat', 'data' => ['id' => (int)$pdo->lastInsertId()]]);
    }

    if ($route === 'orders' && $method === 'GET') {
        $status = trim((string)($_GET['status'] ?? ''));
        $sql = 'SELECT o.id, c.name AS customer_name, c.phone, s.name AS service_name,
                       o.weight, o.quantity, o.notes, o.total_price, o.status, o.created_at
                FROM orders o
                JOIN customers c ON c.id=o.customer_id
                JOIN services s ON s.id=o.service_id';
        if ($status !== '') {
            $sql .= ' WHERE o.status = ?';
            $sql .= ' ORDER BY o.created_at DESC';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$status]);
        } else {
            $sql .= ' ORDER BY o.created_at DESC';
            $stmt = $pdo->query($sql);
        }
        respond(200, ['success' => true, 'data' => $stmt->fetchAll()]);
    }

    if ($route === 'orders' && $method === 'POST') {
        $data = read_json();
        $customerId = filter_var($data['customer_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $serviceId = filter_var($data['service_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $weight = isset($data['weight']) ? filter_var($data['weight'], FILTER_VALIDATE_FLOAT) : null;
        $quantity = isset($data['quantity']) ? filter_var($data['quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : null;
        if ($customerId === false || $serviceId === false) {
            respond(422, ['success' => false, 'message' => 'customer_id dan service_id wajib valid']);
        }
        $stmt = $pdo->prepare('SELECT price, unit FROM services WHERE id=?');
        $stmt->execute([$serviceId]);
        $service = $stmt->fetch();
        if (!$service) {
            respond(404, ['success' => false, 'message' => 'Layanan tidak ditemukan']);
        }
        $customerStmt = $pdo->prepare('SELECT id FROM customers WHERE id=?');
        $customerStmt->execute([$customerId]);
        if (!$customerStmt->fetch()) {
            respond(404, ['success' => false, 'message' => 'Pelanggan tidak ditemukan']);
        }
        $basis = $service['unit'] === 'kg' ? $weight : $quantity;
        if ($basis === false || $basis === null || (float)$basis <= 0) {
            respond(422, ['success' => false, 'message' => 'Jumlah sesuai satuan layanan wajib diisi']);
        }
        $total = round((float)$service['price'] * (float)$basis, 2);
        $notes = trim((string)($data['notes'] ?? ''));
        $aiSuggestion = trim((string)($data['ai_suggestion'] ?? ''));
        $stmt = $pdo->prepare('INSERT INTO orders (customer_id, service_id, weight, quantity, notes, total_price, ai_suggestion)
                               VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $customerId,
            $serviceId,
            $service['unit'] === 'kg' ? $weight : null,
            $service['unit'] !== 'kg' ? $quantity : null,
            $notes ?: null,
            $total,
            $aiSuggestion ?: null,
        ]);
        respond(201, ['success' => true, 'message' => 'Pesanan dibuat', 'data' => ['id' => (int)$pdo->lastInsertId(), 'total_price' => $total]]);
    }

    if (preg_match('#^orders/([1-9][0-9]*)/status$#', $route, $matches) && $method === 'PATCH') {
        $allowed = ['diterima','dicuci','dikeringkan','disetrika','siap','diambil','dibatalkan'];
        $data = read_json();
        $status = (string)($data['status'] ?? '');
        if (!in_array($status, $allowed, true)) {
            respond(422, ['success' => false, 'message' => 'Status tidak valid']);
        }
        $stmt = $pdo->prepare('UPDATE orders SET status=? WHERE id=?');
        $stmt->execute([$status, (int)$matches[1]]);
        if ($stmt->rowCount() === 0) {
            respond(404, ['success' => false, 'message' => 'Pesanan tidak ditemukan']);
        }
        respond(200, ['success' => true, 'message' => 'Status diperbarui', 'data' => ['id' => (int)$matches[1], 'status' => $status]]);
    }

    if ($route === 'dashboard' && $method === 'GET') {
        $counts = $pdo->query("SELECT
            COUNT(*) AS total,
            SUM(status='diterima') AS diterima,
            SUM(status IN ('dicuci','dikeringkan','disetrika')) AS diproses,
            SUM(status='siap') AS siap
            FROM orders")->fetch();
        respond(200, ['success' => true, 'data' => $counts]);
    }

    if ($route === 'ai/suggest' && $method === 'POST') {
        $data = read_json();
        $service = require_text($data, 'service', 100);
        $basis = trim((string)($data['basis'] ?? ''));
        $notes = trim((string)($data['notes'] ?? ''));
        if ($basis === '' || mb_strlen($basis) > 100) {
            respond(422, ['success' => false, 'message' => 'basis wajib diisi']);
        }
        $apiKey = env_value('OMNI_API_KEY', '');
        $model = env_value('OMNI_MODEL', '');
        $url = env_value('OMNI_URL', 'https://omni.ib-center.com/v1/chat/completions');
        if ($apiKey === '' || $model === '') {
            respond(503, ['success' => false, 'message' => 'Fitur AI belum dikonfigurasi di server. Data tetap dapat diisi manual.']);
        }

        $prompt = "Anda asisten laundry berbahasa Indonesia. Berikan objek JSON dengan tiga kunci: catatan_cuci, estimasi_waktu, tips_pelanggan. "
            . "Tidak menyebutkan harga. Layanan: {$service}. Jumlah: {$basis}. Catatan: " . ($notes ?: 'tidak ada') . ". "
            . "Catatan cuci maksimal 180 karakter. Estimasi waktu maksimal 50 karakter. Tips maksimal 100 karakter.";
        $payload = json_encode([
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'Balas hanya dengan JSON yang valid, bukan markdown.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.2,
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => $payload,
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        if ($raw === false || $curlError !== '') {
            respond(504, ['success' => false, 'message' => 'OmniRoute tidak dapat dijangkau atau lambat. Gunakan pengisian manual.']);
        }
        if ($httpCode < 200 || $httpCode >= 300) {
            respond(502, ['success' => false, 'message' => 'OmniRoute menolak permintaan. Gunakan pengisian manual.']);
        }
        $result = json_decode($raw, true);
        $content = $result['choices'][0]['message']['content'] ?? '';
        $content = trim((string)$content);
        if (str_starts_with($content, '```')) {
            $content = preg_replace('/^```(?:json)?\s*/i', '', $content);
            $content = preg_replace('/\s*```$/', '', $content);
        }
        $ai = json_decode($content, true);
        if (!is_array($ai)
            || !isset($ai['catatan_cuci'], $ai['estimasi_waktu'], $ai['tips_pelanggan'])
            || !is_string($ai['catatan_cuci'])
            || !is_string($ai['estimasi_waktu'])
            || !is_string($ai['tips_pelanggan'])) {
            respond(502, ['success' => false, 'message' => 'Jawaban AI tidak valid atau tidak lengkap. Gunakan pengisian manual.']);
        }
        foreach (['catatan_cuci' => 180, 'estimasi_waktu' => 50, 'tips_pelanggan' => 100] as $key => $limit) {
            if (trim($ai[$key]) === '' || mb_strlen($ai[$key]) > $limit) {
                respond(502, ['success' => false, 'message' => 'Jawaban AI gagal pemeriksaan. Gunakan pengisian manual.']);
            }
        }
        respond(200, ['success' => true, 'data' => $ai]);
    }

    respond(404, ['success' => false, 'message' => 'Endpoint tidak ditemukan']);
} catch (Throwable $e) {
    respond(500, ['success' => false, 'message' => 'Terjadi kesalahan server']);
}
