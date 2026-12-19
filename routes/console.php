<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;
use Symfony\Component\Process\Process;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
});

Artisan::command('n2k:backup', function () {
    $database = config('database.connections.mysql');
    $binary = config('n2k.mysqldump');
    $directory = storage_path('app/backups');
    File::ensureDirectoryExists($directory);
    $name = 'n2k-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3));
    $dump = $directory.'/'.$name.'.sql';
    $archive = $directory.'/'.$name.'.zip';
    try {
        $process = new Process([
            $binary, '--single-transaction', '--quick', '--skip-lock-tables',
            '--host='.$database['host'],'--port='.$database['port'],'--user='.$database['username'],
            '--result-file='.$dump,$database['database'],
        ], null, ['MYSQL_PWD'=>(string)$database['password']]);
        $process->setTimeout(300);
        $process->mustRun();
        $zip = new ZipArchive();
        if ($zip->open($archive, ZipArchive::CREATE|ZipArchive::EXCL) !== true) throw new RuntimeException('Arsip gagal dibuat.');
        $zip->addFile($dump,'database.sql');
        foreach (File::allFiles(public_path('uploads')) as $file) {
            $zip->addFile($file->getPathname(),'uploads/'.str_replace('\\','/',$file->getRelativePathname()));
        }
        if (!$zip->close()) throw new RuntimeException('Arsip backup gagal disimpan.');
        $this->info('Backup tersedia: '.$archive);
    } catch (Throwable $error) {
        File::delete($archive);
        report($error);
        $this->error('Backup gagal. Periksa konfigurasi mysqldump dan izin penyimpanan.');
        return 1;
    } finally {
        File::delete($dump);
    }
    return 0;
})->purpose('Membuat backup database dan media N2K');

Schedule::command('n2k:backup')->dailyAt('02:00')->withoutOverlapping();
