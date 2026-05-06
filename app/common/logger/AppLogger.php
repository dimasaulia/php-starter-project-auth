<?php

namespace App\Common\Logger;

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Monolog\Formatter\JsonFormatter;

class AppLogger
{
    private static ?Logger $logger = null;
    private static ?string $requestId = null;

    private static function getInstance(): Logger
    {
        if (self::$logger === null) {
            self::$logger = new Logger('app');

            // Set up log directory
            $logDir = __DIR__ . '/../../../.logs';
            if (!is_dir($logDir)) {
                mkdir($logDir, 0777, true);
            }

            $handler = new StreamHandler($logDir . '/app.log', Logger::DEBUG);
            $handler->setFormatter(new JsonFormatter());
            self::$logger->pushHandler($handler);

            // Add Processor to automatically append request_id to every log record
            self::$logger->pushProcessor(function ($record) {
                if (self::$requestId) {
                    $record->extra['request_id'] = self::$requestId;
                }
                return $record;
            });
        }
        return self::$logger;
    }

    public static function setRequestId(string $requestId): void
    {
        self::$requestId = $requestId;
    }

    public static function getRequestId(): ?string
    {
        return self::$requestId;
    }

    public static function trace(string $layer, array $context = []): void
    {
        self::getInstance()->info("Trace: {$layer}", [
            'layer' => $layer,
            'context' => LogSanitizer::sanitize($context)
        ]);
    }

    public static function info(string $message, array $context = []): void
    {
        self::getInstance()->info($message, LogSanitizer::sanitize($context));
    }

    public static function error(string $message, array $context = []): void
    {
        self::getInstance()->error($message, LogSanitizer::sanitize($context));
    }
}
