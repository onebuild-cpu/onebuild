<?php
namespace App\Controllers;

use PDO;
use App\Core\Controller;
use App\Core\Dotenv;
use App\Core\Seo;
use App\Models\SettingModel;

class ChatController extends Controller
{
    private string $kbDir;
    private SettingModel $settings;

    /**
     * Fallback defaults used only when the matching setting has not been
     * configured yet via the admin "Chat Assistant" settings screen.
     */
    private const DEFAULT_ASSISTANT_NAME = 'Asisten Virtual';
    private const DEFAULT_SITE_NAME = 'Situs Kami';
    private const DEFAULT_WA_NUMBER = ''; // e.g. 6281234567890
    private const DEFAULT_GREETING = 'Halo! Selamat datang. Boleh kenalan dulu—dengan Kak siapa ini?';

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->kbDir = dirname(__DIR__, 2) . '/storage/chat_kb';
        $this->settings = new SettingModel($pdo);
    }

    /**
     * Small helper around SettingModel::getValue() with a fallback default.
     */
    private function setting(string $key, string $default = ''): string
    {
        $value = trim($this->settings->getValue($key));
        return $value !== '' ? $value : $default;
    }

    private function assistantName(): string
    {
        return $this->setting('chat_assistant_name', self::DEFAULT_ASSISTANT_NAME);
    }

    private function siteName(): string
    {
        return $this->setting('chat_site_name', self::DEFAULT_SITE_NAME);
    }

    private function waNumber(): string
    {
        // Digits only, e.g. 6281234567890
        return preg_replace('/\D+/', '', $this->setting('chat_wa_number', self::DEFAULT_WA_NUMBER)) ?? '';
    }

    private function waUrl(): string
    {
        $number = $this->waNumber();
        return $number !== '' ? ('https://wa.me/' . $number) : '';
    }

    private function waDisplay(): string
    {
        return $this->setting('chat_wa_display', $this->waNumber());
    }

    private function greetingTemplate(): string
    {
        return $this->setting('chat_greeting', self::DEFAULT_GREETING);
    }

    public function index(): void
    {
        $sessionData = $this->getOrCreateSession();
        $messages = $this->loadSessionMessages((int) $sessionData['id']);

        if (empty($messages)) {
            $greeting = $this->greetingTemplate();
            $this->saveMessage((int) $sessionData['id'], 'assistant', $greeting);
            $messages = $this->loadSessionMessages((int) $sessionData['id']);
        }

        $assistantName = $this->assistantName();
        $siteName = $this->siteName();

        $this->view('chat/index', [
            'pageTitle' => "Chat dengan {$assistantName} | {$siteName}",
            'metaDescription' => "Tanya informasi, bantuan, dan layanan {$siteName} bersama {$assistantName}.",
            'canonicalUrl' => Seo::absoluteUrl('/chat'),
            'ogImage' => '',
            'messages' => $messages,
            'customerName' => $sessionData['customer_name'] ?? '',
            'customerPhone' => $sessionData['customer_phone'] ?? '',
        ]);
    }

    public function send(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'error' => 'Method not allowed'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            return;
        }

        $rawBody = file_get_contents('php://input');
        $jsonData = is_string($rawBody) ? json_decode($rawBody, true) : null;
        $userText = trim((string) ($jsonData['message'] ?? ($_POST['message'] ?? '')));

        // Rate limit lintas-request per IP (20 pesan / 60 detik, tanpa bergantung pada cookie session)
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (!$this->allowChatRateLimit($ip, 20, 60)) {
            http_response_code(429);
            echo json_encode(['ok' => false, 'error' => 'Terlalu banyak pesan. Silakan tunggu sebentar.'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            return;
        }

        if ($userText === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Pesan tidak boleh kosong.'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            return;
        }

        if (mb_strlen($userText, 'UTF-8') > 2000) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Pesan terlalu panjang (maksimal 2000 karakter).'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            return;
        }

        $sessionData = $this->getOrCreateSession();
        $sessionId = (int) $sessionData['id'];

        $this->saveMessage($sessionId, 'user', $userText);

        $customerName = trim((string) ($sessionData['customer_name'] ?? ''));
        $customerPhone = trim((string) ($sessionData['customer_phone'] ?? ''));
        $assistantName = $this->assistantName();

        if ($customerName === '') {
            $extractedName = $this->extractName($userText);
            if ($extractedName !== null) {
                $this->updateSessionLead($sessionId, $extractedName, null);
                $reply = "Salam kenal, Kak {$extractedName}! Boleh sekalian minta nomor WhatsApp-nya? "
                    . "Supaya kalau nanti perlu kirim info lebih lanjut, promo, atau {$assistantName} bantu follow up, bisa langsung terhubung.";
                $this->saveMessage($sessionId, 'assistant', $reply);
                echo json_encode(['ok' => true, 'reply' => $reply], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                return;
            }

            $kbContext = $this->loadKnowledgeBaseRecursive('index.md');
            $answer = $this->askAi($kbContext, $this->loadSessionMessages($sessionId), '', '');
            $reply = $answer . "\n\nNgomong-ngomong, boleh tahu dengan Kak siapa saya ngobrol?";
            $this->saveMessage($sessionId, 'assistant', $reply);
            echo json_encode(['ok' => true, 'reply' => $reply], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            return;
        }

        if ($customerPhone === '') {
            $extractedPhone = $this->extractPhone($userText);
            if ($extractedPhone !== null) {
                $this->updateSessionLead($sessionId, $customerName, $extractedPhone);
                $reply = "Siap, nomor WhatsApp Kak {$customerName} sudah tercatat ya. "
                    . "Sekarang ada yang bisa saya bantu?";
                $this->saveMessage($sessionId, 'assistant', $reply);
                echo json_encode(['ok' => true, 'reply' => $reply], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                return;
            }

            $kbContext = $this->loadKnowledgeBaseRecursive('index.md');
            $answer = $this->askAi($kbContext, $this->loadSessionMessages($sessionId), $customerName, '');
            $reply = $answer . "\n\nBoleh sekalian share nomor WhatsApp Kak {$customerName} biar {$assistantName} mudah menghubungi kalau diperlukan?";
            $this->saveMessage($sessionId, 'assistant', $reply);
            echo json_encode(['ok' => true, 'reply' => $reply], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            return;
        }

        $kbContext = $this->loadKnowledgeBaseRecursive('index.md');
        $history = $this->loadSessionMessages($sessionId);
        $reply = $this->askAi($kbContext, $history, $customerName, $customerPhone);
        $this->saveMessage($sessionId, 'assistant', $reply);

        echo json_encode(['ok' => true, 'reply' => $reply], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function friendlyFallback(string $prefix = 'Maaf, asisten sedang ada kendala sebentar.'): string
    {
        $waUrl = $this->waUrl();
        $assistantName = $this->assistantName();

        if ($waUrl === '') {
            return $prefix . " Silakan coba lagi sebentar lagi.";
        }

        return $prefix . " Kakak bisa langsung [chat WhatsApp ke {$assistantName}]({$waUrl}) ya.";
    }

    private function extractName(string $text): ?string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $text));
        if ($clean === '' || preg_match('/\d{6,}/', $clean)) {
            return null;
        }

        if (preg_match('/^(halo|hallo|hai|hi|hey|pagi|selamat\s+pagi|siang|selamat\s+siang|sore|selamat\s+sore|malam|selamat\s+malam|permisi|tes|test|ping|ok|oke)$/i', $clean)) {
            return null;
        }

        if (preg_match('/\b(harga|berapa|garansi|alamat|lokasi|promo|bisa|apa|mana)\b/i', $clean) && str_word_count($clean) > 3) {
            return null;
        }

        if (preg_match('/(?:nama\s+(?:saya|aku|gue)\s+|saya\s+|aku\s+|panggil\s+(?:saya|aku)\s+|kak\s+)?([A-Za-z][A-Za-z\s\.\']{1,35})$/u', $clean, $m)) {
            $candidate = trim($m[1]);
            $words = preg_split('/\s+/', $candidate);
            if (count($words) >= 1 && count($words) <= 4) {
                return ucwords(strtolower($candidate));
            }
        }

        return null;
    }

    private function extractPhone(string $text): ?string
    {
        $digits = preg_replace('/\D+/', '', $text);
        if (strlen($digits) >= 9 && strlen($digits) <= 15) {
            if (strpos($digits, '0') === 0) {
                return '62' . substr($digits, 1);
            }
            return $digits;
        }
        return null;
    }

    private function loadKnowledgeBaseRecursive(string $entryFile, array &$visited = [], int $depth = 0): string
    {
        if ($depth > 4) {
            return '';
        }

        $baseReal = realpath($this->kbDir);
        if ($baseReal === false) {
            return '';
        }

        $candidatePath = $baseReal . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $entryFile);
        $realFile = realpath($candidatePath);
        if ($realFile === false || strpos($realFile, $baseReal) !== 0 || !is_file($realFile)) {
            return '';
        }

        if (isset($visited[$realFile])) {
            return '';
        }
        $visited[$realFile] = true;

        $content = (string) file_get_contents($realFile);
        $output = "\n\n--- FILE: " . basename($realFile) . " ---\n" . $content;

        if (preg_match_all('/\(([^()\s]+\.md)\)/i', $content, $matches)) {
            foreach ($matches[1] as $linkedMd) {
                $subDir = dirname($entryFile);
                $relPath = ($subDir !== '.' && $subDir !== '') ? ($subDir . '/' . ltrim($linkedMd, '/')) : ltrim($linkedMd, '/');
                $output .= $this->loadKnowledgeBaseRecursive($relPath, $visited, $depth + 1);
            }
        }

        return $output;
    }

    /**
     * Pull related internal pages & articles from the database as extra
     * retrieval context (RAG), matched against keywords in the user's
     * latest message.
     */
    private function loadDynamicSiteContext(string $userMessage): string
    {
        $chunks = [];
        $q = mb_strtolower(trim($userMessage), 'UTF-8');

        // Extract unique keywords (3+ chars) to match against title/content
        $rawWords = preg_split('/[^\p{L}\p{N}-]+/u', $q) ?: [];
        $stopWords = ['yang', 'dan', 'atau', 'untuk', 'dari', 'dengan', 'ini', 'itu', 'ada', 'apa', 'bisa', 'mau', 'saya', 'aku', 'kak', 'mas', 'mbak', 'info', 'tanya', 'dong', 'nih', 'ya', 'tidak', 'gak', 'nggak', 'bagaimana', 'gimana', 'berapa'];
        $keywords = [];
        foreach ($rawWords as $w) {
            if (mb_strlen($w, 'UTF-8') >= 3 && !in_array($w, $stopWords, true)) {
                $keywords[] = $w;
            }
        }
        $keywords = array_slice(array_values(array_unique($keywords)), 0, 5);

        try {
            // 1. Published pages (tabel pages)
            $pages = [];
            if (!empty($keywords)) {
                $likeConds = [];
                $params = [];
                foreach ($keywords as $kw) {
                    $likeConds[] = '(p.title LIKE ? OR p.slug LIKE ? OR p.html_content LIKE ?)';
                    $like = '%' . $kw . '%';
                    $params[] = $like;
                    $params[] = $like;
                    $params[] = $like;
                }
                $sql = "SELECT p.title, p.slug, p.html_content
                        FROM pages p
                        WHERE p.status = 'published'
                          AND (" . implode(' OR ', $likeConds) . ")
                        ORDER BY p.updated_at DESC
                        LIMIT 4";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);
                $pages = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }

            // Fallback: if nothing matched, take the latest pages (max 5)
            if (empty($pages)) {
                $stmt = $this->pdo->query(
                    "SELECT p.title, p.slug, p.html_content
                     FROM pages p
                     WHERE p.status = 'published' AND p.is_site_page = 0
                     ORDER BY p.title ASC
                     LIMIT 5"
                );
                $pages = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
            }

            if (!empty($pages)) {
                $lines = ["[HALAMAN TERKAIT]"];
                foreach ($pages as $p) {
                    $title = trim((string) ($p['title'] ?? ''));
                    $url = Seo::absoluteUrl('/' . ltrim((string) ($p['slug'] ?? ''), '/'));
                    $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($p['html_content'] ?? ''))) ?? '');
                    $snippet = mb_substr($plain, 0, 280, 'UTF-8');
                    $lines[] = "- {$title} ({$url})" . ($snippet !== '' ? ": {$snippet}..." : '');
                }
                $chunks[] = implode("\n", $lines);
            }

            // 2. Latest / relevant blog articles (tabel articles)
            $articles = [];
            if (!empty($keywords)) {
                $likeConds = [];
                $params = [];
                foreach ($keywords as $kw) {
                    $likeConds[] = '(title LIKE ? OR excerpt LIKE ? OR content LIKE ?)';
                    $like = '%' . $kw . '%';
                    $params[] = $like;
                    $params[] = $like;
                    $params[] = $like;
                }
                $sql = "SELECT title, slug, excerpt, content
                        FROM articles
                        WHERE status = 'published'
                          AND (" . implode(' OR ', $likeConds) . ")
                        ORDER BY created_at DESC
                        LIMIT 3";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);
                $articles = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }

            if (!empty($articles)) {
                $lines = ["[ARTIKEL TERKAIT]"];
                foreach ($articles as $a) {
                    $title = trim((string) ($a['title'] ?? ''));
                    $url = Seo::absoluteUrl('/artikel/' . ltrim((string) ($a['slug'] ?? ''), '/'));
                    $rawText = trim((string) ($a['excerpt'] ?? ''));
                    if ($rawText === '') {
                        $rawText = trim((string) ($a['content'] ?? ''));
                    }
                    $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($rawText)) ?? '');
                    $snippet = mb_substr($plain, 0, 240, 'UTF-8');
                    $lines[] = "- {$title} ({$url})" . ($snippet !== '' ? ": {$snippet}..." : '');
                }
                $chunks[] = implode("\n", $lines);
            }
        } catch (\Throwable $e) {
            error_log('ChatController loadDynamicSiteContext error: ' . $e->getMessage());
        }

        return implode("\n\n", $chunks);
    }

    /**
     * Build the system prompt and call whichever AI provider is configured
     * (AI_PROVIDER=groq|gemini in .env). Provider API keys/models stay in
     * .env since they are secrets/infra config, not site content.
     */
    private function askAi(string $kbContext, array $history, string $customerName, string $customerPhone): string
    {
        $provider = strtolower(trim((string) Dotenv::get('AI_PROVIDER', 'groq')));
        $provider = trim($provider, "\"'");
        if ($provider === '') {
            $provider = 'groq';
        }

        $lastUserMsg = '';
        foreach (array_reverse($history) as $hRow) {
            if (($hRow['sender'] ?? '') !== 'assistant' && trim((string) ($hRow['message'] ?? '')) !== '') {
                $lastUserMsg = (string) $hRow['message'];
                break;
            }
        }

        // Optional external KB loader hook: storage/chat_kb/kb_loader.php
        // may define loadExtraKnowledgeBase(string $query, string $kbDir): string
        $kbLoaderFile = $this->kbDir . '/kb_loader.php';
        if (is_file($kbLoaderFile)) {
            require_once $kbLoaderFile;
            if (function_exists('loadExtraKnowledgeBase')) {
                $extraKb = loadExtraKnowledgeBase($lastUserMsg, $this->kbDir);
                if ($extraKb !== '') {
                    $kbContext = $kbContext !== '' ? ($kbContext . "\n\n" . $extraKb) : $extraKb;
                }
            }
        }

        $dynamicDbContext = $this->loadDynamicSiteContext($lastUserMsg);
        if ($dynamicDbContext !== '') {
            $kbContext = $kbContext !== '' ? ($kbContext . "\n\n" . $dynamicDbContext) : $dynamicDbContext;
        }

        $assistantName = $this->assistantName();
        $siteName = $this->siteName();
        $waUrl = $this->waUrl();
        $waDisplay = $this->waDisplay();
        $contactLine = ($waUrl !== '')
            ? "3. Jika butuh konfirmasi detail lanjutan, arahkan dengan halus ke {$assistantName} ({$waDisplay} / {$waUrl}).\n"
            : '';

        // Base system prompt. Admins can append extra business-specific
        // instructions via the "chat_system_prompt_extra" setting without
        // touching code.
        $systemPrompt = "Kamu adalah {$assistantName}, asisten virtual resmi {$siteName} yang ramah, ringkas, dan membantu dalam bahasa Indonesia santai namun sopan.\n"
            . "Aturan utama:\n"
            . "1. Jawab pertanyaan pelanggan berdasarkan dokumen pengetahuan di bawah ini.\n"
            . "2. Jangan mengarang angka harga, promo, atau syarat/ketentuan yang tidak tertulis di dokumen.\n"
            . "2b. Jika merujuk ke [ARTIKEL TERKAIT] atau [HALAMAN TERKAIT], selalu sertakan tautan URL-nya dalam format Markdown [Judul](URL).\n"
            . $contactLine
            . "4. Jangan tanya nama pelanggan lagi jika nama sudah diketahui atau sudah muncul di riwayat chat.\n"
            . "5. Aturan format tabel: gunakan tabel Markdown standar (baris header, pemisah |---|, lalu isi) tanpa tag HTML seperti <br>. Jika satu sel punya beberapa poin, pisahkan dengan titik koma (;) atau pecah menjadi beberapa baris terpisah.\n"
            . "6. Pastikan jawaban ringkas, rapi, dan gunakan spasi biasa (hindari spasi ganda/karakter khusus).\n"
            . ($customerName !== '' ? "Nama pelanggan: {$customerName}.\n" : '')
            . ($customerPhone !== '' ? "Nomor WhatsApp pelanggan: {$customerPhone}.\n" : '');

        $extraPrompt = trim($this->setting('chat_system_prompt_extra', ''));
        if ($extraPrompt !== '') {
            $systemPrompt .= "\n" . $extraPrompt . "\n";
        }

        $maxKbChars = 12000;
        if (mb_strlen($kbContext, 'UTF-8') > $maxKbChars) {
            $kbContext = mb_substr($kbContext, 0, $maxKbChars, 'UTF-8') . "

[...konteks dipotong karena terlalu panjang...]";
        }
        $systemPrompt .= "\n=== DOKUMEN PENGETAHUAN ===\n" . $kbContext;

        $fallbackSuffix = ($waUrl !== '')
            ? " Silakan coba lagi atau hubungi {$assistantName} ({$waDisplay}) via WhatsApp."
            : " Silakan coba lagi sebentar lagi.";

        if ($provider === 'groq') {
            $groqKey = trim((string) Dotenv::get('GROQ_API_KEY', ''));
            $groqKey = trim($groqKey, "\"'");

            $rawModel = trim((string) Dotenv::get('GROQ_MODEL', 'openai/gpt-oss-120b'));
            $rawModel = trim($rawModel, "\"'");
            if (preg_match('/^([a-zA-Z0-9._-]+\/[a-zA-Z0-9._-]+)/', $rawModel, $m)) {
                $groqModel = $m[1];
            } else {
                $groqModel = $rawModel !== '' ? $rawModel : 'openai/gpt-oss-120b';
            }

            if ($groqKey === '') {
                error_log('ChatController: GROQ_API_KEY is empty.');
                return $this->friendlyFallback('Mohon maaf, layanan respons otomatis sedang dalam pemeliharaan singkat.' . $fallbackSuffix);
            }

            $messages = [
                ['role' => 'system', 'content' => $systemPrompt]
            ];
            $recentHistory = array_slice($history, -12);
            foreach ($recentHistory as $row) {
                $msgText = trim((string) ($row['message'] ?? ''));
                if ($msgText === '') {
                    continue;
                }
                $role = (($row['sender'] ?? '') === 'assistant') ? 'assistant' : 'user';
                $messages[] = [
                    'role' => $role,
                    'content' => $msgText
                ];
            }

            $payload = [
                'model' => $groqModel,
                'messages' => $messages,
                'temperature' => 0.4,
                'reasoning_effort' => 'low',
                'max_completion_tokens' => 2048,
            ];

            $payloadJson = json_encode($payload);
            if ($payloadJson === false) {
                error_log('ChatController: json_encode() gagal untuk Groq request: ' . json_last_error_msg());
                return $this->friendlyFallback('Mohon maaf, terjadi kendala teknis saat memproses permintaan.' . $fallbackSuffix);
            }

            $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $groqKey,
                ],
                CURLOPT_POSTFIELDS => $payloadJson,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 25,
            ]);

            $rawResponse = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($rawResponse === false || $curlErr !== '') {
                error_log('ChatController Groq cURL error: ' . $curlErr);
                return $this->friendlyFallback('Mohon maaf, koneksi asisten sedang kurang stabil.' . $fallbackSuffix);
            }

            $decoded = json_decode($rawResponse, true);
            if ($httpCode < 200 || $httpCode >= 300) {
                $errMsg = $decoded['error']['message'] ?? ('HTTP ' . $httpCode);
                error_log('ChatController Groq API error (' . $groqModel . '): ' . $errMsg);
                return $this->friendlyFallback('Mohon maaf, layanan asisten sedang padat atau dalam penyesuaian singkat.' . $fallbackSuffix);
            }

            $reply = $decoded['choices'][0]['message']['content'] ?? '';
            $reply = trim((string) $reply);

            return $reply !== '' ? $reply : $this->friendlyFallback('Mohon maaf, pertanyaan tersebut belum dapat diproses saat ini.' . $fallbackSuffix);
        }

        $apiKey = trim((string) Dotenv::get('GEMINI_API_KEY', ''));
        $model = trim((string) Dotenv::get('GEMINI_MODEL', 'gemini-2.5-flash-lite'));

        if ($apiKey === '') {
            error_log('ChatController: GEMINI_API_KEY is empty.');
            return $this->friendlyFallback('Mohon maaf, layanan respons otomatis sedang dalam pemeliharaan singkat.' . $fallbackSuffix);
        }

        $contents = [];
        $recentHistory = array_slice($history, -12);
        foreach ($recentHistory as $row) {
            $role = ($row['sender'] === 'assistant') ? 'model' : 'user';
            $contents[] = [
                'role' => $role,
                'parts' => [['text' => (string) $row['message']]]
            ];
        }

        $payload = [
            'system_instruction' => [
                'parts' => [['text' => $systemPrompt]]
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.4,
                'maxOutputTokens' => 700,
            ]
        ];

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);

        $payloadJson = json_encode($payload);
        if ($payloadJson === false) {
            error_log('ChatController: json_encode() gagal untuk Gemini request: ' . json_last_error_msg());
            return $this->friendlyFallback('Mohon maaf, terjadi kendala teknis saat memproses permintaan.' . $fallbackSuffix);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $payloadJson,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25,
        ]);

        $rawResponse = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($rawResponse === false || $curlErr !== '') {
            error_log('ChatController cURL error: ' . $curlErr);
            return $this->friendlyFallback('Mohon maaf, koneksi asisten sedang kurang stabil.' . $fallbackSuffix);
        }

        $decoded = json_decode($rawResponse, true);
        if ($httpCode < 200 || $httpCode >= 300) {
            $errMsg = $decoded['error']['message'] ?? ('HTTP ' . $httpCode);
            error_log('ChatController Gemini API error: ' . $errMsg);
            return $this->friendlyFallback('Mohon maaf, layanan asisten sedang padat atau dalam penyesuaian singkat.' . $fallbackSuffix);
        }

        $reply = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $reply = trim((string) $reply);

        return $reply !== '' ? $reply : $this->friendlyFallback('Mohon maaf, pertanyaan tersebut belum dapat diproses saat ini.' . $fallbackSuffix);
    }

    private function getOrCreateSession(): array
    {
        if (empty($_SESSION['chat_token'])) {
            $_SESSION['chat_token'] = bin2hex(random_bytes(16));
        }
        $token = (string) $_SESSION['chat_token'];

        $stmt = $this->pdo->prepare('SELECT * FROM chat_sessions WHERE session_token = :token LIMIT 1');
        $stmt->execute([':token' => $token]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            return $row;
        }

        try {
            $ins = $this->pdo->prepare('INSERT INTO chat_sessions (session_token, status) VALUES (:token, \'new\')');
            $ins->execute([':token' => $token]);
        } catch (\PDOException $e) {
            // Race condition: sesi dengan token yang sama sudah dibuat oleh request lain
            // di antara SELECT di atas dan INSERT ini. Abaikan duplicate-key error (SQLSTATE 23000).
            if ($e->getCode() !== '23000') {
                throw $e;
            }
        }

        $stmt->execute([':token' => $token]);
        return (array) $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function updateSessionLead(int $sessionId, ?string $name, ?string $phone): void
    {
        $fields = [];
        $params = [':id' => $sessionId];

        if ($name !== null) {
            $fields[] = 'customer_name = :name';
            $params[':name'] = $name;
        }
        if ($phone !== null) {
            $fields[] = 'customer_phone = :phone';
            $params[':phone'] = $phone;
        }
        if (empty($fields)) {
            return;
        }

        $sql = 'UPDATE chat_sessions SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }

    private function saveMessage(int $sessionId, string $sender, string $message): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO chat_messages (session_id, sender, message) VALUES (:session_id, :sender, :message)'
        );
        $stmt->execute([
            ':session_id' => $sessionId,
            ':sender' => $sender,
            ':message' => $message,
        ]);

        $upd = $this->pdo->prepare('UPDATE chat_sessions SET updated_at = NOW() WHERE id = :id');
        $upd->execute([':id' => $sessionId]);
    }

    private function loadSessionMessages(int $sessionId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, sender, message, created_at FROM chat_messages WHERE session_id = :session_id ORDER BY id ASC'
        );
        $stmt->execute([':session_id' => $sessionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function allowChatRateLimit(string $ip, int $maxRequests, int $windowSeconds): bool
    {
        $dir = dirname(__DIR__, 2) . '/storage/rate_limits';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $file = $dir . '/chat_' . hash('sha256', $ip) . '.json';
        $fh = @fopen($file, 'c+');
        if ($fh === false) {
            return true;
        }

        $now = time();
        $allowed = true;

        if (flock($fh, LOCK_EX)) {
            rewind($fh);
            $raw = stream_get_contents($fh);
            $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;

            if (!is_array($data) || !isset($data['reset'], $data['count']) || $now >= (int) $data['reset']) {
                $data = ['count' => 1, 'reset' => $now + $windowSeconds];
            } else {
                $data['count'] = (int) $data['count'] + 1;
                if ($data['count'] > $maxRequests) {
                    $allowed = false;
                }
            }

            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, json_encode($data));
            fflush($fh);
            flock($fh, LOCK_UN);
        }

        fclose($fh);
        return $allowed;
    }
}