<?php

declare(strict_types=1);

namespace Lion\Bundle\Helpers\Commands;

use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

/**
 * The ProcessCommand class provides a simple and efficient way to execute
 * system commands in real time using the symfony/process component. It is
 * designed to facilitate the execution of shell commands, allowing the option
 * to display the output in real time and handle errors effectively.
 */
class ProcessCommand
{
    /**
     * Run a process in real time with Process from the symfony/process
     * component
     *
     * @param string $commandString Command that is executed.
     * @param bool $showOutput Enable if the command is executed in real time.
     * @param array<string, string> $replacements List of text that must be replaced.
     * @param bool $tty
     *
     * @return void
     */
    public static function run(
        string $commandString,
        bool $showOutput = true,
        array $replacements = [],
        bool $tty = true
    ): void {
        $process = Process::fromShellCommandline($commandString);

        $process->setTimeout(null);

        if ($tty && Process::isTtySupported()) {
            $process->setTty(true);
        }

        if (!$showOutput) {
            $process->disableOutput();

            $process->run();
        } elseif (!empty($replacements)) {
            $process->run();

            $output = $process->getOutput();
            $errorOutput = $process->getErrorOutput();

            if ('' !== $output) {
                echo str_replace(array_keys($replacements), array_values($replacements), $output);
            }

            if ('' !== $errorOutput) {
                fwrite(STDERR, str_replace(array_keys($replacements), array_values($replacements), $errorOutput));
            }
        } else {
            $process->run(function ($type, string $buffer): void {
                echo $buffer;
            });
        }

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }
    }
}
