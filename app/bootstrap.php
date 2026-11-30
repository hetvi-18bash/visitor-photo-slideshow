<?php

declare(strict_types=1);

const MAX_PHOTOS = 3;
const MAX_FILE_BYTES = 5 * 1024 * 1024;
const MAX_IMAGE_PIXELS = 16_000_000;
const MAX_IMAGE_SIDE = 1600;
const SLIDE_SECONDS = 5;

function db(): PDO
{
    $path = getenv('VISITOR_SLIDESHOW_CONFIG') ?: dirname(__DIR__) . '/.env';
    $config = is_readable($path) ? parse_ini_file($path, false, INI_SCANNER_RAW) : false;
    if ($config === false || empty($config['DB_NAME']) || empty($config['DB_USER'])) {
        throw new RuntimeException('Complete the database settings in .env.');
    }

    $host = $config['DB_HOST'] ?? '127.0.0.1';
    $port = $config['DB_PORT'] ?? '3306';
    return new PDO(
        "mysql:host=$host;port=$port;dbname={$config['DB_NAME']};charset=utf8mb4",
        $config['DB_USER'],
        $config['DB_PASSWORD'] ?? '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
}

function escape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sendPageHeaders(): void
{
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src data:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
}

function logFailure(Throwable $error): void
{
    error_log('Visitor slideshow: ' . $error->getMessage());
}
