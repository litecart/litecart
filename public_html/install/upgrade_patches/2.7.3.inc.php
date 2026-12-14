<?php

// Drop the columns that the patch removes, skipping the ones that are already gone
  foreach([
    ['table' => 'customers', 'column' => 'date_blocked_until'],
    ['table' => 'customers', 'column' => 'login_attempts'],
    ['table' => 'users', 'column' => 'login_attempts'],
  ] as $column) {

    if (!database::query(
      "SHOW COLUMNS FROM ". DB_TABLE_PREFIX .$column['table']."
      LIKE '".$column['column']."';"
    )->num_rows) continue;

    database::query(
      "ALTER TABLE ". DB_TABLE_PREFIX .$column['table']."
      DROP COLUMN `".$column['column']."`;"
    );

  }

  perform_action('delete', [
    FS_DIR_APP . 'ext/jquery/jquery-4.0.0.min.js',
  ]);

// Convert any order item options left serialized by the 2.7.1 patch
  database::query(
    "select id, options
    from ". DB_TABLE_PREFIX ."orders_items
    where options is not null and options != '';"
  )->each(function($order_item) use (&$converted_order_items) {

  // Only convert values that really are serialized arrays, never overwrite with a literal false
    $unserialized = @unserialize($order_item['options'], ['allowed_classes' => false]);
    if (!is_array($unserialized)) return;
    $json = json_encode($unserialized, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES);
    if ($json === false) return;

    database::query(
      "update ". DB_TABLE_PREFIX ."orders_items
      set options = '". database::input($json, true) ."'
      where id = ". (int)$order_item['id'] ."
      limit 1;"
    );
  });


  database::query(
    "select id, options
    from ". DB_TABLE_PREFIX ."cart_items
    where options is not null and options != '';"
  )->each(function($cart_item) use (&$converted_cart_items) {

  // Only convert values that really are serialized arrays, never overwrite with a literal false
    $unserialized = @unserialize($cart_item['options'], ['allowed_classes' => false]);
    if (!is_array($unserialized)) return;
    $json = json_encode($unserialized, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES);
    if ($json === false) return;

    database::query(
      "update ". DB_TABLE_PREFIX ."cart_items
      set options = '". database::input($json, true) ."'
      where id = ". (int)$cart_item['id'] ."
      limit 1;"
    );
  });
