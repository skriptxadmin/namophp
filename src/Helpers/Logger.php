<?php

namespace App\Helpers;

use Monolog\Formatter\LineFormatter;
use Monolog\Handler\FirePHPHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger as Monologger;
use Stringable;

class Logger
{
    private string $channel;

    private string $logBase;

    public function __construct(string $channel = '')
    {
        $this->channel = $channel ?: 'app';
        $this->logBase = ROOT_DIR . '/logger';
    }

    /**
     * Create and configure a Monolog instance.
     */
    private function getLogger(Level $level, string $type): Monologger
    {
        $logger = new Monologger($this->channel);

        $directory = $this->logBase
            . DIRECTORY_SEPARATOR . $type
            . DIRECTORY_SEPARATOR . date('Y-m-d');

        // Ensure log directory exists.
        if (
            !is_dir($directory) &&
            !mkdir($directory, 0755, true) &&
            !is_dir($directory)
        ) {
            throw new \RuntimeException(
                "Unable to create log directory: {$directory}"
            );
        }

        $file = $directory
            . DIRECTORY_SEPARATOR
            . date('H')
            . '.log';

        $handler = new StreamHandler($file, $level);

        $formatter = new LineFormatter(
            "[%datetime%] %channel%.%level_name%: %message% %context%\n",
            'd-m-Y H:i:s',
            true,
            true
        );

        $handler->setFormatter($formatter);

        $logger->pushHandler($handler);
        $logger->pushHandler(new FirePHPHandler());

        return $logger;
    }

    /**
     * Write an access log.
     */
    public function access(mixed $message, array $context = []): void
    {
        $this->write(Level::Info, 'access', $message, $context);
    }

    /**
     * Write an error log.
     */
    public function error(mixed $message, array $context = []): void
    {
        $this->write(Level::Error, 'error', $message, $context);
    }

    /**
     * Write a database log.
     */
    public function database(mixed $message, array $context = []): void
    {
        $this->write(Level::Error, 'database', $message, $context);
    }

    /**
     * Write a mobile debug log.
     */
    public function info(mixed $message, array $context = []): void
    {
        // Preserved original Error level.
        $this->write(Level::Error, 'Mobile Debug', $message, $context);
    }

    /**
     * Central logging method.
     */
    private function write(
        Level $level,
        string $type,
        mixed $message,
        array $context = []
    ): void {
        $logger = $this->getLogger($level, $type);

        $logger->log(
            $level,
            $this->stringify($message),
            $context
        );
    }

    /**
     * Convert messages into strings.
     */
    private function stringify(mixed $message): string
    {
        if ($message instanceof Stringable) {
            return (string) $message;
        }

        if (is_array($message) || is_object($message)) {
            return json_encode(
                $message,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            ) ?: '[Unable to encode log message]';
        }

        if (is_bool($message)) {
            return $message ? 'true' : 'false';
        }

        if ($message === null) {
            return 'null';
        }

        return (string) $message;
    }
}
