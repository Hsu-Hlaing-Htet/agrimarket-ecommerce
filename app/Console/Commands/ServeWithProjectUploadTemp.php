<?php

namespace App\Console\Commands;

use Illuminate\Foundation\Console\ServeCommand;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'serve')]
class ServeWithProjectUploadTemp extends ServeCommand
{
    private string $uploadDirectory;

    public function handle(): int
    {
        $directory = storage_path('framework/uploads-tmp');

        if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
            $this->error('Cannot create storage/framework/uploads-tmp. Check project directory permissions.');

            return self::FAILURE;
        }

        $resolved = realpath($directory);
        $probe = $resolved === false ? false : @tempnam($resolved, 'upload-check-');

        // tempnam may silently fall back to the system temporary directory.
        if ($probe === false || ! is_file($probe) || realpath(dirname($probe)) !== $resolved) {
            if ($probe !== false) {
                @unlink($probe);
            }

            $this->error('PHP cannot write to storage/framework/uploads-tmp. Check project directory permissions.');

            return self::FAILURE;
        }

        @unlink($probe);
        $this->uploadDirectory = $resolved;

        return (int) parent::handle();
    }

    protected function serverCommand()
    {
        $command = parent::serverCommand();
        $serverOption = array_search('-S', $command, true);

        if ($serverOption === false) {
            throw new RuntimeException('Laravel did not provide a PHP development server command.');
        }

        // PHP processes multipart uploads before Laravel boots. Configure the
        // actual PHP -S child, without changing its INI scan path or extensions.
        array_splice($command, $serverOption, 0, ['-d', 'upload_tmp_dir='.$this->uploadDirectory]);

        return $command;
    }
}
