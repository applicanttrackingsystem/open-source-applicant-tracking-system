<?php

namespace App\Console\Commands;

use App\Enums\AccountType;
use App\Models\User;
use App\Services\WorkspaceInstaller;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class InstallApp extends Command
{
    protected $signature = 'app:install
        {--demo : Fill the workspace with sample records and a published sign-in}
        {--company= : Company or agency name}
        {--type= : company or agency}
        {--name= : Your name}
        {--email= : Your email}
        {--password= : Your password}';

    protected $description = 'Prepare the database and create a workspace with its first administrator';

    /** Extensions the app cannot work without. */
    private const EXTENSIONS = ['dom', 'fileinfo', 'intl', 'mbstring', 'openssl', 'zip'];

    public function handle(WorkspaceInstaller $installer): int
    {
        if (! $this->prepare()) {
            return self::FAILURE;
        }

        return $this->option('demo') ? $this->demo() : $this->workspace($installer);
    }

    private function prepare(): bool
    {
        if ($missing = array_filter(self::EXTENSIONS, fn (string $name): bool => ! extension_loaded($name))) {
            $this->error('PHP needs these extensions: '.implode(', ', $missing).'.');

            return false;
        }

        if (! is_file($this->laravel->environmentFilePath())) {
            copy(base_path('.env.example'), $this->laravel->environmentFilePath());
            $this->warn('A new .env file was made. Put your database name, user and password in it. Then run this command again.');

            return false;
        }

        if (blank(config('app.key'))) {
            $this->callSilently('key:generate', ['--force' => true]);
        }

        try {
            $this->createDatabase();
            $this->components->task('Preparing the database', fn (): bool => $this->callSilently('migrate', ['--force' => true]) === self::SUCCESS);
        } catch (Throwable $error) {
            $this->error('The database could not be opened. Check the DB_ lines in .env.');
            $this->line(str($error->getMessage())->before(' (Connection:')->toString());

            return false;
        }

        if (! file_exists(public_path('storage')) && ! $this->laravel->runningUnitTests()) {
            $this->callSilently('storage:link');
        }

        if (! is_file(public_path('build/manifest.json')) && ! $this->laravel->runningUnitTests()) {
            $this->warn('The page styles are not built yet. Run "composer setup" before you open the app.');
        }

        return true;
    }

    /**
     * Makes a missing MySQL database on a connection of its own. When "migrate" does this, it swaps the
     * main connection halfway, and the first administrator is then written to a transaction nobody else sees.
     */
    private function createDatabase(): void
    {
        $settings = config('database.connections.'.config('database.default'));

        if (! in_array($settings['driver'], ['mysql', 'mariadb'], true)) {
            return;
        }

        config(['database.connections.installer' => ['database' => null] + $settings]);
        $server = DB::connection('installer');

        if ($server->select('select 1 from information_schema.schemata where schema_name = ?', [$settings['database']]) === []) {
            $server->statement('create database `'.str_replace('`', '``', $settings['database']).'` character set utf8mb4 collate utf8mb4_unicode_ci');
        }

        DB::purge('installer');
    }

    private function demo(): int
    {
        if ($this->laravel->isProduction()) {
            $this->error('Sample records are not for production: their password is published.');

            return self::FAILURE;
        }

        if (User::query()->where('email', DemoSeeder::EMAIL)->exists()) {
            $this->error('The sample workspace is already here. To start again, run "php artisan migrate:fresh" first. That deletes all records.');

            return self::FAILURE;
        }

        $this->components->task('Adding sample records', fn (): bool => $this->callSilently('db:seed', ['--class' => DemoSeeder::class, '--force' => true]) === self::SUCCESS);
        $this->signIn(DemoSeeder::EMAIL);
        $this->line('  Password: '.DemoSeeder::PASSWORD);

        return self::SUCCESS;
    }

    private function workspace(WorkspaceInstaller $installer): int
    {
        $data = [
            'company' => $this->option('company') ?? text('Company or agency name', required: true),
            'type' => $this->option('type') ?? select('Who do you hire for?', ['company' => 'My own company', 'agency' => 'Clients (recruitment agency)']),
            'name' => $this->option('name') ?? text('Your name', required: true),
            'email' => $this->option('email') ?? text('Your email', required: true),
            'password' => $this->option('password') ?? password('Password (at least 8 characters)', required: true),
        ];

        $validator = Validator::make($data, [
            'company' => ['required', 'max:255'],
            'type' => ['required', 'in:'.implode(',', array_keys(AccountType::options()))],
            'name' => ['required', 'max:255'],
            'email' => ['required', 'email', 'unique:'.User::class.',email'],
            'password' => ['required', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $installer->install(...array_values($data));
        $this->signIn($data['email']);

        return self::SUCCESS;
    }

    private function signIn(string $email): void
    {
        $this->newLine();
        $this->info('  Open ATS is ready.');
        $this->line('  1. Start it:  composer start');
        $this->line('  2. Open:      '.rtrim((string) config('app.url'), '/').'/login');
        $this->line('  Email:    '.$email);
    }
}
