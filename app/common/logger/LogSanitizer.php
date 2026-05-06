<?php

namespace App\Common\Logger;

class LogSanitizer
{
    private static array $sensitiveKeys = [
        'password',
        'token',
        'cvv',
        'authorization',
        'pin',
        'secret'
    ];

    /**
     * Recursively sanitize sensitive keys in an array.
     */
    public static function sanitize(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            $isSensitive = false;
            foreach (self::$sensitiveKeys as $sensitiveKey) {
                if (stripos((string)$key, $sensitiveKey) !== false) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $sanitized[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $sanitized[$key] = self::sanitize($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }
}
