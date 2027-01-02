<?php
namespace App\Models;

use App\Core\Model;
use PDO;
use Exception;

class UserModel extends Model {
    protected string $table = 'users';

    private function passwordAlgorithm(): string {
        if (defined('PASSWORD_ARGON2ID')) {
            return PASSWORD_ARGON2ID;
        }
        return PASSWORD_DEFAULT;
    }

    /**
     * Return a real password hash that matches no password.
     * Used so a login for an unknown account takes as long as one for a known account.
     */
    private function dummyPasswordHash(): string
    {
        if (defined('PASSWORD_ARGON2ID')) {
            return '$argon2id$v=19$m=65536,t=4,p=1$aHYwTU84WkQ3dnVMUUVKMQ$RvrcfERedDJyievMOtsZJGg6E0V7elwZ9t7HuHVllyY';
        }
        return '$2y$10$MgbiyvYtI0YI67WdQZRbcO8XzsBFnqzDtf2TRZ/YzubhKOPShmTWe';
    }
    
    /**
     * Normalize phone number to E.164 format (+628123456789)
     */
    private function normalizePhone(string $phone): string {
        $phone = preg_replace('/[^\d+]/', '', trim($phone));
        if ($phone === null || $phone === '') {
            throw new Exception('Nomor telepon wajib diisi.');
        }
        
        // Handle various formats to E.164 (+62...)
        if (str_starts_with($phone, '00')) $phone = '+' . substr($phone, 2);
        elseif (str_starts_with($phone, '0')) $phone = '+62' . substr($phone, 1);
        elseif (str_starts_with($phone, '62')) $phone = '+' . $phone;
        
        if (!str_starts_with($phone, '+')) {
            throw new Exception('Format nomor telepon tidak valid (Gunakan +62... atau 08...).');
        }
        
        $digitsOnly = substr($phone, 1);
        if (strlen($digitsOnly) < 8 || strlen($digitsOnly) > 15) {
            throw new Exception('Panjang nomor telepon tidak valid.');
        }
        return $phone;
    }

        /**
         * Register a staff or user account with a hashed password.
         */
        public function register(string $phone, string $plainPassword, string $role = 'user'): int {
        // Validate password
        if (strlen($plainPassword) < 8) {
            throw new Exception('Password must be at least 8 characters');
        }

        // Validate and normalize phone
        try {
            $phone = $this->normalizePhone($phone);
        } catch (Exception $e) {
            throw new Exception('Invalid phone number: ' . $e->getMessage());
        }

        // Check duplicate
        if ($this->findByPhone($phone)) {
            throw new Exception('Phone number already registered');
        }

        // Whitelist role
        $allowedRoles = ['root', 'admin', 'user'];
        if (!in_array($role, $allowedRoles, true)) {
            $role = 'user';
        }

        // Hash & store
        $hash = password_hash($plainPassword, $this->passwordAlgorithm());
        return $this->insert([
            'phone' => $phone,
            'password' => $hash,
            'role' => $role,
        ]);
    }

    /**
     * Secure login with Timing Attack Prevention
     */
    public function login(string $phone, string $plainPassword): ?array 
    {
        // Normalize phone for lookup
        try {
            $phone = $this->normalizePhone($phone);
        } catch (Exception $e) {
            // Fail securely: use a dummy hash to prevent timing attacks
            password_verify($plainPassword, $this->dummyPasswordHash());
            return null;
        }

        $user = $this->queryOne("SELECT * FROM {$this->table} WHERE phone = ?", [$phone]);
        
        // SECURITY: Prevent Timing Attacks (User Enumeration)
        // If the user doesn't exist, we still run password_verify against a dummy hash.
        $hashToVerify = $this->dummyPasswordHash();
        if ($user) {
            $hashToVerify = $user['password'];
        }
        
        // CRITICAL FIX: Execute password_verify FIRST. 
        // If we put it inside `if ($user && ...)`, PHP's short-circuit evaluation 
        // will SKIP it when $user is null, defeating the timing attack prevention!
        $isPasswordCorrect = password_verify($plainPassword, $hashToVerify);
        
        if ($user && $isPasswordCorrect) {
            $passwordHash = $user['password'];
            unset($user['password']);
            
            // Rehash if the algorithm or cost has changed
            if (password_needs_rehash($passwordHash, $this->passwordAlgorithm())) {
                $newHash = password_hash($plainPassword, $this->passwordAlgorithm());
                $this->update($user['id'], ['password' => $newHash]);
            }
            
            // Update the last login timestamp
            $this->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
            
            return $user;
        }
        
        return null;
    }

    /**
     * Find one staff account by phone number.
     */
    public function findByPhone(string $phone): ?array {
        return $this->queryOne("SELECT * FROM {$this->table} WHERE phone = ?", [$phone]);
    }

    /**
     * Find one staff account by id.
     */
    public function findById(int $id): ?array {
        return $this->queryOne("SELECT * FROM {$this->table} WHERE id = ?", [$id]);
    }

    /**
     * Update or clear the username of a staff account.
     */
    public function updateUsername(int $id, string $username): bool {
        $username = trim($username);

        if ($username === '') {
            return $this->update($id, ['username' => null]);
        }

        $valid = preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username);
        if (!$valid) {
            throw new Exception('Username must be 3-50 characters, using only letters, numbers, and underscores');
        }

        $existing = $this->queryOne("SELECT id FROM {$this->table} WHERE username = ? AND id != ?", [$username, $id]);
        if ($existing) {
            throw new Exception('Username already taken');
        }

        return $this->update($id, ['username' => $username]);
    }

    /**
     * Change a user's password after verifying the current one.
     * Enforces the same strength policy as registration so the two paths
     * cannot diverge.
     */
    public function changePassword(int $id, string $currentPassword, string $newPassword): bool {
        // Load the current row and verify the old password.
        $user = $this->findById($id);
        if (!$user || !password_verify($currentPassword, $user['password'])) {
            throw new Exception('Current password is incorrect');
        }

        // Enforce the shared password strength policy.
        $pwCheck = \App\Core\Validator::passwordStrength($newPassword);
        if (!$pwCheck['valid']) {
            throw new Exception(implode('; ', $pwCheck['errors']));
        }

        // Hash with Argon2id and persist the new hash.
        $hash = password_hash($newPassword, $this->passwordAlgorithm());
        return $this->update($id, ['password' => $hash]);
    }

    /**
     * Reset a user's password without requiring the current password.
     */
    public function resetPassword(int $id, string $newPassword): bool
    {
        $check = \App\Core\Validator::passwordStrength($newPassword);
        if (!$check['valid']) {
            throw new Exception(implode('; ', $check['errors']));
        }

        $hash = password_hash($newPassword, $this->passwordAlgorithm());
        return $this->update($id, ['password' => $hash]);
    }

    /**
     * Update the avatar path of a staff account.
     */
    public function updateAvatar(int $id, string $avatarPath): bool {
        return $this->update($id, ['avatar' => $avatarPath]);
    }

    // =====================================================================
    // New methods for Phase 3 (Multi-Auth)
    // =====================================================================

    /**
     * Update a user's role.
     * Only intended to be called by Root admins.
     */
    public function updateRole(int $id, string $role): bool {
        $allowedRoles = ['root', 'admin', 'user'];

        // Reject any role not in the whitelist.
        if (!in_array($role, $allowedRoles, true)) {
            throw new Exception('Invalid role');
        }

        return $this->update($id, ['role' => $role]);
    }

    /**
     * Mark a user as verified (useful for Phase 5 WhatsApp verification).
     */
    public function markVerified(int $id): bool {
        return $this->update($id, ['is_verified' => 1]);
    }

    /**
     * Count how many users have a specific role.
     * Useful for dashboard statistics.
     */
    public function countByRole(string $role): int {
        $sql = "SELECT COUNT(*) AS c FROM {$this->table} WHERE role = ?";
        $row = $this->queryOne($sql, [$role]);
        return (int) $row['c'];
    }

    /**
     * Return all users for the management list.
     */
    public function findAllUsers(string $orderBy = 'id ASC'): array {
        return $this->findAll($orderBy);
    }
}
