<?php

return [
    'disk' => env('BACKUP_DISK', 'local'),
    'path' => trim(env('BACKUP_PATH', 'backups'), '/'),
    'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 14),
    'include_public_storage' => env('BACKUP_INCLUDE_PUBLIC_STORAGE', true),
    'include_private_storage' => env('BACKUP_INCLUDE_PRIVATE_STORAGE', true),
];
