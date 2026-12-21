<?php

	header('X-Robots-Tag: noindex');

	try {

		$result = [
			'items' => [],
			'num_items' => cart::$total['items'],
			'total_value' => !empty(customer::$data['display_prices_including_tax']) ? cart::$total['subtotal']['value'] + cart::$total['subtotal']['tax'] : cart::$total['subtotal']['value'],
			'text_total' => t('title_total', 'Total'),
		];

		foreach (cart::$items as $key => $item) {

			// The SKU, the GTIN and the TARIC belong to the stock items of the line
			$stock_item = count($item['stock_items']) == 1 ? $item['stock_items'][0] : [];

			$result['items'][] = [
				'key' => $key,
				'product_id' => $item['product_id'],
				'stock_option_id' => $item['stock_option_id'],
				'userdata' => $item['userdata'],
				'link' => document::ilink('product', ['product_id' => $item['product_id']]),
				'image' => [
					'original' => document::href_rlink('storage://images/'. ($item['image'] ?  $item['image'] : 'no_image.svg')),
					'thumbnail' => document::href_rlink(f::image_thumbnail('storage://images/'. ($item['image'] ?  $item['image'] : 'no_image.svg'), 64, 0, 'product')),
					'thumbnail_2x' => document::href_rlink(f::image_thumbnail('storage://images/'. ($item['image'] ?  $item['image'] : 'no_image.svg'), 128, 0, 'product')),
				],
				'name' => $item['name'],
				'code' => $item['code'],
				'sku' => $stock_item['sku'] ?? '',
				'gtin' => $stock_item['gtin'] ?? '',
				'taric' => $stock_item['taric'] ?? '',
				'stock_items' => $item['stock_items'],
				'price' => !empty(customer::$data['display_prices_including_tax']) ? $item['final_price']['value'] + $item['final_price']['tax']: $item['final_price']['value'],
				'tax' => $item['final_price']['tax'],
				'tax_class_id' => $item['tax_class_id'],
				'quantity' => $item['quantity'],
				'quantity_unit' => $item['quantity_unit'],
			];
		}

		if (!empty(notices::$data['warnings'])) {
			$warnings = array_values(notices::$data['warnings']);
			$result['alert'] = array_shift($warnings);
		}

		if (!empty(notices::$data['errors'])) {
			$errors = array_values(notices::$data['errors']);
			$result['alert'] = array_shift($errors);
		}

		notices::reset();

	} catch (Exception $e) {
		http_response_code($e->getCode() ?: 500);
		$result = ['error' => $e->getMessage()];
	}

	ob_clean();
	header('Content-type: application/json; charset='. mb_http_output());
	echo f::format_json($result);
	exit;
