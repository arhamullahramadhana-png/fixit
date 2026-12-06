<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function pesan_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function format_pesan(array $pesan, int $userId): array
{
    return [
        'id'        => (int) $pesan['id'],
        'sender_id' => (int) $pesan['sender_id'],
        'nama'      => (string) ($pesan['nama_pengirim'] ?? ''),
        'isi'       => (string) $pesan['isi'],
        'waktu'     => format_tanggal($pesan['dibuat_pada'], true),
        'jam'       => date('H:i', strtotime((string) $pesan['dibuat_pada'])),
        'mine'      => (int) $pesan['sender_id'] === $userId,
    ];
}

if (!is_logged_in()) {
    pesan_json(['ok' => false, 'error' => 'Silakan masuk terlebih dahulu.'], 401);
}

$userId = (int) current_user()['id'];
$metode = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$input = [];

if ($metode === 'POST') {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        pesan_json(['ok' => false, 'error' => 'Sesi formulir sudah kedaluwarsa. Muat ulang halaman.'], 419);
    }

    $body = file_get_contents('php://input');
    $decoded = json_decode($body ?: '[]', true);
    if (is_array($decoded)) {
        $input = $decoded;
    }
}

$offerId = isset($_GET['offer_id'])
    ? (int) $_GET['offer_id']
    : (int) ($input['offer_id'] ?? $_POST['offer_id'] ?? 0);
$offer = $repo->offer($offerId);

if (!$offer || ((int) $offer['user_id'] !== $userId && (int) $offer['teknisi_id'] !== $userId)) {
    pesan_json(['ok' => false, 'error' => 'Percakapan tidak ditemukan.'], 403);
}

if ($metode === 'POST') {
    if ($offer['status'] !== 'diterima') {
        pesan_json(['ok' => false, 'error' => 'Percakapan ini sudah ditutup.'], 409);
    }

    $isi = trim((string) ($input['isi'] ?? ($_POST['isi'] ?? '')));

    if ($isi === '') {
        pesan_json(['ok' => false, 'error' => 'Pesan tidak boleh kosong.'], 422);
    }
    if (mb_strlen($isi) > 2000) {
        pesan_json(['ok' => false, 'error' => 'Pesan maksimal 2.000 karakter.'], 422);
    }

    $terakhir = (int) ($_SESSION['chat_terakhir'][$offerId] ?? 0);
    if ((time() - $terakhir) < 1) {
        pesan_json(['ok' => false, 'error' => 'Tunggu sebentar sebelum mengirim pesan lagi.'], 429);
    }

    try {
        $messageId = $repo->sendMessage($offerId, $userId, $isi);
        $_SESSION['chat_terakhir'][$offerId] = time();
        $pesan = $repo->message($messageId);
        pesan_json([
            'ok'   => true,
            'data' => [
                'message' => $pesan ? format_pesan($pesan, $userId) : null,
                'status'  => $offer['status'],
            ],
        ]);
    } catch (Throwable $e) {
        error_log('Kirim pesan gagal: ' . $e->getMessage());
        pesan_json(['ok' => false, 'error' => 'Pesan gagal dikirim. Coba lagi.'], 500);
    }
}

if (!in_array($offer['status'], ['diterima', 'selesai'], true)) {
    pesan_json(['ok' => false, 'error' => 'Chat belum dibuka.'], 409);
}

$afterId = isset($_GET['after_id']) ? max(0, (int) $_GET['after_id']) : 0;
$messages = $repo->messagesForOffer($offerId, $afterId, 200);

if ($offer['status'] === 'diterima') {
    $repo->markMessagesRead($offerId, $userId);
}

$data = array_map(fn (array $pesan): array => format_pesan($pesan, $userId), $messages);
$lastId = $afterId;
if ($messages) {
    $lastId = (int) $messages[count($messages) - 1]['id'];
}

pesan_json([
    'ok'   => true,
    'data' => [
        'messages' => $data,
        'last_id'  => $lastId,
        'status'   => $offer['status'],
    ],
]);
