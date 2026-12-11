<?php
namespace App\Models;

use App\Core\Model;
use PDO;
use Exception;

class MemberModel extends Model
{
    protected string $table = 'members';

    private function passwordAlgorithm(): string
    {
        if (defined('PASSWORD_ARGON2ID')) {
            return PASSWORD_ARGON2ID;
        }
        return PASSWORD_DEFAULT;
    }

    private function dummyPasswordHash(): string
    {
        if (defined('PASSWORD_ARGON2ID')) {
            return '$argon2id$v=19$m=65536,t=4,p=1$aHYwTU84WkQ3dnVMUUVKMQ$RvrcfERedDJyievMOtsZJGg6E0V7elwZ9t7HuHVllyY';
        }
        return '$2y$10$MgbiyvYtI0YI67WdQZRbcO8XzsBFnqzDtf2TRZ/YzubhKOPShmTWe';
    }

    /**
     * Normalize Indonesian/international phone number to +62812... E.164 format.
     */
    public function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[^\d+]/', '', trim($phone));
        if ($phone === null || $phone === '') {
            throw new Exception('Nomor WhatsApp wajib diisi.');
        }

        if (str_starts_with($phone, '00')) {
            $phone = '+' . substr($phone, 2);
        } elseif (str_starts_with($phone, '0')) {
            $phone = '+62' . substr($phone, 1);
        } elseif (str_starts_with($phone, '62')) {
            $phone = '+' . $phone;
        }

        if (!str_starts_with($phone, '+')) {
            throw new Exception('Nomor WhatsApp harus diawali 08... atau +62...');
        }

        $digitsOnly = substr($phone, 1);
        if (strlen($digitsOnly) < 8 || strlen($digitsOnly) > 15) {
            throw new Exception('Panjang nomor WhatsApp tidak valid.');
        }

        return $phone;
    }

    /**
     * Register a new member using username + WhatsApp (+62) and return the new ID.
     */
    public function register(string $username, string $plainPassword, string $whatsapp = '', int $marketingConsent = 0): int
    {
        $username = strtolower(trim($username));
        if (preg_match('/^[a-z0-9_]{3,50}$/', $username) !== 1) {
            throw new Exception('Username harus 3-50 karakter dan hanya boleh huruf kecil, angka, atau garis bawah (_).');
        }

        if ($this->findByUsername($username)) {
            throw new Exception('Username sudah digunakan. Silakan pilih username lain.');
        }

        $normalizedWhatsapp = $this->normalizePhone($whatsapp);
        if ($this->findByWhatsapp($normalizedWhatsapp)) {
            throw new Exception('Nomor WhatsApp sudah terdaftar.');
        }

        $hash = password_hash($plainPassword, $this->passwordAlgorithm());
        $verificationToken = bin2hex(random_bytes(16));

        return $this->insert([
            'username' => $username,
            'email' => null,
            'password' => $hash,
            'status' => 'pending',
            'verification_token' => $verificationToken,
            'whatsapp' => $normalizedWhatsapp,
            'marketing_consent' => $marketingConsent,
        ]);
    }

    /**
     * Authenticate a member by username or WhatsApp number with timing-attack protection.
     */
    public function login(string $identifier, string $plainPassword): ?array
    {
        $identifier = trim($identifier);
        $user = null;

        if (preg_match('/^[\+\d\s\-]+$/', $identifier) === 1) {
            try {
                $normalizedPhone = $this->normalizePhone($identifier);
                $user = $this->findByWhatsapp($normalizedPhone);
            } catch (Exception $e) {
                $user = null;
            }
        } else {
            $user = $this->findByUsername(strtolower($identifier));
        }

        $hashToVerify = $this->dummyPasswordHash();
        if ($user) {
            $hashToVerify = $user['password'];
        }

        $isPasswordCorrect = password_verify($plainPassword, $hashToVerify);

        if ($user && $isPasswordCorrect) {
            if ($user['status'] === 'banned') {
                throw new Exception('Akun Anda telah diblokir.');
            }
            if ($user['status'] === 'pending') {
                throw new Exception('Akun Anda menunggu aktivasi oleh administrator.');
            }

            unset($user['password']);
            return $user;
        }

        return null;
    }

    public function findByUsername(string $username): ?array
    {
        return $this->queryOne("SELECT * FROM {$this->table} WHERE username = ?", [strtolower(trim($username))]);
    }

    public function findByWhatsapp(string $whatsapp): ?array
    {
        return $this->queryOne("SELECT * FROM {$this->table} WHERE whatsapp = ?", [$whatsapp]);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->queryOne("SELECT * FROM {$this->table} WHERE email = ?", [$email]);
    }

    public function findByToken(string $token): ?array
    {
        return $this->queryOne("SELECT * FROM {$this->table} WHERE verification_token = ?", [$token]);
    }

    public function findAllMembersForList(): array
    {
        $sql = "SELECT id, email, username, whatsapp, status, created_at FROM {$this->table} ORDER BY id ASC";
        return $this->query($sql);
    }

    public function findRemarketingAudience(int $categoryId, int $days): array
    {
        $days = (int) $days;
        $sql = "SELECT m.id, m.email, m.whatsapp FROM {$this->table} m
                WHERE m.status = 'active' AND m.marketing_consent = 1";
        $params = [];

        if ($days > 0) {
            $sql .= " AND m.created_at >= DATE_SUB(NOW(), INTERVAL {$days} DAY)";
        }

        $sql .= " ORDER BY m.id ASC";

        return $this->query($sql, $params);
    }

    public function activateUser(int $id): bool
    {
        return $this->update($id, [
            'status' => 'active',
            'verification_token' => null,
        ]);
    }

    public function updateStatus(int $id, string $status): bool
    {
        $allowedStatuses = ['active', 'banned'];
        if (!in_array($status, $allowedStatuses, true)) {
            throw new Exception('Invalid status');
        }

        return $this->update($id, ['status' => $status]);
    }

    public function updatePassword(int $id, string $newPassword): bool
    {
        $hash = password_hash($newPassword, $this->passwordAlgorithm());
        return $this->update($id, ['password' => $hash]);
    }

    public function updateAvatar(int $id, string $avatarPath): bool
    {
        return $this->update($id, ['avatar' => $avatarPath]);
    }

    public function updateUsername(int $id, string $username): bool
    {
        $username = strtolower(trim($username));

        if ($username === '') {
            throw new Exception('Username tidak boleh kosong.');
        }

        if (preg_match('/^[a-z0-9_]{3,50}$/', $username) !== 1) {
            throw new Exception('Username harus 3-50 karakter dan hanya boleh huruf kecil, angka, atau garis bawah (_).');
        }

        $existing = $this->queryOne(
            "SELECT id FROM {$this->table} WHERE username = ? AND id != ?",
            [$username, $id]
        );
        if ($existing) {
            throw new Exception('Username sudah digunakan.');
        }

        return $this->update($id, ['username' => $username]);
    }

    public function updateMarketingConsent(int $id, bool $consent): bool
    {
        $value = $consent ? 1 : 0;
        return $this->update($id, ['marketing_consent' => $value]);
    }

    public function countByStatus(string $status): int
    {
        $sql = "SELECT COUNT(*) AS c FROM {$this->table} WHERE status = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$status]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return (int) $row['c'];
    }
}