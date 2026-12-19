<?php

return [
    'version' => env('N2K_VERSION', '1.2.0'),
    'mysqldump' => env('N2K_MYSQLDUMP', PHP_OS_FAMILY === 'Windows' && is_file('C:/xampp/mysql/bin/mysqldump.exe') ? 'C:/xampp/mysql/bin/mysqldump.exe' : 'mysqldump'),
];
