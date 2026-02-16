<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Process\Process;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('test {--filter=} {--pest} {--phpunit}', function () {
    $pestPath = base_path('vendor/bin/pest');
    $phpunitPath = base_path('vendor/bin/phpunit');

    if ($this->option('phpunit')) {
        $runner = $phpunitPath;
    } elseif ($this->option('pest')) {
        $runner = $pestPath;
    } else {
        $runner = file_exists($pestPath) ? $pestPath : $phpunitPath;
    }

    if (!file_exists($runner)) {
        $this->error('No test runner found. Run composer install to install dev dependencies.');
        return 1;
    }

    $command = [$runner, '--configuration=phpunit.xml'];
    $filter = $this->option('filter');
    if (!empty($filter)) {
        $command[] = '--filter=' . $filter;
    }

    $process = new Process($command, base_path(), [
        'APP_ENV' => 'testing',
        'INSTALLER_FORCE_PRODUCTION' => 'false',
    ]);
    $process->setTimeout(null);
    $process->run(function ($type, $buffer) {
        echo $buffer;
    });

    return $process->getExitCode();
})->purpose('Run the test suite (pest/phpunit).');
