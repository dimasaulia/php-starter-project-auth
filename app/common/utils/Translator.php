<?php

namespace App\Common\Utils;

class Translator
{
    private static ?array $messages = null;

    private static function loadMessages(): void
    {
        if (self::$messages === null) {
            self::$messages = require __DIR__ . '/../Constant/Lang/index.php';
        }
    }

    public static function translate(string $key, string $lang = 'id'): string
    {
        self::loadMessages();

        $lang = strtolower(substr($lang, 0, 2));
        if (!isset(self::$messages[$lang])) {
            $lang = 'en'; // fallback to en if language not supported, or id
        }

        return self::$messages[$lang][$key] ?? $key;
    }
}
