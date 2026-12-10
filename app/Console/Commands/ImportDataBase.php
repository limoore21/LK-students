<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Support\Facades\File;
use Illuminate\Console\Command;

class ImportDataBase extends Command
{
    protected $signature = 'db:import-test';
    protected $description = 'Импорт эталонного дампа базы данных из lk_students.sql';

    public function handle()
    {
        $dumpPath = base_path('lk_students.sql');

        if(!File::exists($dumpPath)){
            $this->error("Файл дампа не найден: {$dumpPath}");
            $this->info("Положите файл lk_students.sql в корень проекта.");
            return self::FAILURE;
        }

        $this->info('Начинаю импорт эталонной базы данных...');
        $this->warn('⚠ВНИМАНИЕ: Это полностью перезапишет БД');

        if(!$this->confirm('Продолжить?', true)){
            return self::SUCCESS;
        }

        $mysqlBin = env('DB_MYSQL_BIN');

        if(!$mysqlBin){
            if(file_exists('C:\OSPanel\modules\MySQL-8.4\bin\mysql.exe')){
                $mysqlBin = 'C:\OSPanel\modules\MySQL-8.4\bin\mysql.exe';
            }elseif(file_exists('C:\OSPanel\modules\MySQL-8.0\bin\mysql.exe')){
                $mysqlBin = 'C:\OSPanel\modules\MySQL-8.0\bin\mysql.exe';
            }elseif(file_exists('C:\OSPanel\modules\MariaDB-10.8\bin\mysql.exe')){
                $mysqlBin = 'C:\OSPanel\modules\MySQL-8.0\bin\mysql.exe';
            }elseif(file_exists('C:\OSPanel\modules\MariaDB-11.4\bin\mysql.exe')){
                $mysqlBin = 'C:\OSPanel\modules\MySQL-8.0\bin\mysql.exe';
            }elseif(file_exists('C:\OSPanel\modules\MariaDB-10.5\bin\mysql.exe')){
                $mysqlBin = 'C:\OSPanel\modules\MySQL-8.0\bin\mysql.exe';
            }elseif(file_exists('C:\OSPanel\modules\MariaDB-10.11\bin\mysql.exe')){
                $mysqlBin = 'C:\OSPanel\modules\MariaDB-10.5\bin\mysql.exe';
            }elseif(file_exists('C:\OSPanel\modules\MariaDB-10.4\bin\mysql.exe')){
                $mysqlBin = 'C:\OSPanel\modules\MariaDB-10.4\bin\mysql.exe';
            }elseif(file_exists('C:\OSPanel\modules\MariaDB-10.3\bin\mysql.exe')){
                $mysqlBin = 'C:\OSPanel\modules\MariaDB-10.3\bin\mysql.exe';
            }else{
                $this->error('Не найден клиент MySQL/MariaDB');
                return self::FAILURE;
            }
        }

        $dbName = config('database.connections.mysql.database');
        $dbUser = config('database.connections.mysql.username');
        $dbPass = config('database.connections.mysql.password');
        $passArg  = $dbPass ? "-p{$dbPass}" : "";

        $this->line("Очистка базы данных {$dbName}...");
        $cleanCmd = sprintf(
            'cmd /c ""%s" -u %s %s %s -e "SET FOREIGN_KEY_CHECKS=0; DROP DATABASE IF EXISTS %s; CREATE DATABASE %s CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"',
            $mysqlBin, $dbUser, $passArg, '', $dbName, $dbName
        );
        exec($cleanCmd, $output, $returnCode);

        if ($returnCode !== 0) {
            $this->error('Ошибка при очистке базы!');
            return self::FAILURE;
        }

        $this->line("Импорт данных из {$dumpPath}...");
        $importCmd = sprintf(
            'cmd /c ""%s" -u %s %s %s < "%s"',
            $mysqlBin, $dbUser, $passArg, $dbName, $dumpPath
        );

        exec($importCmd, $output, $returnCode);

        if($returnCode !== 0){
            $this->error('Ошибка импорта! Код возврата: ' . $returnCode);
            $this->line(implode("\n", $output));
            return self::FAILURE;
        }

        $this->info('БД успешно импортирована!');
        $this->info('Теперь открой phpMyAdmin... все таблицы и данные на месте.');

        return self::SUCCESS;
    }
}
