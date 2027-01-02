<?php
namespace App\Models;

use App\Core\Model;

class TelegramSessionModel extends Model
{
    protected string $table = 'telegram_sessions';
    protected bool $timestamps = true;

    public function getByChatId(int|string $chatId): ?array
    {
        return $this->queryOne(
            "SELECT * FROM {$this->table} WHERE chat_id = ? LIMIT 1",
            [$chatId]
        );
    }

    public function saveState(int|string $chatId, string $step, array $payload = []): void
    {
        $existing = $this->getByChatId($chatId);
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE);

        if ($existing) {
            $stmt = $this->pdo->prepare(
                "UPDATE {$this->table} SET step = ?, payload_json = ?, updated_at = NOW() WHERE chat_id = ?"
            );
            $stmt->execute([$step, $json, $chatId]);
        } else {
            $stmt = $this->pdo->prepare(
                "INSERT INTO {$this->table} (chat_id, step, payload_json) VALUES (?, ?, ?)"
            );
            $stmt->execute([$chatId, $step, $json]);
        }
    }

    public function reset(int|string $chatId): void
    {
        $this->saveState($chatId, 'idle', []);
    }
}
