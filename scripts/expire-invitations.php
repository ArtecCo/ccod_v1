<?php

declare(strict_types=1);

/*
 * Standalone Windows Task Scheduler entry point for invitation expiry.
 * Boots Laravel and invokes the existing expiry command directly.
 * It does not invoke artisan or schedule:run.
 */

use App\Console\Commands\ExpireUserInvitations;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

$basePath = dirname(__DIR__);
$logFile = $basePath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'invitation-expiry.log';
$lockFile = $basePath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'framework' . DIRECTORY_SEPARATOR . 'invitation-expiry.lock';

$writeLog = static function (string $message) use ($logFile): void {
    $directory = dirname($logFile);

    if (! is_dir($directory)) {
        mkdir($directory, 0775, true);
    }

    file_put_contents(
        $logFile,
        '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL,
        FILE_APPEND | LOCK_EX,
    );
};

try {
    $autoloadFile = $basePath . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

    if (! is_file($autoloadFile)) {
        throw new RuntimeException('Composer autoload file not found at: ' . $autoloadFile . '. Install the project dependencies on this server first.');
    }

    // Standalone scripts must load Composer before bootstrapping Laravel.
    require_once $autoloadFile;

    if (! is_dir(dirname($lockFile))) {
        mkdir(dirname($lockFile), 0775, true);
    }

    $lockHandle = fopen($lockFile, 'c');

    if ($lockHandle === false) {
        throw new RuntimeException('Unable to open the invitation-expiry lock file.');
    }

    if (! flock($lockHandle, LOCK_EX | LOCK_NB)) {
        fclose($lockHandle);
        $writeLog('Skipped: another invitation-expiry run is already in progress.');

        exit(0);
    }

    try {
        $app = require $basePath . DIRECTORY_SEPARATOR . 'bootstrap' . DIRECTORY_SEPARATOR . 'app.php';

        $kernel = $app->make(Kernel::class);
        $kernel->bootstrap();

        $command = $app->make(ExpireUserInvitations::class);
        $command->setLaravel($app);

        $output = new BufferedOutput();
        $exitCode = $command->run(new ArrayInput([]), $output);
        $commandOutput = trim($output->fetch());

        $writeLog(
            'Exit code: ' . $exitCode .
            ($commandOutput !== '' ? ' | ' . str_replace(["\r", "\n"], ' ', $commandOutput) : '')
        );

        exit($exitCode);
    } finally {
        flock($lockHandle, LOCK_UN);
        fclose($lockHandle);
    }
} catch (Throwable $exception) {
    $writeLog('FAILED: ' . $exception::class . ': ' . $exception->getMessage());

    exit(1);
}
