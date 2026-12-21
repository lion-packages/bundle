<?php

/**
 * -----------------------------------------------------------------------------
 * Database initialization
 * -----------------------------------------------------------------------------
 */

use Lion\Database\Connection;

return [
    Connection::CONNECTION_DEFAULT => env('DB_DEFAULT'),
    Connection::CONNECTION_CONNECTIONS => [
        /** @phpstan-ignore-next-line */
        env('DB_DEFAULT') => [
            Connection::CONNECTION_TYPE => env('DB_TYPE'),
            Connection::CONNECTION_HOST => env('DB_HOST'),
            Connection::CONNECTION_PORT => env('DB_PORT'),
            Connection::CONNECTION_DBNAME => env('DB_NAME'),
            Connection::CONNECTION_USER => env('DB_USER'),
            Connection::CONNECTION_PASSWORD => env('DB_PASSWORD'),
        ],
        /** @phpstan-ignore-next-line */
        env('DB_NAME_TEST') => [
            Connection::CONNECTION_TYPE => env('DB_TYPE_TEST'),
            Connection::CONNECTION_HOST => env('DB_HOST_TEST'),
            Connection::CONNECTION_PORT => env('DB_PORT_TEST'),
            Connection::CONNECTION_DBNAME => env('DB_NAME'),
            Connection::CONNECTION_USER => env('DB_USER_TEST'),
            Connection::CONNECTION_PASSWORD => env('DB_PASSWORD_TEST'),
        ],
        /** @phpstan-ignore-next-line */
        env('DB_NAME_TEST_POSTGRESQL') => [
            Connection::CONNECTION_TYPE => env('DB_TYPE_TEST_POSTGRESQL'),
            Connection::CONNECTION_HOST => env('DB_HOST_TEST_POSTGRESQL'),
            Connection::CONNECTION_PORT => env('DB_PORT_TEST_POSTGRESQL'),
            Connection::CONNECTION_DBNAME => env('DB_NAME'),
            Connection::CONNECTION_USER => env('DB_USER_TEST_POSTGRESQL'),
            'password' => env('DB_PASSWORD_TEST_POSTGRESQL'),
        ],
        'lion_database_sqlite' => [
            Connection::CONNECTION_TYPE => env('DB_TYPE_TEST_SQLITE'),
            Connection::CONNECTION_DBNAME => __DIR__ . '/' . env('DB_NAME_TEST_SQLITE'),
        ],
    ],
];
