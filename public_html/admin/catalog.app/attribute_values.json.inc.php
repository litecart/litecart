<?php

  user::require_login();

  if (!empty(user::$data['apps'])) {
    $has_permission = false;
    foreach (['catalog/attribute_values.json', 'catalog/edit_product'] as $required_doc) {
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

  ob_clean();

  header('Content-type: application/json; charset='. language::$selected['charset']);

  try {

    if (!isset($_GET['group_id'])) throw new Exception('Missing group_id');

    $attribute_group_query = database::query(
      "select * from ". DB_TABLE_PREFIX ."attribute_groups
      where id = ". (int)$_GET['group_id'] ."
      limit 1;"
    );

    if (!$attribute_group = database::fetch($attribute_group_query)) {
      throw new Exception('Invalid group_id');
    }

    $attribute_values_query = database::query(
      "select av.id, avi.name from ". DB_TABLE_PREFIX ."attribute_values av
      left join ". DB_TABLE_PREFIX ."attribute_values_info avi on (avi.value_id = av.id and avi.language_code = '". database::input(language::$selected['code']) ."')
      where av.group_id = ". (int)$_GET['group_id'] ."
      order by ". (($attribute_group['sort'] == 'alphabetical') ? "cast(avi.name as unsigned), avi.name" : "av.priority") .";"
    );

    $json = [];
    while ($value = database::fetch($attribute_values_query)) {
      $json[] = [
        'id' => $value['id'],
        'name' => $value['name'],
      ];
    }

  } catch(Exception $e) {
    http_response_code(400);
    $json = ['error' => $e->getMessage()];
  }

  language::convert_characters($json, language::$selected['charset'], 'UTF-8');
  $json = json_encode($json, JSON_UNESCAPED_SLASHES);

  language::convert_characters($json, 'UTF-8', language::$selected['charset']);
  echo $json;

  exit;
