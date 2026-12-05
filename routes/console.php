<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('anniversary:create-admin', function () {
    $email = strtolower((string) $this->ask('Administrator email'));
    $password = (string) $this->secret('Password (at least 12 characters)');
    $confirmation = (string) $this->secret('Confirm password');
    $validation = Validator::make(
        ['email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
        ['email' => 'required|email|unique:users', 'password' => 'required|string|min:12|max:72|confirmed']
    );

    if ($validation->fails()) {
        foreach ($validation->errors()->all() as $error) {
            $this->error($error);
        }
        return 1;
    }

    User::create(['name' => 'Administrator', 'email' => $email, 'password' => $password]);
    $this->info('Administrator created.');

    return 0;
})->purpose('Create an anniversary administrator');

Artisan::command('anniversary:serve {--port=8000}', function () {
    $port = filter_var($this->option('port'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    if ($port === false) {
        $this->error('Enter a port between 1 and 65535.');

        return 1;
    }

    $runtime = storage_path('framework/local-php');
    \Illuminate\Support\Facades\File::ensureDirectoryExists($runtime.'/uploads');
    $uploads = str_replace('\\', '/', $runtime.'/uploads');
    $config = file_get_contents(base_path('docker/uploads.ini'));
    \Illuminate\Support\Facades\File::put($runtime.'/uploads.ini', $config."\nupload_tmp_dir=\"{$uploads}\"\ndisplay_errors=Off\n");

    $process = new \Symfony\Component\Process\Process([
        PHP_BINARY, '-S', "127.0.0.1:{$port}",
        base_path('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'),
    ], public_path(), [
        'PHP_INI_SCAN_DIR' => (getenv('PHP_INI_SCAN_DIR') ?: '').PATH_SEPARATOR.$runtime,
    ]);
    $process->setTimeout(null);
    $this->info("Mixtape Studio: http://127.0.0.1:{$port}/admin/login");

    return $process->run(fn ($type, $output) => $this->output->write($output));
})->purpose('Serve the local website with its upload limits');

