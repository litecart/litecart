<?php

  user::require_login();

  if (!empty(user::$data['apps'])) {
    $has_permission = false;
    foreach (['tax/tax_rates.json', 'tax/tax_rates', 'tax/edit_tax_rate', 'tax/edit_tax_class'] as $required_doc) {
      list($app, $doc) = explode('/', $required_doc, 2);
      if (!empty(user::$data['apps'][$app]['status']) && !empty(user::$data['apps'][$app]['docs']) && in_array($doc, (array)user::$data['apps'][$app]['docs'], true)) {
        $has_permission = true;
        break;
      }
    }
    if (!$has_permission) {
      http_response_code(403);
      die('Access Denied');
    }
  }

  try {

    $customer = [
      'tax_id' => !empty($_REQUEST['customer']['tax_id']) ? $_REQUEST['customer']['tax_id'] : '',
      'company' => !empty($_REQUEST['customer']['company']) ? $_REQUEST['customer']['company'] : '',
      'country_code' => !empty($_REQUEST['customer']['country_code']) ? $_REQUEST['customer']['country_code'] : settings::get('site_country_code'),
      'zone_code' => !empty($_REQUEST['customer']['zone_code']) ? $_REQUEST['customer']['zone_code'] : settings::get('site_zone_code'),
      'city' => !empty($_REQUEST['customer']['city']) ? $_REQUEST['customer']['city'] : '',
      'shipping_address' => [
        'company' => !empty($_REQUEST['customer']['shipping_address']['company']) ? $_REQUEST['customer']['shipping_address']['company'] : $_REQUEST['customer']['company'],
        'country_code' => !empty($_REQUEST['customer']['shipping_address']['country_code']) ? $_REQUEST['customer']['shipping_address']['country_code'] : $_REQUEST['customer']['country_code'],
        'zone_code' => !empty($_REQUEST['customer']['shipping_address']['zone_code']) ? $_REQUEST['customer']['shipping_address']['zone_code'] : $_REQUEST['customer']['shipping_Address']['zone_code'],
        'city' => !empty($_REQUEST['customer']['shipping_address']['city']) ? $_REQUEST['customer']['shipping_address']['city'] : $_REQUEST['customer']['city'],
      ],
    ];

    $tax_rates = [];

    $tax_classes_query = database::query(
      "select * from ". DB_TABLE_PREFIX ."tax_classes
      order by code, name;"
    );

    while ($tax_class = database::fetch($tax_classes_query)) {
      $tax_rates = tax::get_rates($tax_class['id'], $customer);
    }

  } catch (Exception $e) {
    http_response_code($e->getCode());
    notices::add('errors', $e->getMessage());
  }

  header('Content-Type: application/json');
  echo json_encode($tax_rates);
  exit;
