<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class StartLocalDevelopment extends Command
{
    protected $signature = 'dev:serve';

    protected $description = 'Run Laravel, Vite, and the local queue worker together';

    public function handle(): int
    {
        if (PHP_OS_FAMILY === 'Windows' || ! function_exists('pcntl_async_signals') || ! function_exists('pcntl_signal')) {
            $this->error('Run composer dev with PHP CLI PCNTL enabled on macOS, Linux, or WSL.');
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

        $commands = [
            'Laravel' => [PHP_BINARY, 'artisan', 'serve', '--tries=0'],
            'Vite' => ['node', 'node_modules/vite/bin/vite.js', '--strictPort'],
            'Queue' => [PHP_BINARY, 'artisan', 'queue:work', '--queue=default'],
        ];

        $processes = [];
        $stopping = false;
        $shutdownSignal = null;
        $wasAsync = pcntl_async_signals(true);
        $handlers = [];
        foreach ([SIGINT, SIGTERM, SIGHUP] as $signal) {
            $handlers[$signal] = pcntl_signal_get_handler($signal);
            pcntl_signal($signal, static function (int $received) use (&$stopping, &$shutdownSignal): void {
                $stopping = true;
                $shutdownSignal = $received;
            });
        }

        try {
            foreach ($commands as $name => $command) {
                if ($stopping) return self::SUCCESS;

                $process = new Process($command, base_path(), timeout: null);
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
                $this->stopServices($processes);
            } finally {
                foreach ($handlers as $signal => $handler) pcntl_signal($signal, $handler);
                pcntl_async_signals($wasAsync);
                fclose($lock);
            }
        }
    }

    /** @param array<string, Process> $processes */
    private function stopServices(array $processes): void
    {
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
