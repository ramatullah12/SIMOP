<?php

/**
 * Vercel Serverless PHP Entry Point untuk Laravel 12 (SIMOP).
 * Memastikan direktori sementara di /tmp tersedia karena filesystem Vercel bersifat read-only.
 */
foreach ([
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/logs',
    '/tmp/bootstrap/cache',
] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

require __DIR__ . '/../public/index.php';
