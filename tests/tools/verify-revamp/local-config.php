<?php
// Only used inside the disposable CLI sites created by test-revamp.py.
if ( PHP_SAPI !== 'cli' || ! defined( 'LUNARA_SMOKE_DB' ) ) { exit(1); }
define( 'DB_NAME', 'wordpress' );
define( 'DB_HOST', 'localhost' );
define( 'DB_USER', 'local' );
define( 'DB_PASSWORD', '' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
define( 'DB_FILE', LUNARA_SMOKE_DB . '.sqlite' );
define( 'DB_DIR', dirname( __DIR__ ) . '/databases/' );
define( 'WP_HOME', 'http://127.0.0.1' );
define( 'WP_SITEURL', WP_HOME );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'DISABLE_WP_CRON', true );
define( 'DISALLOW_FILE_MODS', true );
define( 'AUTOMATIC_UPDATER_DISABLED', true );
define( 'WP_HTTP_BLOCK_EXTERNAL', true );
define( 'WP_DEBUG', false );
$table_prefix = 'wp_';
require_once __DIR__ . '/wp-settings.php';
