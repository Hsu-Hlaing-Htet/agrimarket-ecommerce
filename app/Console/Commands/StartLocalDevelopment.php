<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use RuntimeException;

class StartLocalDevelopment extends Command
{
    protected $signature = 'dev:serve';

    protected $description = 'Run Laravel, Vite, and the local queue worker together';

    public function handle(): int
    {
        $windows = PHP_OS_FAMILY === 'Windows';
        $supportsSignals = $windows
            ? function_exists('sapi_windows_set_ctrl_handler')
            : function_exists('pcntl_async_signals') && function_exists('pcntl_signal');
        if (! $supportsSignals) {
            $this->error('The PHP CLI needs Windows console control handling or PCNTL to stop development services safely.');
            return self::FAILURE;
        }

        if (! is_dir(storage_path('framework/cache')) && ! mkdir(storage_path('framework/cache'), 0775, true)) {
            $this->error('Cannot create storage/framework/cache. Check project directory permissions.');
            return self::FAILURE;
        }
        $lock = fopen(storage_path('framework/cache/dev-services.lock'), 'c');
        if ($lock === false) {
            $this->error('Could not open the local development lock.');
            return self::FAILURE;
        }
        if (! flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            $this->error('The local development services are already starting or running in this checkout.');
            return self::FAILURE;
        }

        try {
            $phpScanDirectory = $this->prepareRuntime();
            if (! is_file(base_path('node_modules/vite/bin/vite.js'))) {
                throw new RuntimeException('Vite is not installed. Run npm ci in this project before composer run dev.');
            }
        } catch (RuntimeException $error) {
            fclose($lock);
            $this->error($error->getMessage());
            return self::FAILURE;
        }

        $commands = [
            'Laravel' => [PHP_BINARY, 'artisan', 'serve', '--tries=0'],
            'Vite' => ['node', 'node_modules/vite/bin/vite.js', '--strictPort'],
            'Queue' => [PHP_BINARY, 'artisan', 'queue:work', '--queue=default'],
        ];

        $processes = [];
        $stopping = false;
        $shutdownSignal = null;
        $wasAsync = $windows ? null : pcntl_async_signals(true);
        $handlers = [];
        $windowsHandler = null;
        if ($windows) {
            $windowsHandler = static function (int $event) use (&$stopping, &$shutdownSignal): bool {
                $stopping = true;
                $shutdownSignal = $event;
                return true;
            };
            sapi_windows_set_ctrl_handler($windowsHandler);
        } else {
            foreach ([SIGINT, SIGTERM, SIGHUP] as $signal) {
                $handlers[$signal] = pcntl_signal_get_handler($signal);
                pcntl_signal($signal, static function (int $received) use (&$stopping, &$shutdownSignal): void {
                    $stopping = true;
                    $shutdownSignal = $received;
                });
            }
        }

        try {
            foreach ($commands as $name => $command) {
                if ($stopping) return self::SUCCESS;

                $environment = $name === 'Laravel' ? ['PHP_INI_SCAN_DIR' => $phpScanDirectory] : [];
                $process = new Process($command, base_path(), $environment, timeout: null);
                if ($windows) $process->setOptions(['create_process_group' => true]);
                $processes[$name] = $process;
                $process->start(static function (string $type, string $output) use ($name): void {
                    fwrite($type === Process::ERR ? STDERR : STDOUT, "[{$name}] ".$output);
                });
            }

            while (! $stopping) {
                foreach ($processes as $name => $process) {
                    if (! $process->isRunning() && ! $stopping) {
                        $exitCode = $process->getExitCode();
                        $signal = $process->hasBeenSignaled() ? ' (signal '.$process->getTermSignal().')' : '';
                        $this->error("{$name} exited with code ".($exitCode ?? 'unknown')."{$signal}. Stopping the other development services.");
                        return $exitCode !== null && $exitCode !== 0 ? $exitCode : self::FAILURE;
                    }
                }
                usleep(100_000);
            }

            return self::SUCCESS;
        } finally {
            try {
                if ($shutdownSignal !== null) $this->line("Stopping development services after signal {$shutdownSignal}...");
                $this->stopServices($processes, $windows);
            } finally {
                if ($windows) {
                    sapi_windows_set_ctrl_handler($windowsHandler, false);
                } else {
                    foreach ($handlers as $signal => $handler) pcntl_signal($signal, $handler);
                    pcntl_async_signals($wasAsync);
                }
                fclose($lock);
            }
        }
    }

    public function prepareRuntime(): string
    {
        foreach ([
            base_path('bootstrap/cache'),
            storage_path('app/private'), storage_path('app/public'),
            storage_path('framework/cache/data'), storage_path('framework/cache/locks'),
            storage_path('framework/sessions'), storage_path('framework/views'),
            storage_path('framework/php'), storage_path('framework/uploads-tmp'),
            storage_path('logs'),
        ] as $directory) {
            if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
                throw new RuntimeException("Cannot create {$directory}. Check project directory permissions.");
            }
            if (! is_writable($directory)) {
                throw new RuntimeException("Directory {$directory} is not writable by PHP.");
            }
        }

        $uploadDirectory = realpath(storage_path('framework/uploads-tmp'));
        if ($uploadDirectory === false) {
            throw new RuntimeException('Cannot resolve the project upload temporary directory. Check storage/framework/uploads-tmp permissions.');
        }
        $probe = tempnam($uploadDirectory, 'upload-check-');
        if ($probe === false) {
            throw new RuntimeException('PHP cannot write to the project upload temporary directory. Check storage/framework/uploads-tmp permissions.');
        }
        unlink($probe);

        $link = public_path('storage');
        $target = realpath(storage_path('app/public'));
        if ($target === false) {
            throw new RuntimeException('Cannot resolve storage/app/public. Check its permissions.');
        }
        if (! file_exists($link) && ! is_link($link)) {
            try {
                app('files')->link($target, $link);
            } catch (\Throwable $error) {
                throw new RuntimeException('Could not create public/storage. Run php artisan storage:link; on Windows enable Developer Mode or allow junction creation.', previous: $error);
            }
        }
        $resolvedLink = realpath($link);
        if ($resolvedLink === false || ($this->normalizePath($resolvedLink) !== $this->normalizePath($target))) {
            throw new RuntimeException('public/storage does not point to storage/app/public. Correct that link without deleting existing uploaded files.');
        }

        $iniDirectory = realpath(storage_path('framework/php'));
        if ($iniDirectory === false) {
            throw new RuntimeException('Cannot resolve storage/framework/php. Check its permissions.');
        }
        if (str_contains($iniDirectory, PATH_SEPARATOR) || str_contains($uploadDirectory, '"') || str_contains($uploadDirectory, "\n")) {
            throw new RuntimeException('The project path contains characters unsupported by PHP_INI_SCAN_DIR or PHP INI values. Move the checkout to a simpler path.');
        }
        $ini = 'upload_tmp_dir="'.str_replace('\\', '/', $uploadDirectory).'"'.PHP_EOL;
        if ($this->iniBytes((string) ini_get('upload_max_filesize')) < 5 * 1024 * 1024) {
            $ini .= 'upload_max_filesize=5M'.PHP_EOL;
        }
        if ($this->iniBytes((string) ini_get('post_max_size')) < 12 * 1024 * 1024) {
            $ini .= 'post_max_size=12M'.PHP_EOL;
        }
        if ((int) ini_get('max_file_uploads') < 2) {
            $ini .= 'max_file_uploads=2'.PHP_EOL;
        }
        $iniFile = $iniDirectory.DIRECTORY_SEPARATOR.'zz-agrimarket-uploads.ini';
        if (file_put_contents($iniFile, $ini, LOCK_EX) === false) {
            throw new RuntimeException('Cannot write the project-local PHP upload configuration in storage/framework/php.');
        }

        // Laravel's serve command passes PHP_INI_SCAN_DIR to the PHP -S child that handles browser requests.
        $originalScan = getenv('PHP_INI_SCAN_DIR');
        $scanDirectories = $originalScan === false ? [''] : explode(PATH_SEPARATOR, $originalScan);
        if (! in_array($this->normalizePath($iniDirectory), array_map($this->normalizePath(...), $scanDirectories), true)) {
            $scanDirectories[] = $iniDirectory;
        }
        $scan = implode(PATH_SEPARATOR, $scanDirectories);
        $checkCode = '$dir = ini_get("upload_tmp_dir"); $file = @tempnam($dir, "upload-check-");'
            .' $wrote = $file !== false && @file_put_contents($file, "ok") === 2;'
            .' $actual = $file !== false ? realpath(dirname($file)) : false; $expected = realpath($dir);'
            .' $createdInDirectory = $actual !== false && $expected !== false && (PHP_OS_FAMILY === "Windows" ? strcasecmp($actual, $expected) === 0 : $actual === $expected);'
            .' if ($file !== false) @unlink($file);'
            .' echo json_encode([$dir, ini_get("upload_max_filesize"), ini_get("post_max_size"), ini_get("max_file_uploads"), get_loaded_extensions(), $wrote && $createdInDirectory]);';
        $check = new Process([PHP_BINARY, '-r', $checkCode], base_path(), ['PHP_INI_SCAN_DIR' => $scan], timeout: 10);
        $check->run();
        $effective = json_decode($check->getOutput(), true);
        if (! $check->isSuccessful() || ! is_array($effective)
            || $this->normalizePath((string) ($effective[0] ?? '')) !== $this->normalizePath($uploadDirectory)
            || $this->iniBytes((string) ($effective[1] ?? '')) < 5 * 1024 * 1024
            || $this->iniBytes((string) ($effective[2] ?? '')) < 12 * 1024 * 1024
            || (int) ($effective[3] ?? 0) < 2) {
            throw new RuntimeException('PHP did not load the project-local upload settings. Check the active PHP CLI installation and PHP_INI_SCAN_DIR.');
        }
        if (($effective[5] ?? false) !== true) {
            throw new RuntimeException('PHP cannot create a temporary upload file in storage/framework/uploads-tmp. Check directory permissions for the PHP process.');
        }

        $loadedExtensions = array_map('strtolower', is_array($effective[4] ?? null) ? $effective[4] : []);
        foreach (['pdo_mysql', 'fileinfo', 'gd', 'exif', 'mbstring'] as $extension) {
            if (! in_array($extension, $loadedExtensions, true)) {
                throw new RuntimeException("PHP extension {$extension} is required. Enable it in the PHP installation used by Composer.");
            }
        }
        return $scan;
    }

    private function iniBytes(string $value): int
    {
        $number = (float) $value;
        return (int) ($number * match (strtolower(substr(trim($value), -1))) {
            'g' => 1024 ** 3, 'm' => 1024 ** 2, 'k' => 1024, default => 1,
        });
    }

    private function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        return PHP_OS_FAMILY === 'Windows' ? strtolower($path) : $path;
    }

    /** @param array<string, Process> $processes */
    private function stopServices(array $processes, bool $windows): void
    {
        if ($windows) {
            foreach ($processes as $name => $process) {
                if (! $process->isRunning()) continue;
                $process->stop(5);
                if ($process->isRunning()) $this->warn("{$name} did not stop cleanly.");
            }
            return;
        }

        foreach ($processes as $process) {
            if (! $process->isRunning()) continue;
            try {
                $process->signal(SIGTERM);
            } catch (\Symfony\Component\Process\Exception\RuntimeException $error) {
                if ($process->isRunning()) $this->warn($error->getMessage());
            }
        }

        // Allow the worker to finish its current job and servers to close connections.
        $deadline = hrtime(true) + 65_000_000_000;
        do {
            $running = array_filter($processes, static fn (Process $process) => $process->isRunning());
            if ($running === []) return;
            usleep(100_000);
        } while (hrtime(true) < $deadline);

        foreach ($running as $name => $process) {
            $this->warn("{$name} did not stop within the grace period. Terminating it.");
            $process->stop(0);
        }
    }
}
