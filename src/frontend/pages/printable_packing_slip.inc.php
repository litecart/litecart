<?php

	/*
		This file contains PHP logic that is separated from the HTML view.
		Visual changes can be made to the file found in the template folder:
		- frontend/templates/default/pages/printable_packing_slip.inc.php
	*/

	header('X-Robots-Tag: noindex');

	try {

		if ((empty($_GET['order_id']) && empty($_GET['order_no'])) || empty($_GET['public_key'])) {
			throw new Exception('Missing order or key. Sign in to your account if you got the link wrong.', 400);
		}

		if (!empty($_GET['order_id'])) {

			$order = database::query(
				"select id from ". DB_PREFIX ."orders
				where id = ". (int)$_GET['order_id'] ."
				limit 1;"
			)->fetch();

			if (!$order) {
				throw new Exception('Invalid order_id', 404);
			}

		} else if (!empty($_GET['order_no'])) {

			$order = database::query(
				"select id from ". DB_PREFIX ."orders
				where no = '". database::input($_GET['order_no']) ."'
				limit 1;"
			)->fetch();

			if (!$order) {
				throw new Exception('Invalid order_no', 404);
			}
		}

		$order = new ent_order($order['id']);

		if (empty($order->data['id']) || !is_string($_GET['public_key'] ?? null) || (string)$order->data['public_key'] === '' || !hash_equals((string)$order->data['public_key'], $_GET['public_key'])) {
			throw new Exception('Invalid key', 401);
		}

		document::$layout = 'printable';
		document::$title[] = t('title_order', 'Order') .' '. $order->data['no'];

		$session_language = language::$selected['code'];
		language::set($order->data['language_code']);

		$_page = new ent_view('app://frontend/templates/'.settings::get('template').'/pages/printable_packing_slip.inc.php', [
			'text_direction' => language::$languages[$order->data['language_code']]['direction'] ?? 'ltr',
			'order' => $order->data,
			'max_first_page_items' => 15,
			'action_menu' => true,
			'items' => database::query(
				"select osi.stock_item_id, osi.name, osi.sku, osi.gtin, osi.taric, sum(oi.quantity * osi.quantity) as total_quantity
				from ". DB_PREFIX ."orders_stock_items osi
				left join ". DB_PREFIX ."orders_items oi on (oi.id = osi.item_id)
				left join ". DB_PREFIX ."orders o on (o.id = osi.order_id)
				where osi.order_id = ". (int)$order->data['id'] .";"
			)->fetch_all(),
		]);

		echo $_page->render();

		language::set($session_language);

	} catch (Exception $e) {

		http_response_code($e->getCode());
		include stream_app::resolve('app://frontend/pages/error_document.inc.php');
		return;
	}
