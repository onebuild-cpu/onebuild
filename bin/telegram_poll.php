<?php
// Jalankan di terminal lokal: C:\xampp\php\php.exe .\bin\telegram_poll.php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require_once __DIR__ . '/../app/Core/Autoloader.php';
\App\Core\Autoloader::addNamespace('App', __DIR__ . '/../app');
\App\Core\Autoloader::register();

require_once __DIR__ . '/../config/database.php';

$token = (string) \App\Core\Dotenv::get('TELEGRAM_BOT_TOKEN', '');
if ($token === '') {
    exit("ERROR: TELEGRAM_BOT_TOKEN belum diisi di file .env\n");
}

$controller = new \App\Controllers\TelegramWebhookController($pdo);
$offset = 0;

echo "Telegram polling aktif... Tekan Ctrl+C untuk berhenti.\n";

while (true) {
    $url = "https://api.telegram.org/bot{$token}/getUpdates?timeout=20&offset={$offset}";
    $raw = @file_get_contents($url);
    $data = json_decode($raw ?: '{}', true);

    if (!empty($data['ok']) && !empty($data['result'])) {
        foreach ($data['result'] as $update) {
            $offset = ((int) $update['update_id']) + 1;
            $controller->handleUpdate($update);
        }
    }
    sleep(1);
}
