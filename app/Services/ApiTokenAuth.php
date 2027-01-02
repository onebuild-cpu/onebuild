<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;

final class ApiTokenAuth
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function authenticate(string $bearerToken, string $entitySlug, string $requiredScope): array
    {
        $raw = trim($bearerToken);
        if ($raw === '' || strlen($raw) < 16) {
            throw new RuntimeException('Missing or invalid bearer token.');
        }

        $tokenHash = hash('sha256', $raw);
        $stmt = $this->pdo->prepare(
            'SELECT id, name, token_hash, scopes_json, allowed_entities_json, rate_limit_per_min, revoked_at,
                    (expires_at IS NOT NULL AND expires_at <= NOW()) AS is_expired
             FROM api_tokens
             WHERE token_hash = :hash
             LIMIT 1'
        );
        $stmt->execute([':hash' => $tokenHash]);
        $token = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($token) || !isset($token['token_hash']) || !hash_equals($tokenHash, (string) $token['token_hash'])) {
            throw new RuntimeException('Token not recognized.');
        }
        if (!empty($token['revoked_at'])) {
            throw new RuntimeException('Token has been revoked.');
        }
        if (!empty($token['is_expired'])) {
            throw new RuntimeException('Token has expired.');
        }

        $scopes = json_decode((string) ($token['scopes_json'] ?? '[]'), true);
        $allowedEntities = json_decode((string) ($token['allowed_entities_json'] ?? '[]'), true);
        if (!is_array($scopes) || !is_array($allowedEntities)) {
            throw new RuntimeException('Malformed token policy.');
        }

        if (!in_array('*', $scopes, true) && !in_array($requiredScope, $scopes, true)) {
            throw new RuntimeException('Insufficient token scope.');
        }

        $cleanSlug = strtolower(trim($entitySlug));
        if (!in_array('*', $allowedEntities, true) && !in_array($cleanSlug, $allowedEntities, true)) {
            throw new RuntimeException('Entity not permitted for this token.');
        }

        $limit = max(1, (int) ($token['rate_limit_per_min'] ?? 60));
        $this->enforceRateLimit((int) $token['id'], $limit);

        $touch = $this->pdo->prepare('UPDATE api_tokens SET last_used_at = NOW() WHERE id = :id');
        $touch->execute([':id' => (int) $token['id']]);

        return $token;
    }

    private function enforceRateLimit(int $tokenId, int $limitPerMin): void
    {
        $bucket = hash('sha256', 'api_token:' . $tokenId);

        // Satu baris per token. Hitungan naik secara atomik dan mulai lagi dari 1 di menit baru.
        $this->pdo->prepare(
            'INSERT INTO rate_limits (bucket, action, attempt_count, window_start, created_at, updated_at)
             VALUES (:bucket, :action, 1, :win, NOW(), NOW())
             ON DUPLICATE KEY UPDATE
               attempt_count = IF(window_start = VALUES(window_start), attempt_count + 1, 1),
               window_start = VALUES(window_start),
               updated_at = NOW()'
        )->execute([
            ':bucket' => $bucket,
            ':action' => 'api_token',
            ':win'    => intdiv(time(), 60) * 60,
        ]);

        $select = $this->pdo->prepare('SELECT attempt_count FROM rate_limits WHERE bucket = :bucket AND action = :action');
        $select->execute([':bucket' => $bucket, ':action' => 'api_token']);
        if ((int) $select->fetchColumn() > $limitPerMin) {
            throw new RuntimeException('Rate limit exceeded for token.');
        }
    }
}
