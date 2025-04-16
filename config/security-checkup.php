<?php

return [
    // Files that should be read-only
    'read_only_files' => [
        base_path('.env'),
        base_path('.env.example'),
        base_path('.gitignore'),
    ],

    // Directories that should not be publicly accessible
    'protected_directories' => [
        'storage',
        'vendor',
        'bootstrap/cache',
    ],

    // Files that should not be publicly accessible
    'protected_files' => [
        'composer.json',
        'composer.lock',
        'package.json',
        'webpack.mix.js',
    ],

    // Recommended permissions (octal)
    'recommended_permissions' => [
        'directories' => 0755,
        'files' => 0644,
        'writable_directories' => 0775,
    ],

    // Writable directories (storage, bootstrap/cache)
    'writable_directories' => [
        'storage',
        'bootstrap/cache',
    ],
];
