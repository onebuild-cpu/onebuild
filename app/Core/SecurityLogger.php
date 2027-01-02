<?php
/**
 * Security Logger
 * Logs security events for audit and monitoring
 */
namespace App\Core;

class SecurityLogger {
    private string $logDir;
    private string $logFile;
    private int $maxFileSize = 10485760; // 10MB

    /**
     * Prepare the security log directory and file.
     */
    public function __construct() {
        $baseDir = __DIR__ . '/../../storage/logs/security';
        $this->logDir = $baseDir;
        $this->logFile = $this->logDir . '/security.log';
        
        if (!is_dir($this->logDir)) {
            mkdir($this->logDir, 0750, true);
        }
        
        // Protect log directory
        $htaccessPath = $this->logDir . '/.htaccess';
        if (!file_exists($htaccessPath)) {
            file_put_contents($htaccessPath, "Deny from all\n");
        }
    }

    /**
     * Append one structured security event to the log file.
     */
    public function log(string $level, string $event, array $details = []): void {
        $userAgent = 'unknown';
        if (isset($_SERVER['HTTP_USER_AGENT'])) {
            $userAgent = $_SERVER['HTTP_USER_AGENT'];
        }
        $userId = null;
        if (isset($_SESSION['user_id'])) {
            $userId = $_SESSION['user_id'];
        }
        $requestUri = '';
        if (isset($_SERVER['REQUEST_URI'])) {
            $requestUri = $_SERVER['REQUEST_URI'];
        }
        $method = '';
        if (isset($_SERVER['REQUEST_METHOD'])) {
            $method = $_SERVER['REQUEST_METHOD'];
        }
        $entry = [
            'timestamp' => date('c'),
            'level' => strtoupper($level),
            'event' => $event,
            'ip' => $this->getClientIp(),
            'user_agent' => $userAgent,
            'user_id' => $userId,
            'session_id' => session_id(),
            'details' => $details,
            'request_uri' => $requestUri,
            'method' => $method,
        ];

        $json = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        
        // Rotate log if too large
        if (file_exists($this->logFile) && filesize($this->logFile) > $this->maxFileSize) {
            $rotated = $this->logDir . '/security_' . date('Y-m-d_H-i-s') . '.log';
            rename($this->logFile, $rotated);
            @chmod($rotated, 0640);
        }
        
        file_put_contents($this->logFile, $json, FILE_APPEND | LOCK_EX);
        @chmod($this->logFile, 0640);
    }

    /**
     * Log a suspicious event with its explanatory message.
     */
    public function logSuspicious(string $event, string $message, array $details = []): void {
        $details['message'] = $message;
        $this->log('warning', $event, $details);
    }

    /**
     * Log an informational security event.
     */
    public function logInfo(string $event, array $details = []): void {
        $this->log('info', $event, $details);
    }

    /**
     * Log an error event with its explanatory message.
     */
    public function logError(string $event, string $message, array $details = []): void {
        $details['message'] = $message;
        $this->log('error', $event, $details);
    }

    /**
     * Log an authentication attempt and whether it succeeded.
     */
    public function logAuth(string $event, bool $success, array $details = []): void {
        $details['success'] = $success;
        $logLevel = 'warning';
        if ($success) {
            $logLevel = 'info';
        }
        $this->log($logLevel, 'auth_' . $event, $details);
    }

    private function getClientIp(): string {
        $ip = 'unknown';
        if (isset($_SERVER['REMOTE_ADDR'])) {
            $ip = (string) $_SERVER['REMOTE_ADDR'];
        }

        // Forwarded headers can be forged by the client, so they are logged as a hint only.
        $headers = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP'];
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $hint = preg_replace('/[^0-9a-fA-F:., ]/', '', (string) $_SERVER[$header]);
                if ($hint !== null && $hint !== '') {
                    return $ip . ' [forwarded: ' . substr($hint, 0, 100) . ']';
                }
            }
        }

        return $ip;
    }
}