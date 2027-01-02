<?php
namespace App\Controllers;
use PDO;
use App\Core\Controller;
use App\Core\Dotenv;
use App\Core\TelegramBotService;
use App\Models\TelegramSessionModel;
use Throwable;
class TelegramWebhookController extends Controller
{
private TelegramSessionModel $sessionModel;
private TelegramBotService $bot;
private array $allowedChatIds = [];
public function __construct(PDO $pdo)
{
parent::__construct($pdo);
$this->sessionModel = new TelegramSessionModel($pdo);
$token = (string) Dotenv::get('TELEGRAM_BOT_TOKEN', '');
$this->bot = new TelegramBotService($token);
$rawAllowed = trim((string) Dotenv::get('TELEGRAM_ALLOWED_CHAT_IDS', ''));
if ($rawAllowed !== '') {
$this->allowedChatIds = array_values(array_filter(array_map('trim', explode(',', $rawAllowed))));
}
}
/**
* Endpoint POST webhook untuk server live (HTTPS).
*/
public function webhook(): void
{
header('Content-Type: application/json; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'error' => 'Method not allowed'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return;
        }
        $secret = trim((string) Dotenv::get('TELEGRAM_WEBHOOK_SECRET', ''));
if ($secret === '') {
http_response_code(503);
echo json_encode(['ok' => false, 'error' => 'Webhook secret not configured']);
return;
}
$headerSecret = (string) ($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '');
if (!hash_equals($secret, $headerSecret)) {
http_response_code(403);
echo json_encode(['ok' => false, 'error' => 'Forbidden']);
return;
}
$raw = file_get_contents('php://input');
$update = json_decode($raw ?: '{}', true);
if (is_array($update) && isset($update['message'])) {
try {
            $this->handleUpdate($update);
        } catch (Throwable $e) {
            error_log('TelegramWebhookController error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'Internal error'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return;
        }
}
echo json_encode(['ok' => true]);
}
/**
* Pemroses utama update Telegram (dipakai oleh webhook maupun bin/telegram_poll.php).
*/
public function handleUpdate(array $update): void
{
$message = $update['message'] ?? null;
if (!is_array($message)) {
return;
}
$chatId = (string) ($message['chat']['id'] ?? '');
if ($chatId === '') {
return;
}
// Whitelist keamanan jika TELEGRAM_ALLOWED_CHAT_IDS diisi di .env
if (empty($this->allowedChatIds) || !in_array($chatId, $this->allowedChatIds, true)) {
$this->bot->sendMessage($chatId, "Akses ditolak. Chat ID Anda: <code>". htmlspecialchars($chatId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ."</code>");
return;
}
$text = trim((string) ($message['text'] ?? ''));
// Command reset / mulai ulang kapan saja
if (strcasecmp($text, '/wake-up') === 0 || strcasecmp($text, '/start') === 0) {
$this->sessionModel->saveState($chatId, 'choose_action', []);
$this->bot->sendMessage(
$chatId,
"Halo! Website sudah aktif.
<b>Apa yang diinginkan?</b>
1. Buat artikel
Balas dengan angka <b>1</b>."
);
return;
}
$session = $this->sessionModel->getByChatId($chatId);
$step = $session['step'] ?? 'idle';
$payload = json_decode($session['payload_json'] ?? '{}', true);
if (!is_array($payload)) {
$payload = [];
}
switch ($step) {
case 'choose_action':
if ($text === '1') {
$this->sessionModel->saveState($chatId, 'ask_topic', []);
$this->bot->sendMessage(
$chatId,
"Baik, kita buat artikel baru.
"
. "<b>Topiknya apa?</b>
"
. "<i>Tips command opsional di akhir kalimat:</i>
"
. "• <code>/length300</code> atau <code>/length1500</code> (default 300 kata)
"
. "• <code>/modecasual</code>, <code>/modeformal</code>, <code>/modeinformatif</code>, <code>/modepersuasif</code>
"
. "• <code>/languageIndonesia</code> atau <code>/languageEnglish</code>
"
. "Contoh:
<code>Cara merawat ikan koki /length800 /modecasual /languageIndonesia</code>"
);
} else {
$this->bot->sendMessage($chatId, "Pilihan saat ini hanya <b>1</b> (Buat artikel). Balas dengan <b>1</b>.");
}
break;
case 'ask_topic':
if ($text === '') {
$this->bot->sendMessage($chatId, "Silakan ketik topik artikelnya.");
return;
}
$parsed = TelegramBotService::parseTopicCommands($text);
if ($parsed['topic'] === '') {
$this->bot->sendMessage($chatId, "Topik tidak boleh kosong. Contoh: <code>Tips SEO /length500</code>");
return;
}
$payload = array_merge($payload, $parsed);
$this->sessionModel->saveState($chatId, 'ask_sources', $payload);
$this->bot->sendMessage(
$chatId,
"Topik dicatat:
"
. "• Topik: <b>" . htmlspecialchars($parsed['topic']) . "</b>
"
. "• Panjang: <b>{$parsed['length']}</b> kata
"
. "• Mode: <b>{$parsed['mode']}</b>
"
. "• Bahasa: <b>{$parsed['language']}</b>
"
. "Sekarang kirimkan <b>source-of-truth</b> (bisa beberapa URL dipisah baris baru, atau ketik catatan langsung)."
);
break;
case 'ask_sources':
if ($text === '') {
$this->bot->sendMessage($chatId, "Kirimkan minimal 1 URL atau teks referensi.");
return;
}
$payload['sources'] = $text;
$this->sessionModel->saveState($chatId, 'ask_photo', $payload);
$this->bot->sendMessage(
$chatId,
"Source-of-truth diterima.
Sekarang silakan <b>kirim/embed file photo</b> untuk thumbnail artikel."
);
break;
case 'ask_photo':
$photos = $message['photo'] ?? [];
if (empty($photos) || !is_array($photos)) {
$this->bot->sendMessage($chatId, "Mohon kirimkan <b>file gambar/photo</b> (bukan teks).");
return;
}
$largest = end($photos);
$fileId = (string) ($largest['file_id'] ?? '');
$uploadDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'photos';
$savedPath = $this->bot->downloadFileToUploads($fileId, $uploadDir);
if (!$savedPath) {
$this->bot->sendMessage($chatId, "Gagal mengunduh foto dari Telegram. Coba kirim ulang.");
return;
}
$payload['photo'] = $savedPath;
// Ambil daftar kategori aktif dari database
$stmt = $this->pdo->query("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name ASC");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
if (empty($categories)) {
$this->createArticleAndFinish($chatId, $payload, null);
return;
}
$payload['category_map'] = [];
$listText = "Foto berhasil disimpan!
<b>Pilih kategori artikel</b> (balas dengan angkanya):
";
foreach ($categories as $i => $cat) {
$num = $i + 1;
$payload['category_map'][$num] = (int) $cat['id'];
$listText .= "{$num}. " . htmlspecialchars($cat['name']) . "
";
}
$this->sessionModel->saveState($chatId, 'ask_category', $payload);
$this->bot->sendMessage($chatId, $listText);
break;
case 'ask_category':
$map = $payload['category_map'] ?? [];
$choice = (int) $text;
if (!isset($map[$choice])) {
$this->bot->sendMessage($chatId, "Nomor kategori tidak valid. Pilih angka sesuai daftar di atas.");
return;
}
$this->createArticleAndFinish($chatId, $payload, (int) $map[$choice]);
break;
default:
$this->bot->sendMessage($chatId, "Ketik <code>/wake-up</code> untuk memulai.");
break;
}
}
private function createArticleAndFinish(string $chatId, array $payload, ?int $categoryId): void
{
try {
$topic = (string) ($payload['topic'] ?? 'Artikel Baru');
$length = (int) ($payload['length'] ?? 300);
$mode = (string) ($payload['mode'] ?? 'informatif');
$language = (string) ($payload['language'] ?? 'Indonesia');
$sources = (string) ($payload['sources'] ?? '');
$photo = (string) ($payload['photo'] ?? '');
// Clamp SEO sesuai batas aman pixel Google SERP
$seoTitle = TelegramBotService::clampSeoText($topic, 60);
$metaDesc = TelegramBotService::clampSeoText(
$topic . ' — ditulis dengan gaya ' . $mode . ' (' . $length . ' kata, ' . $language . ').',
155
);
$slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $topic), '-'));
if ($slug === '') {
$slug = 'artikel-' . time();
} else {
$slug .= '-' . substr((string) time(), -4);
}
// Placeholder konten terstruktur (siap dihubungkan ke AI generator Anda)
$contentHtml = "<h2>" . htmlspecialchars($topic) . "</h2>
"
. "<p><strong>Mode:</strong> " . htmlspecialchars($mode)
. " | <strong>Target Panjang:</strong> {$length} kata"
. " | <strong>Bahasa:</strong> " . htmlspecialchars($language) . "</p>
"
. "<p>" . nl2br(htmlspecialchars($sources)) . "</p>";
$stmt = $this->pdo->prepare(
"INSERT INTO articles (category_id, title, slug, excerpt, content, thumbnail, status, created_at, updated_at)
VALUES (?, ?, ?, ?, ?, ?, 'draft', NOW(), NOW())"
);
$stmt->execute([
$categoryId,
$seoTitle,
$slug,
$metaDesc,
$contentHtml,
$photo,
]);
$articleId = (int) $this->pdo->lastInsertId();
$this->sessionModel->reset($chatId);
$this->bot->sendMessage(
$chatId,
"Selesai! Draf artikel berhasil disimpan.
"
. "• ID: <b>#{$articleId}</b>
"
. "• Title (<=60 char): <b>" . htmlspecialchars($seoTitle) . "</b>
"
. "• Meta Desc (<=155 char): " . htmlspecialchars($metaDesc) . "
"
. "• Slug: <code>{$slug}</code>
"
. "• Status: <b>draft</b>
"
. "Ketik <code>/wake-up</code> untuk membuat artikel lagi."
);
} catch (Throwable $e) {
$this->bot->sendMessage($chatId, "Gagal menyimpan artikel: " . htmlspecialchars($e->getMessage()));
}
}
}