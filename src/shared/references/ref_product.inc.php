<?php

	class ref_product extends abs_reference_entity {

		protected $_language_codes;
		protected $_currency_codes;
		protected $_customer;

		function __construct(int $product_id, ?string $language_code=null, ?string $currency_code=null, ?array $customer=null) {

			if (!$language_code) {
				$language_code = language::$selected['code'];
			}

			if (!$currency_code) {
				$currency_code = currency::$selected['code'];
			}

			if (!$customer) {
				$customer = customer::$data;
			}

			$this->_data['id'] = (int)$product_id;

			$this->_language_codes = array_unique([
				$language_code,
				settings::get('default_language_code'),
				settings::get('store_language_code'),
			]);

			// Only active currencies can be converted, an unknown code breaks the price query
			$this->_currency_codes = array_values(array_unique(array_filter([
				$currency_code,
				settings::get('store_currency_code'),
			], fn($code) => isset(currency::$currencies[$code]))));

			if (!$this->_currency_codes) {
				$this->_currency_codes = array_keys(currency::$currencies);
			}

			$this->_customer = $customer;
		}

		protected function _load(string $field): void {

			switch ($field) {

				case 'also_purchased_products':

					$this->_data['also_purchased_products'] = database::query(
						"select oi.product_id, sum(oi.quantity) as num_purchases from ". DB_PREFIX ."orders_items oi
						left join ". DB_PREFIX ."products p on (p.id = oi.product_id)
						where p.status
						and (oi.product_id != 0 and oi.product_id != ". (int)$this->_data['id'] .")
						and order_id in (
							select order_id from ". DB_PREFIX ."orders_items
							where product_id = ". (int)$this->_data['id'] ."
						)
						group by oi.product_id
						order by num_purchases desc;"
					)->fetch_all(function($product) {
						return reference::product($product['product_id'], $this->_language_codes[0], $this->_currency_codes[0], $this->_customer);
					});

					break;

				case 'attributes':

					$this->_data['attributes'] = database::query(
						"select pa.id, ag.code, pa.group_id, pa.value_id, pa.custom_value, ag.name as group_name, av.name as value_name, pa.custom_value
						from ". DB_PREFIX ."products_attributes pa
						left join ". DB_PREFIX ."attribute_groups ag on (ag.id = pa.group_id)
						left join ". DB_PREFIX ."attribute_values av on (av.id = pa.value_id)
						where product_id = ". (int)$this->_data['id'] ."
						order by pa.priority, group_name, value_name, custom_value;"
					)->fetch_all(function($attribute){

						$attribute['group_name'] = json_decode((string)$attribute['group_name'], true) ?: [];
						$attribute['value_name'] = json_decode((string)$attribute['value_name'], true) ?: [];

						foreach ($this->_language_codes as $language_code) {
							if (!empty($attribute['group_name'][$language_code])) {
								$attribute['group_name'] = $attribute['group_name'][$language_code];
								break;
							}
						}
						foreach ($this->_language_codes as $language_code) {
							if (!empty($attribute['value_name'][$language_code])) {
								$attribute['value_name'] = $attribute['value_name'][$language_code];
								break;
							}
						}
					});

					break;

				case 'brand':

					$this->_data['brand'] = [];

					if ($this->_data['brand_id']) {

						$brand = reference::brand($this->brand_id, $this->_language_codes[0]);

						if ($brand->id && $brand->status) {
							$this->_data['brand'] = $brand;
						}
					}

					break;

			case 'campaign':

				// Fixed campaign price (existing behavior)
				$this->_data['campaign'] = database::query(
					"select *, min(
						coalesce(
							". implode(', ', f::array_each($this->_currency_codes, fn($currency_code) =>
								"if(json_value(price, '$.". database::input($currency_code) ."') != 0, json_value(price, '$.". database::input($currency_code) ."') * ". currency::$currencies[$currency_code]['value'] .", null)"
							)) ."
						)
					) as price
					from ". DB_PREFIX ."products_prices
					where product_id = ". (int)$this->_data['id'] ."
					and campaign_id in (
						select id from ". DB_PREFIX ."campaigns
						where status
						and discount_mode = 'fixed'
						and (valid_from is null or valid_from <= '". date('Y-m-d H:i:s') ."')
						and (valid_to is null or valid_to >= '". date('Y-m-d H:i:s') ."')
					)
					". (!empty($this->_customer_group_id) ? "and (customer_group_id is null or customer_group_id = ". (int)$this->_customer_group_id .")" : "") ."
					". (!empty(customer::$data['country_code']) ? "and (geo_zone_id is null or geo_zone_id in (
						select geo_zone_id from ". DB_PREFIX ."zones_to_geo_zones
						where country_code = '". database::input(customer::$data['country_code']) ."'
						and (zone_code = '' or zone_code is null or zone_code = '". database::input(customer::$data['zone_code']) ."')
					))" : "") ."

					group by product_id
					limit 1;"
				)->fetch();

				// Scope campaign percentage (category/brand)
				$scope_discount = database::query(
					"select max(c.discount_percent) as discount_percent
					from ". DB_PREFIX ."campaigns c
					join ". DB_PREFIX ."campaigns_scopes cs on (cs.campaign_id = c.id)
					where c.status
					and c.discount_mode = 'percentage'
					and c.discount_percent > 0
					and (c.valid_from is null or c.valid_from <= '". date('Y-m-d H:i:s') ."')
					and (c.valid_to is null or c.valid_to >= '". date('Y-m-d H:i:s') ."')
					and (
						(cs.scope_type = 'category' and cs.scope_id in (
							select category_id from ". DB_PREFIX ."products_to_categories
							where product_id = ". (int)$this->_data['id'] ."
						))
						or (cs.scope_type = 'brand' and cs.scope_id = ". (int)$this->_data['brand_id'] .")
					)
					limit 1;"
				)->fetch('discount_percent');

				if ($scope_discount > 0) {
					$this->_data['campaign']['scope_discount_percent'] = (float)$scope_discount;
				}

				break;

			case 'categories':

					$this->_data['categories'] = [];

					database::query(
						"select id, name
						from ". DB_PREFIX ."categories
						where id in (
							select category_id from ". DB_PREFIX ."products_to_categories
							where product_id = ". (int)$this->_data['id'] ."
						);"
					)->each(function($category) {

						$category['name'] = json_decode((string)$category['name'], true) ?: [];

						foreach ($this->_language_codes as $language_code) {
							if (!empty($category['name'][$language_code])) {
								$category['name'] = $category['name'][$language_code];
								break;
							}
						}

						return $this->_data['categories'][$category['id']] = $category['name'];
					});

					break;

				case 'default_category':

					$this->_data['default_category'] = 0;

					if (empty($this->default_category_id)) return;

					$this->_data['default_category'] = reference::category($this->default_category_id, $this->_language_codes[0]);

					break;

				case 'delivery_status':

					$this->_data['delivery_status'] = database::query(
						"select * from ". DB_PREFIX ."delivery_statuses
						where id = ". (int)$this->_data['delivery_status_id'] ."
						limit 1;"
					)->fetch(function($status){

						foreach ([
							'name',
							'description',
						] as $field) {
							$status[$field] = json_decode((string)$status[$field], true) ?: [];
							foreach ($this->_language_codes as $language_code) {
								if (!empty($status[$field][$language_code])) {
									$status[$field] = $status[$field][$language_code];
									break;
								}
							}
						}

						return $status;
					});

					break;

				case 'final_price':
				case 'regular_price':

					$sql_column_price = "coalesce(". implode(", ", f::array_each(currency::$currencies, fn($currency) =>
						"if(json_value(price, '$.". database::input($currency['code']) ."') != 0, json_value(price, '$.". database::input($currency['code']) ."') * ". $currency['value'] .", null)"
					)) . ")";

					$prices = database::query(
						"select
							min($sql_column_price) / min_quantity as final_price,
							max($sql_column_price) / min_quantity as regular_price
							from ". DB_PREFIX ."products_prices
						where product_id = '". database::input($this->_data['id']) ."'
						". (!empty($this->_customer['group_id']) ? "and (customer_group_id is null or customer_group_id = ". (int)$this->_customer['group_id'] .")" : "") ."
						". (!empty($this->_customer['country_code']) ? "and (geo_zone_id is null or geo_zone_id in (
							select geo_zone_id from ". DB_PREFIX ."zones_to_geo_zones
							where country_code = '". database::input($this->_customer['country_code']) ."'
							and (zone_code = '' or zone_code is null or zone_code = '". database::input($this->_customer['zone_code'] ?? '') ."')
						))" : "") ."
						and (campaign_id is null or campaign_id in (
							select id from ". DB_PREFIX ."campaigns
							where valid_from <= '". date('Y-m-d H:i:s') ."'
							and valid_to >= '". date('Y-m-d H:i:s') ."'
						))
						and min_quantity = 1
						group by product_id;"
					)->fetch();

					if ($prices) {
						$this->_data['final_price'] = $prices['final_price'];
						$this->_data['regular_price'] = $prices['regular_price'];
					} else {
						$this->_data['final_price'] = $this->_data['regular_price'] = null;
					}

					// Campaign Scope Percentage Discount (highest active wins)
					if (!empty($this->campaign['scope_discount_percent'])) {
						$scope_price = round($this->_data['final_price'] * (1 - $this->campaign['scope_discount_percent'] / 100), 4);
						if ($scope_price < $this->_data['final_price']) {
							$this->_data['final_price'] = $scope_price;
						}
					}

					break;

				case 'images':

					$this->_data['images'] = database::query(
						"select * from ". DB_PREFIX ."products_images
						where product_id = ". (int)$this->_data['id'] ."
						order by priority asc, id asc;"
					)->fetch_all('filename');

					break;

				case 'customizations':

					$this->_data['customizations'] = [];

					database::query(
						"select pc.*, ag.name as group_name
						from ". DB_PREFIX ."products_customizations pc
						left join ". DB_PREFIX ."attribute_groups ag on (ag.id = pc.group_id)
						where product_id = ". (int)$this->_data['id'] ."
						order by priority;"
					)->fetch_all(function($customization){

						// Group
						$customization['group_name'] = json_decode((string)$customization['group_name'], true) ?: [];
						foreach ($this->_language_codes as $language_code) {
							if (!empty($customization['group_name'][$language_code])) {
								$customization['group_name'] = $customization['group_name'][$language_code];
								break;
							}
						}

						// The group name is used as the name of the form field
						$customization['name'] = is_string($customization['group_name']) ? $customization['group_name'] : '';

						// Values
						$customization['values'] = [];

						database::query(
							"select pcv.*, av.name
							from ". DB_PREFIX ."products_customizations_values pcv
							left join ". DB_PREFIX ."attribute_values av on (av.id = pcv.value_id)
							where pcv.product_id = ". (int)$this->_data['id'] ."
							and pcv.group_id = ". (int)$customization['group_id'] ."
							order by pcv.priority;"
						)->each(function($value) use (&$customization) {

							if (!empty($value['value_id'])) {

								$value['name'] = json_decode((string)$value['name'], true) ?: [];

								foreach ($this->_language_codes as $language_code) {
									if (!empty($value['name'][$language_code])) {
										$value['name'] = $value['name'][$language_code];
										break;
									}
								}

							} else {
								$value['name'] = $value['custom_value'];
							}

							// Price Adjust
							$price_adjustment = 0;
							$value['price_adjustment'] = json_decode((string)$value['price_adjustment'], true);

							foreach ($this->_currency_codes as $currency_code) {

								if (!isset($value['price_adjustment'][$currency_code]) || $value['price_adjustment'][$currency_code] == 0) {
									continue;
								}

								switch ($value['price_modifier']) {
									case '+':
										$price_adjustment = currency::convert($value['price_adjustment'][$currency_code], $currency_code, settings::get('store_currency_code'));
										break;

									case '%':
										$price_adjustment = $this->regular_price * currency::convert($value['price_adjustment'][$currency_code], $currency_code, settings::get('store_currency_code')) / 100;
										break;

									case '*':
										$price_adjustment = $this->regular_price * currency::convert($value['price_adjustment'][$currency_code], $currency_code, settings::get('store_currency_code'));
										break;

									case '=':
										$price_adjustment = currency::convert($value['price_adjustment'][$currency_code], $currency_code, settings::get('store_currency_code')) - $this->regular_price;
										break;

									default:
										trigger_error('Unknown price modifier for customization', E_USER_WARNING);
										break 2;
								}

								if ($price_adjustment) {
									break;
								}
							}

							// The surcharge follows the campaign discount
							if ($price_adjustment && !empty($this->campaign['price']) && $this->regular_price > 0) {
								$price_adjustment = $price_adjustment * $this->campaign['price'] / $this->regular_price;
							}

							// The computed amount replaces the price adjustment per currency
							$value['price_adjustment'] = $price_adjustment;

							// The values are keyed by their id, so the surcharge of the selected value is used
							$customization['values'][$value['id']] = $value;
						});

						if ($customization['sort'] == 'alphabetical') {
							uasort($customization['values'], function($a, $b){
								if ($a['name'] == $b['name']) return 0;
								return ($a['name'] < $b['name']) ? -1 : 1;
							});
						}

						$this->_data['customizations'][$customization['group_id']] = $customization;
					});

					break;

				case 'parents':

					$this->_data['parents'] = database::query(
						"select category_id from ". DB_PREFIX ."products_to_categories
						where product_id = ". (int)$this->_data['id'] .";"
					)->fetch_all(function($row) {
						return reference::category($row['category_id'], $this->_language_codes[0]);
					});


					break;

				case 'total_quantity':
				case 'num_stock_options':

					$this->_data['total_quantity'] = null;
					$this->_data['num_stock_options'] = null;

					$stock_options = database::query(
						"select count(pso.id) as num_stock_options, sum(si.quantity) as total_quantity
						from ". DB_PREFIX ."products_stock_options pso
						left join ". DB_PREFIX ."stock_items si on (si.id = pso.stock_item_id)
						where pso.product_id = ". (int)$this->_data['id'] ."
						group by pso.product_id;"
					)->fetch();

					$this->_data['num_stock_options'] = $stock_options['num_stock_options'] ?: 0;

					if ($stock_options['num_stock_options']) {
						$this->_data['total_quantity'] = $stock_options['total_quantity'];
					} else {
						$this->_data['total_quantity'] = 0;
					}

					break;

				case 'quantity_available':
				case 'quantity_reserved':

					$this->_data['quantity_available'] = null;

					$this->_data['quantity_reserved'] = database::query(
						"select sum(oi.quantity) as quantity_reserved
						from ". DB_PREFIX ."orders_items oi
						left join ". DB_PREFIX ."orders o on (o.id = oi.order_id)
						where oi.product_id = '". database::input($this->_data['id']) ."'
						and o.order_status_id in (
							select id from ". DB_PREFIX ."order_statuses
							where stock_action = 'reserve'
						);"
					)->fetch('quantity_reserved');

					if (!$this->stock_options) {
						break;
					}

					if ($this->stock_option_type == 'variants') {
						$this->_data['quantity_available'] = array_sum(array_column($this->stock_options, 'quantity_available'));
					}

					if ($this->stock_option_type == 'bundle') {
						$this->_data['quantity_available'] = min(array_column($this->stock_options, 'quantity_available'));
					}

					if ($this->_data['quantity_available'] < 0) {
						$this->_data['quantity_available'] = 0;
					}

					break;

				case 'quantity_prices':

					$this->_data['quantity_prices'] = database::query(
						"select min_quantity,
							min(coalesce(
								". implode(', ', f::array_each($this->_currency_codes, fn($currency_code) =>
									"if(json_value(price, '$.". database::input($currency_code) ."') != 0, json_value(price, '$.". database::input($currency_code) ."') * ". currency::$currencies[$currency_code]['value'] .", null)"
								)) ."
							)) as regular_price,
							max(coalesce(
								". implode(', ', f::array_each($this->_currency_codes, fn($currency_code) =>
									"if(json_value(price, '$.". database::input($currency_code) ."') != 0, json_value(price, '$.". database::input($currency_code) ."') * ". currency::$currencies[$currency_code]['value'] .", null)"
								)) ."
							)) as final_price
						from ". DB_PREFIX ."products_prices
						where product_id = ". (int)$this->_data['id'] ."
						and min_quantity > 1
						and (customer_group_id is null or customer_group_id = ". (int)$this->_customer['group_id'] .")
						and (geo_zone_id is null or geo_zone_id in (
							select geo_zone_id from ". DB_PREFIX ."zones_to_geo_zones
							where country_code = '". database::input($this->_customer['country_code']) ."'
							and (zone_code = '' or zone_code is null or zone_code = '". database::input($this->_customer['zone_code'] ?? '') ."')
						))
						and (campaign_id is null or campaign_id in (
							select id from ". DB_PREFIX ."campaigns
							where (valid_from is null or valid_from <= '". date('Y-m-d H:i:s') ."')
							and (valid_to is null or valid_to >= '". date('Y-m-d H:i:s') ."')
						))
						group by min_quantity
						order by min_quantity asc;"
					)->fetch_all();

					foreach ($this->_data['quantity_prices'] as $i => $quantity_price) {

						$final_price = $quantity_price['final_price'];

						// A tier price cannot be higher than the product price
						if ($this->final_price <= $final_price) {
							$final_price = $this->final_price;
						}

						// A tier price cannot be higher than the price of the previous tier
						if (isset($last_final_price) && $final_price >= $last_final_price) {
							$final_price = $last_final_price;
						}

						$this->_data['quantity_prices'][$i]['final_price'] = $final_price;
						$this->_data['quantity_prices'][$i]['tax'] = tax::get_tax($final_price, $this->tax_class_id);

						$last_final_price = $final_price;
					}

					break;

				case 'quantity_unit':

					$this->_data['quantity_unit'] = database::query(
						"select id, decimals, separate,
							json_value(name, '$.".database::input(language::$selected['code'])."') as name,
							json_value(description, '$.".database::input(language::$selected['code'])."') as description
						from ". DB_PREFIX ."quantity_units
						where id = ". (int)$this->quantity_unit_id ."
						limit 1;"
					)->fetch();

					break;

				case 'stock_items': // For bundles

					$this->_data['stock_items'] = [];

					if ($this->stock_option_type != 'bundle') {
						break;
					}

					$this->_data['stock_items'] = database::query(
						"select si.*, ifnull(oi.quantity_reserved, 0) as quantity_reserved, si.quantity - ifnull(oi.quantity_reserved, 0) as quantity_available,
						json_value(si.name, '$.". database::input(language::$selected['code']) ."') as name
						from ". DB_PREFIX ."stock_items si

						left join (
							select oi.product_id, osi.stock_item_id, sum(oi.quantity * osi.quantity) as quantity_reserved
							from ". DB_PREFIX ."orders_stock_items osi
							left join ". DB_PREFIX ."orders_items oi on (oi.id = osi.item_id and osi.order_id = oi.order_id)
							where oi.order_id in (
								select id from ". DB_PREFIX ."orders
								where order_status_id in (
									select id from ". DB_PREFIX ."order_statuses
									where stock_action = 'reserve'
								)
							)
							group by oi.product_id, osi.stock_item_id
						) oi on (oi.product_id = ". (int)$this->_data['id'] ." and oi.stock_item_id = si.id)

						where si.id in (
							select pso.stock_item_id from ". DB_PREFIX ."products_stock_options pso
							where pso.product_id = ". (int)$this->_data['id'] ."
						)
						order by si.name;"
					)->fetch_all();

					break;

				case 'stock_options': // For variants

					$this->_data['stock_options'] = [];

					if ($this->stock_option_type != 'variants') {
						break;
					}

					$this->_data['stock_options'] = database::query(
						"select si.*, pso.*,
							json_value(si.name, '$.".database::input(language::$selected['code'])."') as name,
							ifnull(ol.quantity_reserved, 0) as quantity_reserved,
							si.quantity - ifnull(ol.quantity_reserved, 0) as quantity_available

						from ". DB_PREFIX ."products_stock_options pso

						left join ". DB_PREFIX ."stock_items si on (si.id = pso.stock_item_id)

						left join (
							select oi.product_id, oi.stock_option_id, sum(oi.quantity * osi.quantity) as quantity_reserved
							from ". DB_PREFIX ."orders_stock_items osi
							left join ". DB_PREFIX ."orders_items oi on (oi.id = osi.item_id and osi.order_id = oi.order_id)
							where osi.order_id in (
								select id from ". DB_PREFIX ."orders
								where order_status_id in (
									select id from ". DB_PREFIX ."order_statuses
									where stock_action = 'reserve'
								)
							)
							group by oi.product_id, oi.stock_option_id
						) ol on (ol.product_id = pso.product_id and ol.stock_option_id = pso.id)

						where pso.product_id = ". (int)$this->_data['id'] ."
						order by pso.priority asc;"
					)->fetch_all();

					break;

				case 'supplier':

					$this->_data['supplier'] = null;

					if ($this->supplier_id) {
						$this->_data['supplier'] = reference::supplier($this->supplier_id);
					}

					break;

				case 'sold_out_status':

					$this->_data['sold_out_status'] = database::query(
						"select id, orderable,
							json_value(name, '$.".database::input(language::$selected['code'])."') as name,
							json_value(description, '$.".database::input(language::$selected['code'])."') as description
						from ". DB_PREFIX ."sold_out_statuses
						where id = ". (int)$this->sold_out_status_id ."
						limit 1;"
					)->fetch();

					break;

				case 'tax':

					$this->_data['tax'] = tax::get_tax($this->final_price, $this->tax_class_id);

					break;

				default:

					$product = database::query(
						"select * from ". DB_PREFIX ."products
						where id = ". (int)$this->_data['id'] ."
						limit 1;"
					)->fetch(function($product){

						foreach ([
							'name',
							'short_description',
							'description',
							'technical_data',
							'head_title',
							'meta_description',
							'tags',
							'synonyms',
						] as $field) {

							$product[$field] = json_decode((string)$product[$field], true) ?: [];

							foreach ($this->_language_codes as $language_code) {
								if (!empty($product[$field][$language_code])) {
									$product[$field] = $product[$field][$language_code];
									continue 2;
								}
							}

							$product[$field] = '';
						}

						if ($product['autofill_technical_data']) {

							$product['technical_data'] = '';

							foreach ($this->attributes as $attribute) {
								$product['technical_data'] .= $attribute['group_name'] .': '. $attribute['value_name'] . PHP_EOL;
							}

							$product['technical_data'] = rtrim($product['technical_data']);
						}

						$product['synonyms'] = preg_split('#\s*,\s*#', (string)$product['synonyms'], -1, PREG_SPLIT_NO_EMPTY);
						$product['tags'] = preg_split('#\s*,\s*#', (string)$product['tags'], -1, PREG_SPLIT_NO_EMPTY);

						return $product;
					});

					if (!$product) {
						$product = [];
						foreach (database::schema('products') as $field) {
							$product[$field['Field']] = database::create_variable($field);
						}
					}

					foreach ($product as $key => $value) {
						$this->_data[$key] = $value;
					}

					break;
			}
		}

		public function calculate_price($parameters=[]) {

			try {

				$price_extras = 0;

				if (empty($parameters['quantity'])) {
					$parameters['quantity'] = 1;
				}

				// Cleanup userdata
				if (!empty($parameters['userdata'])) {

					if (!is_array($parameters['userdata'])) {
						throw new Exception('Invalid userdata');
					}

					$array_filter_recursive = function($array) use (&$array_filter_recursive) {

						foreach ($array as $i => $value) {
							if (is_array($value)) $array[$i] = $array_filter_recursive($value);
						}

						return array_filter($array, function($v) {
							if (is_array($v)) return !empty($v);
							return strlen(trim($v));
						});
					};

					$parameters['userdata'] = $array_filter_recursive($parameters['userdata']);
				}

				// Validate userdata
				if (!empty($parameters['userdata'])) {

					// Build customizations structure
					foreach ($this->customizations as $customization) {

						// Check group
						$possible_groups = array_filter(array_unique(reference::attribute_group($customization['group_id'])->name));
						$matched_groups = array_intersect(array_keys($parameters['userdata']), $possible_groups);
						$matched_group = array_shift($matched_groups);

						if (empty($matched_group) && empty($customization['required'])) {
							continue;
						}

						if (empty($parameters['userdata'][$matched_group]) && !empty($option['required'])) {
							throw new Exception(t('error_set_product_customizations', 'Please set your product customizations'));
						}

						// Check values
						switch ($customization['function']) {

							case 'checkbox':

								$selected_values = preg_split('#\s*,\s*#', $parameters['userdata'][$matched_group], -1, PREG_SPLIT_NO_EMPTY);

								$matched_values = [];
								foreach ($customization['values'] as $value) {

									$possible_values = array_unique(
										array_merge(
											[$value['name']],
											!empty(reference::attribute_group($customization['group_id'])->values[$value['value_id']]) ? array_filter(array_values(reference::attribute_group($customization['group_id'])->values[$value['value_id']]['name']), 'strlen') : []
										)
									);

									if (empty($customization['required'])) {
										array_unshift($possible_values, '');
									}

									if ($matched_value = array_intersect($selected_values, $possible_values)) {
										$matched_values[] = $matched_value;
										$price_extras += $value['price_adjustment'];
										$found_match = true;
									}
								}

								if (empty($found_match)) {
									throw new Exception(strtr(t('error_must_select_valid_customization_for_group', 'You must select a valid customization for {group}'), [
										'{group}' => $matched_group
									]));
								}

								break;

							case 'radio':
							case 'select':

								foreach ($customization['values'] as $value) {

									$possible_values = array_unique(
										array_merge(
											[$value['name']],
											!empty(reference::attribute_group($customization['group_id'])->values[$value['value_id']]) ? array_filter(array_values(reference::attribute_group($customization['group_id'])->values[$value['value_id']]['name']), 'strlen') : []
										)
									);

									if (empty($customization['required'])) {
										array_unshift($possible_values, '');
									}

									if ($matched_value = array_intersect([$parameters['userdata'][$matched_group]], $possible_values)) {
										$matched_value = array_shift($matched_value);
										$price_extras += $value['price_adjustment'];
										$found_match = true;
										break;
									}
								}

								if (empty($found_match)) {
									throw new Exception(strtr(t('error_must_select_valid_customization_for_group', 'You must select a valid customization for {group}'), [
										'{group}' => $matched_group
									]));
								}

								break;

							case 'text':
							case 'textarea':

								$matched_value = $parameters['userdata'][$matched_group];

								if (empty($matched_value) && !empty($customization['required'])) {
									throw new Exception(strtr(t('error_must_provide_valid_input_for_group', 'You must provide a valid input for {group}'), [
										'{group}' => $matched_group
									]));
								}

								break;
						}
					}
				}

				$price = $this->final_price + $price_extras;

				return $price;

			} catch (Exception $e) {
				return false;
			}
		}
	}
