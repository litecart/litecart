<?php

// Copy the newsletter subscribers over and drop the column, skipping the addresses that are already on file
  if (database::query(
    "SHOW COLUMNS FROM ". DB_TABLE_PREFIX ."customers
    LIKE 'newsletter';"
  )->num_rows) {

    database::query(
      "INSERT IGNORE INTO ". DB_TABLE_PREFIX ."newsletter_recipients
      (email, date_created)
      SELECT email, date_created FROM ". DB_TABLE_PREFIX ."customers
      WHERE status AND newsletter;"
    );

    database::query(
      "ALTER TABLE ". DB_TABLE_PREFIX ."customers
      DROP COLUMN `newsletter`;"
    );
  }

// Add the columns that are missing, the ones that are already there are left untouched
  foreach([
    ['table' => 'customers', 'column' => 'login_attempts', 'definition' => "INT NOT NULL DEFAULT '0' AFTER `password_reset_token`"],
    ['table' => 'customers', 'column' => 'date_blocked_until', 'definition' => "DATETIME NULL DEFAULT NULL AFTER `date_login`"],
    ['table' => 'customers', 'column' => 'date_expire_sessions', 'definition' => "DATETIME NULL DEFAULT NULL AFTER `date_blocked_until`"],
    ['table' => 'products', 'column' => 'quantity_min', 'definition' => "DECIMAL(11,4) UNSIGNED NOT NULL DEFAULT '0.0000' AFTER `quantity`"],
    ['table' => 'products', 'column' => 'quantity_max', 'definition' => "DECIMAL(11,4) UNSIGNED NOT NULL DEFAULT '0.0000' AFTER `quantity_min`"],
    ['table' => 'products', 'column' => 'quantity_step', 'definition' => "DECIMAL(11,4) UNSIGNED NOT NULL DEFAULT '0.0000' AFTER `quantity_max`"],
    ['table' => 'languages', 'column' => 'direction', 'definition' => "ENUM('ltr','rtl') NOT NULL DEFAULT 'ltr' AFTER `name`"],
    ['table' => 'users', 'column' => 'date_expire_sessions', 'definition' => "TIMESTAMP NULL DEFAULT NULL AFTER `total_logins`"],
    ['table' => 'zones_to_geo_zones', 'column' => 'city', 'definition' => "VARCHAR(32) NOT NULL DEFAULT '' AFTER `zone_code`"],
  ] as $column) {

    if (database::query(
      "SHOW COLUMNS FROM ". DB_TABLE_PREFIX .$column['table']."
      LIKE '".$column['column']."';"
    )->num_rows) continue;

    database::query(
      "ALTER TABLE ". DB_TABLE_PREFIX .$column['table']."
      ADD COLUMN `".$column['column']."` ".$column['definition'].";"
    );
  }

// The region index has to cover the city, replace it when it does not
  $region_index_columns = database::query(
    "SHOW INDEX FROM ". DB_TABLE_PREFIX ."zones_to_geo_zones
    WHERE Key_name = 'region';"
  )->fetch_all('Column_name');

  if ($region_index_columns != ['geo_zone_id', 'country_code', 'zone_code', 'city']) {

    if ($region_index_columns) {
      database::query(
        "ALTER TABLE ". DB_TABLE_PREFIX ."zones_to_geo_zones
        DROP INDEX `region`;"
      );
    }

    database::query(
      "ALTER TABLE ". DB_TABLE_PREFIX ."zones_to_geo_zones
      ADD UNIQUE INDEX `region` (`geo_zone_id`, `country_code`, `zone_code`, `city`);"
    );

  }

// Add the city index if it is missing
  if (!database::num_rows(database::query("SHOW INDEX FROM ". DB_TABLE_PREFIX ."zones_to_geo_zones WHERE Key_name = 'city';"))) {
    database::query(
      "ALTER TABLE ". DB_TABLE_PREFIX ."zones_to_geo_zones
      ADD INDEX `city` (`city`);"
    );
  }

  perform_action('delete', [
    FS_DIR_APP . 'ext/jquery/jquery-3.5.1.min.js',
  ]);

  perform_action('modify', [
    FS_DIR_APP . 'includes/config.inc.php' => [
      [
        'search'  => "  define('DOCUMENT_ROOT',      rtrim(str_replace(\"\\\", '/', realpath(\$_SERVER['DOCUMENT_ROOT'])), '/'));",
        'replace' => "  define('DOCUMENT_ROOT',      str_replace('\\', '/', rtrim(realpath(!empty(\$_SERVER['DOCUMENT_ROOT']) ? \$_SERVER['DOCUMENT_ROOT'] : __DIR__.'/..'), '/')));",
      ],
      [
        'search'  => "  define('DOCUMENT_ROOT',      rtrim(str_replace('\\', '/', realpath(\$_SERVER['DOCUMENT_ROOT'])), '/'));",
        'replace' => "  define('DOCUMENT_ROOT',      str_replace('\\', '/', rtrim(realpath(!empty(\$_SERVER['DOCUMENT_ROOT']) ? \$_SERVER['DOCUMENT_ROOT'] : __DIR__.'/..'), '/')));",
      ],
      [
        'search'  => "  define('FS_DIR_APP',         DOCUMENT_ROOT . rtrim(str_replace(DOCUMENT_ROOT, '', str_replace(\"\\\", '/', realpath(__DIR__.'/..'))), '/') . '/');",
        'replace' => "  define('FS_DIR_APP',         str_replace('\\', '/', rtrim(realpath(__DIR__.'/..'), '/')) . '/');",
      ],
      [
        'search'  => "  define('FS_DIR_APP',         DOCUMENT_ROOT . rtrim(str_replace(DOCUMENT_ROOT, '', str_replace('\\', '/', realpath(__DIR__.'/..'))), '/') . '/');",
        'replace' => "  define('FS_DIR_APP',         str_replace('\\', '/', rtrim(realpath(__DIR__.'/..'), '/')) . '/');",
      ],
      [
        'search'  => "  define('WS_DIR_APP',         rtrim(str_replace(DOCUMENT_ROOT, '', str_replace(\"\\\", '/', realpath(__DIR__.'/..'))), '/') . '/');",
        'replace' => "  define('WS_DIR_APP',         preg_replace('#^'. preg_quote(DOCUMENT_ROOT, '#') .'#', '', FS_DIR_APP));",
      ],
      [
        'search'  => "  define('WS_DIR_APP',         rtrim(str_replace(DOCUMENT_ROOT, '', str_replace('\\', '/', realpath(__DIR__.'/..'))), '/') . '/');",
        'replace' => "  define('WS_DIR_APP',         preg_replace('#^'. preg_quote(DOCUMENT_ROOT, '#') .'#', '', FS_DIR_APP));",
      ],
      [
        'search'  => "// Database tables",
        'replace' => "// Database Tables - Backwards Compatibility (LiteCart <2.3)",
      ],
      [
        'search'  => "// Database tables",
        'replace' => "// Database Tables - Backwards Compatibility (LiteCart <2.3)",
      ],
    ],
  ]);

// Connect guest orders to account (if applicable)
  $orders_query = database::query(
    "select customer_id, customer_email from ". DB_TABLE_PREFIX ."orders
    where customer_id = 0;"
  )->each(function($order) {

    $customer = database::query(
      "select id from ". DB_TABLE_PREFIX ."customers
      where lower(email) = lower('". database::input($order['customer_email']) ."');"
    )->fetch();

    if (!$customer) return;

    database::query(
      "update ". DB_TABLE_PREFIX ."orders
      set customer_id = '". database::input($customer['id']) ."'
      where lower(customer_email) = lower('". database::input($order['customer_email']) ."');"
    );
  });
