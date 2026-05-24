<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use PDO;
use Throwable;

class BootstrapMySqlCommand extends Command
{
    protected $signature = 'app:bootstrap-mysql {--fresh : Drop all tables before migrating}';

    protected $description = 'Create the configured MySQL database if it does not exist, then migrate and seed it.';

    public function handle(): int
    {
        if (config('database.default') !== 'mysql') {
            $this->error('DB_CONNECTION must be set to mysql before running this bootstrap command.');

            return self::FAILURE;
        }

        try {
            $this->ensureDatabaseExists();
        } catch (Throwable $exception) {
            $this->error('Unable to connect to MySQL or create the database.');
            $this->line($exception->getMessage());

            return self::FAILURE;
        }

        $command = $this->option('fresh') ? 'migrate:fresh' : 'migrate';
        $this->info("Running {$command} with seed data...");

        $exitCode = Artisan::call($command, [
            '--seed' => true,
            '--force' => true,
        ]);

        $this->line(Artisan::output());

        if ($exitCode !== self::SUCCESS) {
            return $exitCode;
        }

        $this->info('MySQL bootstrap complete.');

        return self::SUCCESS;
    }

    private function ensureDatabaseExists(): void
    {
        $host = config('database.connections.mysql.host');
        $port = config('database.connections.mysql.port');
        $database = config('database.connections.mysql.database');
        $username = config('database.connections.mysql.username');
        $password = config('database.connections.mysql.password');
        $charset = config('database.connections.mysql.charset', 'utf8mb4');
        $collation = config('database.connections.mysql.collation', 'utf8mb4_unicode_ci');

        $pdo = new PDO(
            "mysql:host={$host};port={$port}",
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]
        );

        $pdo->exec(sprintf(
            'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET %s COLLATE %s',
            str_replace('`', '``', $database),
            $charset,
            $collation
        ));

        $this->info("Database `{$database}` is ready.");
    }
}
