<?php

namespace App\Console\Commands;

use Illuminate\Foundation\Console\ServeCommand;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'serve')]
class ServeWithLocalUploads extends ServeCommand
{
    private string $uploadDirectory;

    public function handle(): int
    {
        try {
            $scan = app(StartLocalDevelopment::class)->prepareRuntime();
            $directory = realpath(storage_path('framework/uploads-tmp'));
            if ($directory === false) {
                throw new RuntimeException('Cannot resolve storage/framework/uploads-tmp. Check project directory permissions.');
            }
            $this->uploadDirectory = $directory;
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        // Artisan's serve command explicitly forwards this variable to its PHP -S child.
        putenv('PHP_INI_SCAN_DIR='.$scan);
        $_ENV['PHP_INI_SCAN_DIR'] = $scan;

        return (int) parent::handle();
    }

    protected function serverCommand()
    {
        $command = parent::serverCommand();
        $serverOption = array_search('-S', $command, true);
        if ($serverOption === false) {
            throw new RuntimeException('Laravel did not provide a PHP development server command.');
        }

        // This option is read by the PHP process that accepts uploads, not by Artisan.
        array_splice($command, $serverOption, 0, ['-d', 'upload_tmp_dir='.$this->uploadDirectory]);

        return $command;
    }
}
