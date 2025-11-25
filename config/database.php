<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for database operations. This is
    | the connection which will be utilized unless another connection
    | is explicitly specified when you execute a query / statement.
    |
    */

    'default' => env('DB_CONNECTION', 'sqlite'),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Below are all of the database connections defined for your application.
    | An example configuration is provided for each database system which
    | is supported by Laravel. You're free to add / remove connections.
    |
    */

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
            'busy_timeout' => null,
            'journal_mode' => null,
            'synchronous' => null,
            'transaction_mode' => 'DEFERRED',
        ],

        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        // Conexión para el esquema de usuarios y características de la API (PostgreSQL)
        'api_users' => [
            'driver' => 'pgsql',
            'url' => env('API_USERS_DB_URL'),
            'host' => env('API_USERS_DB_HOST', env('DB_HOST', '127.0.0.1')),
            'port' => env('API_USERS_DB_PORT', env('DB_PORT', '5432')),
            'database' => env('API_USERS_DB_DATABASE', env('DB_DATABASE', 'laravel')),
            'username' => env('API_USERS_DB_USERNAME', env('DB_USERNAME', 'postgres')),
            'password' => env('API_USERS_DB_PASSWORD', env('DB_PASSWORD', '')),
            'charset' => env('API_USERS_DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => env('API_USERS_DB_PREFIX', 'sda_gateway_pruebas'), // Esquema en PostgreSQL
            'sslmode' => 'prefer',
        ],

        // Conexión para el esquema donde se guardan los datos recibidos (PostgreSQL)
        'data_storage' => [
            'driver' => 'pgsql',
            'url' => env('DATA_STORAGE_DB_URL'),
            'host' => env('DATA_STORAGE_DB_HOST', env('DB_HOST', '127.0.0.1')),
            'port' => env('DATA_STORAGE_DB_PORT', env('DB_PORT', '5432')),
            'database' => env('DATA_STORAGE_DB_DATABASE', env('DB_DATABASE', 'laravel')),
            'username' => env('DATA_STORAGE_DB_USERNAME', env('DB_USERNAME', 'postgres')),
            'password' => env('DATA_STORAGE_DB_PASSWORD', env('DB_PASSWORD', '')),
            'charset' => env('DATA_STORAGE_DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => env('DATA_STORAGE_DB_PREFIX', 'public'), // Esquema en PostgreSQL
            'sslmode' => 'prefer',
            // Optimizaciones para alta carga (100k solicitudes diarias)
            'options' => extension_loaded('pdo_pgsql') ? array_filter([
                PDO::ATTR_PERSISTENT => false, // No usar conexiones persistentes para evitar problemas de concurrencia
                PDO::ATTR_EMULATE_PREPARES => false, // Usar prepared statements nativos
                PDO::ATTR_TIMEOUT => 5, // Timeout de 5 segundos (optimizado)
            ]) : [],
            // Configuración de pool de conexiones (si se usa pgbouncer o similar)
            'pool' => [
                'min' => env('DB_POOL_MIN', 5),
                'max' => env('DB_POOL_MAX', 20),
            ],
        ],

        // Conexión para las tablas de configuración de vehículos (mismo servidor, esquema diferente)
        'fuentes_moviles' => [
            'driver' => 'pgsql',
            'url' => env('DATA_STORAGE_DB_URL'),
            'host' => env('DATA_STORAGE_DB_HOST', env('DB_HOST', '127.0.0.1')),
            'port' => env('DATA_STORAGE_DB_PORT', env('DB_PORT', '5432')),
            'database' => env('DATA_STORAGE_DB_DATABASE', env('DB_DATABASE', 'laravel')),
            'username' => env('DATA_STORAGE_DB_USERNAME', env('DB_USERNAME', 'postgres')),
            'password' => env('DATA_STORAGE_DB_PASSWORD', env('DB_PASSWORD', '')),
            'charset' => env('DATA_STORAGE_DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => env('DATA_STORAGE_DB_PREFIX', 'fuentes_moviles'), // Esquema para tablas de configuración
            'sslmode' => 'prefer',
        ],

        // Conexión para tablas param_* en el esquema sda_conf (mismo servidor, esquema diferente)
        'config_storage' => [
            'driver' => 'pgsql',
            'url' => env('DATA_STORAGE_DB_URL'),
            'host' => env('DATA_STORAGE_DB_HOST', env('DB_HOST', '127.0.0.1')),
            'port' => env('DATA_STORAGE_DB_PORT', env('DB_PORT', '5432')),
            'database' => env('DATA_STORAGE_DB_DATABASE', env('DB_DATABASE', 'laravel')),
            'username' => env('DATA_STORAGE_DB_USERNAME', env('DB_USERNAME', 'postgres')),
            'password' => env('DATA_STORAGE_DB_PASSWORD', env('DB_PASSWORD', '')),
            'charset' => env('DATA_STORAGE_DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => env('CONFIG_STORAGE_DB_PREFIX', 'sda_conf'), // Esquema para tablas param_*
            'sslmode' => 'prefer',
            // Optimizaciones para alta carga (100k solicitudes diarias)
            'options' => extension_loaded('pdo_pgsql') ? array_filter([
                PDO::ATTR_PERSISTENT => false, // No usar conexiones persistentes para evitar problemas de concurrencia
                PDO::ATTR_EMULATE_PREPARES => false, // Usar prepared statements nativos
                PDO::ATTR_TIMEOUT => 5, // Timeout de 5 segundos (optimizado)
            ]) : [],
            // Configuración de pool de conexiones (si se usa pgbouncer o similar)
            'pool' => [
                'min' => env('DB_POOL_MIN', 5),
                'max' => env('DB_POOL_MAX', 20),
            ],
        ],

        'mariadb' => [
            'driver' => 'mariadb',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', env('API_USERS_DB_HOST', '127.0.0.1')),
            'port' => env('DB_PORT', env('API_USERS_DB_PORT', '5432')),
            'database' => env('DB_DATABASE', env('API_USERS_DB_DATABASE', 'laravel')),
            'username' => env('DB_USERNAME', env('API_USERS_DB_USERNAME', 'postgres')),
            'password' => env('DB_PASSWORD', env('API_USERS_DB_PASSWORD', '')),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => env('DB_SCHEMA', env('API_USERS_DB_PREFIX', 'public')),
            'sslmode' => 'prefer',
        ],

        'sqlsrv' => [
            'driver' => 'sqlsrv',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '1433'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            // 'encrypt' => env('DB_ENCRYPT', 'yes'),
            // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run on the database.
    |
    */

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as Memcached. You may define your connection settings here.
    |
    */

    'redis' => [

        'client' => env('REDIS_CLIENT', 'phpredis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-database-'),
            'persistent' => env('REDIS_PERSISTENT', false),
        ],

        'default' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

        'cache' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '1'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

    ],

];
