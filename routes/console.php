<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('diary:backup', function () {
    $dir = dirname(DB::connection()->getDatabaseName()).'/backups';
    File::ensureDirectoryExists($dir, 0700);

    $file = $dir.'/diary-'.now(config('diary.timezone'))->format('Ymd').'.sqlite';
    File::delete($file);
    DB::statement('VACUUM INTO ?', [$file]);
    chmod($file, 0600);

    // 直近7日分だけ残す
    collect(File::glob($dir.'/diary-*.sqlite'))->sortDesc()->skip(7)->each(fn ($old) => File::delete($old));

    $this->info('バックアップしました: '.$file);
})->purpose('SQLite のデータを backups フォルダへ書き出す');
