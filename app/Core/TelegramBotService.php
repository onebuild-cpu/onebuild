<?php
namespace App\Core;

class TelegramBotService
{
    private string $token;
    private string $apiBase;

    public function __construct(string $token)
    {
        $this->token = trim($token);
        $this->apiBase = 'https://api.telegram.org/bot' . $this->token;
    }

    /**
     * Kirim pesan teks ke chat_id Telegram.
     */
    public function sendMessage(int|string $chatId, string $text, string $parseMode = 'HTML'): array
    {
        return $this->request('sendMessage', [
            'chat_id'    => $chatId,
            'text'       => $text,
            'parse_mode' => $parseMode,
        ]);
    }

    /**
     * Ambil info file dari Telegram (dipakai untuk download photo).
     */
    public function getFile(string $fileId): array
    {
        return $this->request('getFile', [
            'file_id' => $fileId,
        ]);
    }

    /**
     * Unduh file dari Telegram ke folder uploads/photos/ dan kembalikan relative path.
     */
    public function downloadFileToUploads(string $fileId, string $uploadDir): ?string
    {
        $info = $this->getFile($fileId);
        $filePath = $info['result']['file_path'] ?? '';
        if ($filePath === '') {
            return null;
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION) ?: 'jpg');
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            $ext = 'jpg';
        }

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $filename = 'tg_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $target = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
        $downloadUrl = 'https://api.telegram.org/file/bot' . $this->token . '/' . $filePath;

        $maxBytes = 10 * 1024 * 1024;
        $ch = curl_init($downloadUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER  => true,
            CURLOPT_FOLLOWLOCATION  => true,
            CURLOPT_MAXREDIRS       => 3,
            CURLOPT_PROTOCOLS       => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_TIMEOUT         => 30,
            CURLOPT_NOPROGRESS      => false,
            CURLOPT_PROGRESSFUNCTION => static function ($ch, $dlTotal, $dlNow) use ($maxBytes): int {
                return ($dlNow > $maxBytes || $dlTotal > $maxBytes) ? 1 : 0;
            },
        ]);
        $binary = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($binary) || $binary === '' || strlen($binary) > $maxBytes || $httpCode !== 200) {
            return null;
        }

        $imgInfo = @getimagesizefromstring($binary);
        if ($imgInfo === false) {
            return null;
        }

        if (file_put_contents($target, $binary, LOCK_EX) === false) {
            return null;
        }
        return '/uploads/photos/' . $filename;
    }

    /**
     * Parse topik dan command tambahan:
     * /length1500, /modecasual, /modeformal, /modeinformatif, /modepersuasif, /languageIndonesia, /languageEnglish
     */
    public static function parseTopicCommands(string $rawInput): array
    {
        $length = 300;
        $mode = 'informatif';
        $language = 'Indonesia';
        $text = trim($rawInput);

        if (preg_match('/\/length(\d+)/i', $text, $m)) {
            $length = max(150, min(5000, (int) $m[1]));
            $text = str_replace($m[0], '', $text);
        }

        if (preg_match('/\/mode(casual|formal|informatif|persuasif)/i', $text, $m)) {
            $mode = strtolower($m[1]);
            $text = str_replace($m[0], '', $text);
        }

        if (preg_match('/\/language([a-zA-Z]+)/i', $text, $m)) {
            $language = ucfirst(strtolower($m[1]));
            $text = str_replace($m[0], '', $text);
        }

        $cleanTopic = trim((string) preg_replace('/\s+/', ' ', $text));

        return [
            'topic'    => $cleanTopic,
            'length'   => $length,
            'mode'     => $mode,
            'language' => $language,
        ];
    }

    /**
     * Potong teks SEO di batas kata agar aman untuk batas pixel Google SERP.
     * Title: ~60 karakter (~580px), Meta Description: ~155 karakter (~920px).
     */
    public static function clampSeoText(string $text, int $maxChars): string
    {
        $text = trim((string) preg_replace('/\s+/', ' ', strip_tags($text)));
        if (mb_strlen($text, 'UTF-8') <= $maxChars) {
            return $text;
        }
        $cut = mb_substr($text, 0, $maxChars, 'UTF-8');
        $lastSpace = mb_strrpos($cut, ' ', 0, 'UTF-8');
        if ($lastSpace !== false && $lastSpace > (int) ($maxChars * 0.6)) {
            $cut = mb_substr($cut, 0, $lastSpace, 'UTF-8');
        }
        return rtrim($cut, " ,.;:-") . '...';
    }

    /**
     * Panggil endpoint Telegram Bot API.
     */
    private function request(string $method, array $params): array
    {
        if ($this->token === '') {
            return ['ok' => false, 'description' => 'TELEGRAM_BOT_TOKEN kosong'];
        }

        $url = $this->apiBase . '/' . $method;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($params),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
        ]);
        $response = curl_exec($ch);
        curl_close($ch);

        if ($response === false) {
            return ['ok' => false, 'description' => 'cURL error'];
        }

        $decoded = json_decode($response, true);
        return is_array($decoded) ? $decoded : ['ok' => false, 'description' => 'Invalid JSON'];
    }
}
