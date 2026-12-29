<?php

declare(strict_types=1);

/**
 * Endpoint Deploy Webhook untuk GitHub Actions CI/CD (Virtualmin).
 * Hanya menerima POST dengan header X-Deploy-Token yang cocok dengan DEPLOY_WEBHOOK_TOKEN di .env.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respondJson(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

function readEnvValue(string $envPath, string $key): ?string
{
    if (! is_file($envPath) || ! is_readable($envPath)) {
        return null;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return null;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || ! str_contains($trimmed, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $trimmed, 2);
        if (trim($k) === $key) {
            return trim(trim($v), "\"'");
        }
    }

    return null;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respondJson(405, [
        'status' => 'error',
        'message' => 'Method not allowed. Gunakan POST.',
    ]);
}

$appDir = dirname(__DIR__);
$envPath = $appDir . DIRECTORY_SEPARATOR . '.env';
$expectedToken = readEnvValue($envPath, 'DEPLOY_WEBHOOK_TOKEN');

if ($expectedToken === null || strlen($expectedToken) < 24) {
    respondJson(503, [
        'status' => 'error',
        'message' => 'DEPLOY_WEBHOOK_TOKEN belum diatur (minimal 24 karakter) pada file .env server.',
    ]);
}

$providedToken = $_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? '';
if ($providedToken === '' && isset($_SERVER['HTTP_AUTHORIZATION']) && str_starts_with($_SERVER['HTTP_AUTHORIZATION'], 'Bearer ')) {
    $providedToken = substr($_SERVER['HTTP_AUTHORIZATION'], 7);
}

if ($providedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
    respondJson(403, [
        'status' => 'error',
        'message' => 'Token deploy tidak valid.',
    ]);
}

if (! function_exists('exec')) {
    respondJson(500, [
        'status' => 'error',
        'message' => 'Fungsi PHP exec() dinonaktifkan pada konfigurasi server ini.',
    ]);
}

set_time_limit(300);

$lockDir = $appDir . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'framework';
if (! is_dir($lockDir)) {
    @mkdir($lockDir, 0775, true);
}

$lockHandle = @fopen($lockDir . DIRECTORY_SEPARATOR . 'deploy.lock', 'c');
if ($lockHandle === false || ! flock($lockHandle, LOCK_EX | LOCK_NB)) {
    respondJson(409, [
        'status' => 'error',
        'message' => 'Proses deploy lain sedang berjalan. Coba lagi beberapa saat.',
    ]);
}

$composerHome = $lockDir . DIRECTORY_SEPARATOR . 'composer';
if (! is_dir($composerHome)) {
    @mkdir($composerHome, 0775, true);
}

$phpBin = is_executable('/usr/bin/php') ? '/usr/bin/php' : 'php';
$composerBin = is_executable('/usr/local/bin/composer') ? '/usr/local/bin/composer' : 'composer';
$gitBin = is_executable('/bin/git') ? '/bin/git' : 'git';

$branch = readEnvValue($envPath, 'DEPLOY_BRANCH') ?: 'master';
if (! preg_match('/^[A-Za-z0-9._\/-]+$/', $branch)) {
    flock($lockHandle, LOCK_UN);
    fclose($lockHandle);
    respondJson(400, [
        'status' => 'error',
        'message' => 'Nama branch DEPLOY_BRANCH tidak valid.',
    ]);
}

$commands = [
    ['name' => 'git_fetch', 'cmd' => sprintf('%s fetch origin %s', $gitBin, escapeshellarg($branch))],
    ['name' => 'git_reset', 'cmd' => sprintf('%s reset --hard origin/%s', $gitBin, escapeshellarg($branch))],
    ['name' => 'composer_install', 'cmd' => sprintf('COMPOSER_HOME=%s %s install --no-dev --prefer-dist --no-interaction --optimize-autoloader', escapeshellarg($composerHome), $composerBin)],
    ['name' => 'migrate', 'cmd' => sprintf('%s artisan migrate --force', $phpBin)],
    ['name' => 'storage_link', 'cmd' => sprintf('%s artisan storage:link', $phpBin), 'allow_failure' => true],
    ['name' => 'optimize_clear', 'cmd' => sprintf('%s artisan optimize:clear', $phpBin)],
    ['name' => 'config_cache', 'cmd' => sprintf('%s artisan config:cache', $phpBin)],
    ['name' => 'route_cache', 'cmd' => sprintf('%s artisan route:cache', $phpBin)],
    ['name' => 'view_cache', 'cmd' => sprintf('%s artisan view:cache', $phpBin)],
];

$results = [];
$failed = false;

foreach ($commands as $step) {
    $output = [];
    $exitCode = 0;
    $fullCmd = sprintf('cd %s && %s 2>&1', escapeshellarg($appDir), $step['cmd']);
    exec($fullCmd, $output, $exitCode);

    $results[] = [
        'step' => $step['name'],
        'exit_code' => $exitCode,
        'output' => implode("\n", array_slice($output, -25)),
    ];

    if ($exitCode !== 0 && empty($step['allow_failure'])) {
        $failed = true;
        break;
    }
}

$commitOutput = [];
exec(sprintf('cd %s && %s rev-parse --short HEAD 2>&1', escapeshellarg($appDir), $gitBin), $commitOutput);
$currentCommit = trim($commitOutput[0] ?? 'unknown');

flock($lockHandle, LOCK_UN);
fclose($lockHandle);

if ($failed) {
    respondJson(500, [
        'status' => 'error',
        'message' => 'Deploy gagal pada salah satu tahap.',
        'commit' => $currentCommit,
        'steps' => $results,
    ]);
}

respondJson(200, [
    'status' => 'ok',
    'message' => 'Deploy SIPAK Cloud berhasil dijalankan.',
    'branch' => $branch,
    'commit' => $currentCommit,
    'deployed_at' => gmdate('c'),
    'steps' => $results,
]);
