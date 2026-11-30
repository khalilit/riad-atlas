<?php

/**
 * @file
 * Local Docker environment settings, read from container environment variables.
 *
 * Included from settings.php (which is not versioned). No secret lives here.
 */

$databases['default']['default'] = [
  'driver' => 'mysql',
  'host' => getenv('MARIADB_HOST') ?: 'mariadb',
  'port' => '3306',
  'database' => getenv('MARIADB_DATABASE'),
  'username' => getenv('MARIADB_USER'),
  'password' => getenv('MARIADB_PASSWORD'),
  'prefix' => '',
  'namespace' => 'Drupal\\mysql\\Driver\\Database\\mysql',
  'autoload' => 'core/modules/mysql/src/Driver/Database/mysql/',
];

$settings['hash_salt'] = getenv('DRUPAL_HASH_SALT');
$settings['config_sync_directory'] = '../config/sync';
$settings['trusted_host_patterns'] = ['^localhost$', '^127\.0\.0\.1$'];
