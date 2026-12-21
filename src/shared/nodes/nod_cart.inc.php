<?php

	class cart {

		public static $data = [];
		public static $items = [];
		public static $total = [];

		public static function init(): void {

			if (!isset(session::$data['cart']) || !is_array(session::$data['cart'])) {
				session::$data['cart'] = [
					'uid' => null,
				];
			}

			self::$data = &session::$data['cart'];

			// Reuse an existing cart uid if possible
			if (empty(self::$data['uid'])) {
				if (!empty($_COOKIE['cart']['uid'])) {
					self::$data['uid'] = $_COOKIE['cart']['uid'];
				} else {
					self::$data['uid'] = uniqid();
				}
			}

			// Update cart cookie
			if (!isset($_COOKIE['cart']['uid']) || $_COOKIE['cart']['uid'] != self::$data['uid']) {
				if (!empty($_COOKIE['cookies_accepted']) || !settings::get('cookie_policy')) {
					header('Set-Cookie: cart[uid]='. self::$data['uid'] .'; Path='. WS_DIR_APP .'; Expires='. gmdate('r', strtotime('+3 months')) .'; SameSite=Lax', false);
				}
			}

			database::query(
				"delete from ". DB_PREFIX ."cart_items
				where created_at < '". date('Y-m-d H:i:s', strtotime('-3 months')) ."';"
			);

			// Load items
			self::load();

			// Event handler for adding product to cart
			if (!empty($_POST['add_cart_product'])) {

				$userdata = $_POST['userdata'] ?? [];

				if ($userdata) {
					foreach (array_keys($userdata) as $key) {
						if (empty($userdata[$key])) {
							unset($userdata[$key]);
							continue;
						}

						if (is_array($userdata[$key])) {
							$userdata[$key] = implode(', ', $userdata[$key]);
						}
					}
				}

				self::add_product($_POST['product_id'] ?? null, $_POST['stock_option_id'] ?? null, $userdata, $_POST['quantity'] ?? 1);

				customer::log([
					'type' => 'add_cart_item',
					'description' => 'User added an item to cart',
					'data' => [
						'product_id' => $_POST['product_id'],
						'stock_option_id' => $_POST['stock_option_id'] ?? null,
						'quantity' => $_POST['quantity'] ?? 1,
						'userdata' => $userdata ?? [],
					],
					'expires_at' => strtotime('+6 months'),
				]);

				reload();
				exit;
			}

			// Event handler for removing product from cart
			if (!empty($_POST['remove_cart_item'])) {

				$item_key = $_POST['remove_cart_item'];

				if (isset(self::$items[$item_key])) {

					customer::log([
						'type' => 'remove_cart_item',
						'description' => 'User removed an item from cart',
						'data' => [
							'product_id' => cart::$items[$item_key]['product_id'],
							'stock_option_id' => cart::$items[$item_key]['stock_option_id'],
							'quantity' => cart::$items[$item_key]['quantity'],
							'userdata' => cart::$items[$item_key]['userdata'],
						],
						'expires_at' => strtotime('+6 months'),
					]);

					self::remove($item_key);
				}

				reload();
				exit;
			}

			// Event handler for updating product in cart
			if (!empty($_POST['update_cart_item'])) {
				self::update($_POST['update_cart_item'], $_POST['item'][$_POST['update_cart_item']]['quantity'] ?? 1);
				reload();
				exit;
			}

			// Event handler for clearing all cart items
			if (!empty($_POST['clear_cart_items'])) {
				self::clear();
				reload();
				exit;
			}
		}

		## Node specific methods

		public static function reset(): void {

			self::$items = [];

			self::_calculate_total();
		}

		public static function clear(): void {

			self::reset();

			database::query(
				"delete from ". DB_PREFIX ."cart_items
				where cart_uid = '". database::input(self::$data['uid']) ."';"
			);
		}

		public static function load(): void {

			self::reset();

			if (customer::check_login()) {
				database::query(
					"update ". DB_PREFIX ."cart_items
					set cart_uid = '". database::input(self::$data['uid']) ."',
						customer_id = ". (int)customer::$data['id'] ."
					where (
						cart_uid = '". database::input(self::$data['uid']) ."'
						or customer_id = ". (int)customer::$data['id'] ."
					);"
				);
			}

			database::query(
				"select * from ". DB_PREFIX ."cart_items
				where cart_uid = '". database::input(self::$data['uid']) ."';"
			)->each(function($item){

				// Remove duplicate cart item if present
				if (!empty(self::$items[$item['key']])) {
					database::query(
						"delete from ". DB_PREFIX ."cart_items
						where cart_uid = '". database::input(self::$data['uid']) ."'
						and id = ". (int)$item['id'] ."
						limit 1;"
					);
				}

				$item['userdata'] = json_decode($item['userdata'], true);

				self::add_product($item['product_id'], $item['stock_option_id'], $item['userdata'], $item['quantity'], true, $item['key']);

				if (isset(self::$items[$item['key']])) {
					self::$items[$item['key']]['id'] = $item['id'];
				}
			});
		}

		public static function add_product(int $product_id, ?int $stock_option_id=null, array|null $userdata=[], float $quantity=1, bool $force=false, ?string $item_key=null): bool {

			$product = reference::product($product_id, language::$selected['code'], currency::$selected['code'], customer::$data);
			$quantity = round((float)$quantity, $product->quantity_unit ? (int)$product->quantity_unit['decimals'] : 0, PHP_ROUND_HALF_UP);

			// Set item key
			if (!$item_key) {
				if (!empty($product->quantity_unit['separate'])) {
					$item_key = uniqid();
				} else {
					$item_key = crc32(f::format_json([$product->id, $stock_option_id, $userdata], false));
				}
			}

			$item = [
				'id' => null,
				'product_id' => (int)$product->id,
				'stock_option_id' => $stock_option_id ? (int)$stock_option_id : null,
				'stock_items' => [],
				'userdata' => $userdata,
				'image' => $product->default_image,
				'name' => $product->name,
				'code' => $product->code,
				'regular_price' => [ // Will be recalculated further down
					'display_value' => !empty(customer::$data['display_prices_including_tax']) ? currency::format((float)$product->regular_price + $product->tax, false, currency::$selected['code'], false) : currency::format($product->regular_price, false, currency::$selected['code'], false),
					'value' => $product->regular_price,
					'tax' => $product->tax,
				],
				'final_price' => [ // Will be recalculated further down
					'display_value' => !empty(customer::$data['display_prices_including_tax']) ? currency::format((float)$product->final_price + $product->tax, false, currency::$selected['code'], false) : currency::format($product->final_price, false, currency::$selected['code'], false),
					'value' => $product->final_price,
					'tax' => $product->tax,
				],
				'discount' => [
					'display_value' => !empty(customer::$data['display_prices_including_tax']) ? currency::format((float)$product->regular_price + $product->tax - ($product->final_price + $product->tax), false, currency::$selected['code'], false) : currency::format($product->regular_price - $product->final_price, false, currency::$selected['code'], false),
					'value' => $product->regular_price - $product->final_price,
					'tax' => tax::get_tax($product->regular_price - $product->final_price, $product->tax_class_id),
				],
				'tax_class_id' => $product->tax_class_id,
				'quantity' => $quantity,
				'quantity_min' => $product->quantity_min ?: '0',
				'quantity_max' => ($product->quantity_max > 0) ? $product->quantity_max : null,
				'quantity_step' => ($product->quantity_step > 0) ? $product->quantity_step : null,
				'quantity_unit' => [
					'id' => $product->quantity_unit ? $product->quantity_unit['id'] : '',
					'name' => $product->quantity_unit ? $product->quantity_unit['name'] : '',
					'decimals' => $product->quantity_unit ? $product->quantity_unit['decimals'] : '',
					'separate' => $product->quantity_unit ? $product->quantity_unit['separate'] : '',
				],
				'error' => '',
			];

			if ($product->stock_option_type == 'bundle') {
				foreach ($product->stock_items as $stock_item) {
					$item['stock_items'][] = [
						'stock_item_id' => $stock_item['id'],
						'name' => $stock_item['name'],
						'quantity' => $stock_item['quantity'],
						'sku' => $stock_item['sku'],
						'mpn' => $stock_item['mpn'],
						'gtin' => $stock_item['gtin'],
						'taric' => $stock_item['taric'],
						'weight' => $stock_item['weight'],
						'weight_unit' => $stock_item['weight_unit'],
						'length' => $stock_item['length'],
						'width' => $stock_item['width'],
						'height' => $stock_item['height'],
						'length_unit' => $stock_item['length_unit'],
					];
				}
			} else if ($product->stock_options) {
				foreach ($product->stock_options as $option) {
					if ($option['id'] == $stock_option_id) {
						$item['stock_items'][] = [
							'stock_item_id' => $option['stock_item_id'],
							'name' => $option['name'],
							'quantity' => 1,
							'sku' => $option['sku'],
							'mpn' => $option['mpn'],
							'gtin' => $option['gtin'],
							'taric' => $option['taric'],
							'weight' => $option['weight'],
							'weight_unit' => $option['weight_unit'],
							'length' => $option['length'],
							'width' => $option['width'],
							'height' => $option['height'],
							'length_unit' => $option['length_unit'],
						];

						break;
					}
				}
			}

			try {

				if (!$product->id) {
					throw new Exception(t('error_item_not_a_valid_product', 'The item is not a valid product'));
				}

				if (!$product->status) {
					throw new Exception(t('error_product_currently_not_available_for_purchase', 'The product is currently not available for purchase'));
				}

				if ($product->valid_from && $product->valid_from > date('Y-m-d H:i:s')) {
					throw new Exception(strtr(t('error_product_cannot_be_purchased_until_date', 'The product cannot be purchased until {date}'), [
						'{date}' => f::datetime_format('date', $product->valid_from)
					]));
				}

				if ($product->valid_to && $product->valid_to < date('Y-m-d H:i:s')) {
					throw new Exception(strtr(t('error_product_can_no_longer_be_purchased', 'The product can no longer be purchased as of {date}'), [
						'{date}' => f::datetime_format('date', $product->valid_to)
					]));
				}

				if ($stock_option_id && !in_array($stock_option_id, array_column($product->stock_options, 'id'))) {
					throw new Exception(t('error_invalid_stock_option', 'Invalid stock option'));
				}

				if ($quantity <= 0) {
					throw new Exception(t('error_invalid_item_quantity', 'Invalid item quantity'));
				}

				if ($product->quantity_min > 0 && $quantity < $product->quantity_min) {
					throw new Exception(strtr(t('error_must_purchase_min_items', 'You must purchase a minimum of {n} for this item'), [
						'{n}' => (float)$product->quantity_min
					]));
				}

				if ($product->quantity_max > 0 && $quantity > $product->quantity_max) {
					throw new Exception(strtr(t('error_cannot_purchase_more_than_max_items', 'You cannot purchase more than {n} of this item'), [
						'{n}' => (float)$product->quantity_max
					]));
				}

				if ($product->quantity_step > 0 && ($quantity % $product->quantity_step) != 0) {
					throw new Exception(strtr(t('error_can_only_purchase_sets_for_item', 'You can only purchase sets by {n} for this item'), [
						'{n}' => (float)$product->quantity_step
					]));
				}

				// The available quantity lives on the stock items, not on the product
				$sold_out_status = $product->sold_out_status ?: [];

				// A chosen stock option has its own availability, the product total would hide a sold out variant
				$quantity_available = $product->quantity_available;

				if ($stock_option_id) {
					foreach ($product->stock_options as $option) {
						if ($option['id'] == $stock_option_id) {
							$quantity_available = max(0, (float)$option['quantity_available']);
							break;
						}
					}
				}

				if ($quantity_available !== null && empty($sold_out_status['orderable'])) {
					if (($quantity_available - $quantity - (isset(self::$items[$item_key]) ? self::$items[$item_key]['quantity'] : 0)) < 0) {
						throw new Exception(strtr(t('error_only_n_remaining_products_available_for_purchase', 'There are only {n} remaining products available for purchase'), [
							'{n}' => round((float)$quantity_available, isset($product->quantity_unit['decimals']) ? (int)$product->quantity_unit['decimals'] : 0)
						]));
					}
				}

				$calculated_price = $product->calculate_price([
					'quantity' => $quantity,
					'stock_option_id' => $stock_option_id,
					'userdata' => $userdata,
				]);

				if ($calculated_price === false) {
					throw new Exception(t('error_price_not_available_or_determined', 'Price is not yet available or could not be determined'));
				}

				$item['final_price'] = [
					'display_value' => tax::get_price($calculated_price, $product->tax_class_id, customer::$data['display_prices_including_tax']),
					'value' => $calculated_price,
					'tax' => tax::get_tax($calculated_price, $product->tax_class_id),
				];

				$item['discount'] = [
					'display_value' => tax::get_price($product->regular_price - $calculated_price, $product->tax_class_id, customer::$data['display_prices_including_tax']),
					'value' => $product->regular_price - $calculated_price,
					'tax' => tax::get_tax($product->regular_price - $calculated_price, $product->tax_class_id),
				];

				// Set image from stock option
				if ($stock_option_id) {
					$stock_option_images = array_column($product->stock_options, 'image', 'id');
					if (!empty($stock_option_images[$stock_option_id])) {
						$item['image'] = $stock_option_images[$stock_option_id];
					}
				}

			} catch(Exception $e) {

				$item['error'] = $e->getMessage();

				if (!$force) {
					notices::add('errors', $e->getMessage());
					return false;
				}
			}

			// Round amounts (Gets rid of hidden decimals)
			foreach (['display_value', 'value', 'tax'] as $field) {
				$item['regular_price'][$field] = currency::round($item['regular_price'][$field], currency::$selected['code']);
				$item['final_price'][$field] = currency::round($item['final_price'][$field], currency::$selected['code']);
				$item['discount'][$field] = currency::round($item['discount'][$field], currency::$selected['code']);
			}

			// Add new item or append to existing
			if (isset(self::$items[$item_key])) {
				self::$items[$item_key]['quantity'] += $quantity;
			} else {
				self::$items[$item_key] = $item;
			}

			if (!empty(self::$items[$item_key]['id'])) {

				database::query(
					"update ". DB_PREFIX ."cart_items
					set quantity = ". (float)self::$items[$item_key]['quantity'] .",
						updated_at = '". date('Y-m-d H:i:s') ."'
					where cart_uid = '". database::input(self::$data['uid']) ."'
					and `key` = '". database::input($item_key) ."'
					limit 1;"
				);

			} else {

				if (!$force) {

					database::insert('cart_items', [
						'customer_id' => customer::$data['id'] ? (int)customer::$data['id'] : null,
						'cart_uid' => self::$data['uid'],
						'key' => $item_key,
						'product_id' => $item['product_id'] ? (int)$item['product_id'] : null,
						'stock_option_id' => $item['stock_option_id'] ? (int)$item['stock_option_id'] : null,
						'userdata' => f::format_json($item['userdata']),
						'image' => $item['image'],
						'quantity' => (float)$item['quantity'],
						'updated_at' => date('Y-m-d H:i:s'),
						'created_at' => date('Y-m-d H:i:s'),
					]);

					self::$items[$item_key]['id'] = database::insert_id();
				}
			}

			self::_calculate_total();

			if (!$force) {
				notices::add('success', t('success_product_added_to_cart', 'Your product was successfully added to the cart.'));
			}

			return true;
		}

		public static function update(string $item_key, float $quantity, bool $force=false): bool {

			if (!isset(self::$items[$item_key])) {
				notices::add('errors', 'The item does not exist in cart.');
				return false;
			}

			if (self::$items[$item_key]['quantity'] == $quantity) {
				return false;
			}

			if ($quantity <= 0) {
				self::remove($item_key, true);
				return true;
				}

			// Re-add quantity for validation
			$item = self::$items[$item_key];
			self::$items[$item_key]['quantity'] = 0;
			self::add_product($item['product_id'], $item['stock_option_id'], $item['userdata'], $quantity, true, $item_key);

			self::_calculate_total();

			if (!$force) {
				reload();
				exit;
			}

			return true;
		}

		public static function remove(string $item_key, bool $force=false): bool {

			if (!isset(self::$items[$item_key])) return false;

			database::query(
				"delete from ". DB_PREFIX ."cart_items
				where cart_uid = '". database::input(self::$data['uid']) ."'
				and id = ". (int)self::$items[$item_key]['id'] ."
				limit 1;"
			);

			unset(self::$items[$item_key]);

			self::_calculate_total();

			if (!$force) {
				reload();
				exit;
			}

			return true;
		}

		private static function _calculate_total(): void {

			self::$total = [
				'items' => 0,
				'subtotal' => [
					'value' => 0,
					'tax' => 0,
				],
				'discount' => [
					'value' => 0,
					'tax' => 0,
				],
				'total' => [
					'value' => 0,
					'tax' => 0,
				],
			];

			foreach (self::$items as $item) {

				$num_items = $item['quantity'];

				if (!empty($item['quantity_unit']['separate'])) {
					$num_items = 1;
				}

				self::$total['items'] += $num_items;

				self::$total['subtotal']['value'] += $item['regular_price']['value'] * $item['quantity'];
				self::$total['subtotal']['tax'] += $item['regular_price']['tax'] * $item['quantity'];

				self::$total['discount']['value'] += $item['discount']['value'] * $item['quantity'];
				self::$total['discount']['tax'] += $item['discount']['tax'] * $item['quantity'];

				self::$total['total']['value'] += $item['final_price']['value'] * $item['quantity'];
				self::$total['total']['tax'] += $item['final_price']['tax'] * $item['quantity'];
			}
		}
	}
