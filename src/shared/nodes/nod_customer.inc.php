<?php

	class customer {

		public static $data;
		public static $scraps;

		public static function init(): void {

			// Bind customer to session
			if (empty(session::$data['customer']) || !is_array(session::$data['customer'])) {
				self::reset();
			}

			self::$data = &session::$data['customer'];

			// Repair null or missing values left in sessions created before the column defaults were fixed
			foreach (database::schema('customers') as $field) {
				if (!array_key_exists($field['Field'], self::$data) || self::$data[$field['Field']] === null) {
					self::$data[$field['Field']] = database::create_variable($field);
				}
			}

			// Bind scraps to session
			if (empty(session::$data['scraps']) || !is_array(session::$data['scraps'])) {
				session::$data['scraps'] = [];
			}

			self::$scraps = &session::$data['scraps'];

			// Sign in a remembered customer (HMAC-based token)
			if (empty(self::$data['id']) && !empty($_COOKIE['customer_remember_me']) && empty($_POST) && defined('HMAC_KEY_REMEMBER_ME')) {

				try {

					// Decode token to get customer ID
					$decoded = base64_decode($_COOKIE['customer_remember_me'], true);
					$token = $decoded ? json_decode($decoded, true) : null;
					if (!is_array($token) || empty($token['id'])) {
						throw new Exception('Invalid or legacy cookie format');
					}

					$customer = database::query(
						"select * from ". DB_PREFIX ."customers
						where id = ". (int)$token['id'] ."
						and status
						limit 1;"
					)->fetch();

					if (!$customer) {
						throw new Exception('Invalid customer or account removed');
					}

					// Verify HMAC with actual password hash
					$verified_id = f::token_verify_remember($_COOKIE['customer_remember_me'], $customer['password_hash']);
					if ($verified_id === false) {
						throw new Exception('Invalid token signature');
					}

					self::load($customer['id']);
					session::$data['security.customer']['timestamp'] = time();

					database::query(
						"update ". DB_PREFIX ."customers
						set last_ip_address = '". database::input($_SERVER['REMOTE_ADDR']) ."',
							last_hostname = '". database::input(reverse_dns($_SERVER['REMOTE_ADDR'])) ."',
							last_user_agent = '". database::input($_SERVER['HTTP_USER_AGENT']) ."',
							last_login = '". date('Y-m-d H:i:s') ."',
							total_logins = total_logins + 1
						where id = ". (int)$customer['id'] ."
						limit 1;"
					);

				} catch (Throwable $e) {
					header('Set-Cookie: customer_remember_me=; Path='. WS_DIR_APP .'; Max-Age=-1; HttpOnly; SameSite=Lax', false);
				}
			}

			if (!empty(self::$data['id'])) {

				try {

					$customer = database::query(
						"select * from ". DB_PREFIX ."customers
						where id = ". (int)self::$data['id'] ."
						limit 1;"
					)->fetch();

					if (!$customer) {
						throw new Exception(t('error_your_account_has_been_removed', 'Your account has been removed'));
					}

					if (!$customer['status']) {
						throw new Exception(t('error_your_account_is_disabled', 'Your account is disabled'));
					}

					if (!empty($customer['sessions_expiry'])) {
						if (!isset(session::$data['security.customer']['timestamp']) || session::$data['security.customer']['timestamp'] < strtotime($customer['sessions_expiry'])) {
							throw new Exception(t('error_session_expired_due_to_account_changes', 'Session expired due to changes in the account'));
						}
					}

					session::$data['customer'] = f::array_update(session::$data['customer'], $customer);

				} catch (Exception $e) {

					self::reset();

					if (!empty($_COOKIE['customer_remember_me'])) {
						header('Set-Cookie: customer_remember_me=; Path='. WS_DIR_APP .'; Max-Age=-1; HttpOnly; SameSite=Lax');
					}

					notices::add('errors', $e->getMessage());

					redirect(document::ilink('f:account/sign_in'), 303);
					exit;
				}

				database::query(
					"update ". DB_PREFIX ."customers
					set last_active = '". date('Y-m-d H:i:s') ."'
					where id = ". (int)self::$data['id'] ."
					limit 1;"
				);
			}

			self::identify();

			document::$jsenv['customer'] = [
				'id' => &self::$data['id'],
				'country_code' => &self::$data['country_code'],
				'display_prices_including_tax' => &self::$data['display_prices_including_tax'],
			];

			event::register('before_capture', [__CLASS__, 'before_capture']);
			event::register('after_capture', [__CLASS__, 'after_capture']);

			// The security node validates the CSRF token, so it must be initialized
			// before any POST request is handled
			class_exists('security', true);
		}

		public static function before_capture(): void {

			// Collect scraps
			if (!empty(route::$selected['endpoint']) && route::$selected['endpoint'] == 'frontend' && file_get_contents('php://input')) {

				foreach ([
					'#^(given|first)[ _-]?name$#i' => 'firstname',
					'#^(family|sur|last)[ _-]?name$#i' => 'lastname',
					'#^(address[ _-]?1|street[ _-]?(address)?)$#i' => 'address1',
					'#^(post|postal|zip)[ _-]?code$#i' => 'postcode',
					'#^city|town|locality$#i' => 'city',
					'#^country[ _-]?code$#i' => 'country_code',
					'#^email[ _-]?(address)?$#i' => 'email',
					'#^phone[ _-]?(no|number)?$#i' => 'phone',
					'#^lon(gitude)?$#i' => 'longitude',
					'#^lat(itude)?$#i' => 'latitude',
				] as $pattern => $field) {

					foreach ($_POST as $key => $value) {
						if (preg_match($pattern, $key)) {
							self::$scraps[$field] = $value;
						}
					}
				}
			}

			// Use scraps for empty fields
			foreach (self::$scraps as $key => $value) {
				if (empty(self::$data[$key])) {
					self::$data[$key] = $value;
				}
			}
		}

		public static function after_capture(): void {

			// Load session settings screen
			if (!empty(route::$selected['endpoint']) && route::$selected['endpoint'] == 'frontend') {
				if (settings::get('session_settings_screen')) {
					if (empty(session::$data['skip_session_settings_screen'])) {

						if (!customer::check_login()) {
							f::draw_lightbox(document::ilink('session_settings'));
						}
						session::$data['skip_session_settings_screen'] = true;
					}
				}
			}
		}

		## Node Specific Methods

		public static function identify(): void {

			// Build list of supported countries
			$countries = database::query(
				"select iso_code_2 from ". DB_PREFIX ."countries
				where status;"
			)->fetch_all('iso_code_2');

			// Unset non supported country
			if (!in_array(self::$data['country_code'], $countries)) {
				self::$data['country_code'] = '';
			}

			// Set country from URI
			if (!empty($_GET['country'])) {
				if (in_array($_GET['country'], $countries)) {
					self::$data['country_code'] = $_GET['country'];
				}
			}

			// Set country from cookie
			if (empty(self::$data['country_code'])) {
				if (!empty($_COOKIE['country_code']) && in_array($_COOKIE['country_code'], $countries)) {
					self::$data['country_code'] = $_COOKIE['country_code'];
				}
			}

			// Get country from HTTP header (CloudFlare)
			if (empty(self::$data['country_code'])) {
				if (!empty($_SERVER['HTTP_CF_IPCOUNTRY']) && in_array($_SERVER['HTTP_CF_IPCOUNTRY'], $countries)) {
					self::$data['country_code'] = $_SERVER['HTTP_CF_IPCOUNTRY'];
				}
			}

			// Get country from TLD
			if (empty(self::$data['country_code'])) {
				if (preg_match('#\.([a-z]{2})$#', $_SERVER['HTTP_HOST'], $matches)) {

					$matches[1] = strtr(strtoupper($matches[1]), [
						'UK' => 'GB', // ccTLD .uk is not a country
						'SU' => 'RU', // ccTLD .su is not a country
					]);

					$country = database::query(
						"select * from ". DB_PREFIX ."countries
						where status
						and iso_code_2 = '". database::input(strtoupper($matches[1])) ."'
						limit 1;"
					)->fetch();

					if (!empty($country['iso_code_2'])) {
						self::$data['country_code'] = $country['iso_code_2'];
					}
				}
			}

			// Get country from browser locale
			if (empty(self::$data['country_code'])) {
				if (!empty($_SERVER['HTTP_ACCEPT_LANGUAGE']) && preg_match('#(^[a-z]{2}-([a-z]{2}))#i', $_SERVER['HTTP_ACCEPT_LANGUAGE'], $matches)) {
					if (!empty($matches[2]) && in_array(strtoupper($matches[2]), $countries)) {
						self::$data['country_code'] = strtoupper($matches[2]);
					}
				}
			}

			// Set default country
			if (empty(self::$data['country_code']) && in_array(settings::get('default_country_code', ''), $countries)) {
				self::$data['country_code'] = settings::get('default_country_code', '');
			}

			// Set store country
			if (empty(self::$data['country_code']) && in_array(settings::get('store_country_code', ''), $countries)) {
				self::$data['country_code'] = settings::get('store_country_code', '');
			}

			// Set first country in list
			if (empty(self::$data['country_code']) && !empty($countries)) {
				self::$data['country_code'] = $countries[0];
			}

			// Set zone from cookie
			if (empty(self::$data['zone_code'])) {
				if (!empty($_COOKIE['zone_code'])) {
					self::$data['zone_code'] = $_COOKIE['zone_code'];
				}
			}

			// Set default zone
			if (empty(self::$data['zone_code']) && self::$data['country_code'] == settings::get('default_country_code', '')) {
				self::$data['zone_code'] = settings::get('default_zone_code', '');
			}

			// Set store zone
			if (empty(self::$data['zone_code']) && self::$data['country_code'] == settings::get('store_country_code', '')) {
				self::$data['zone_code'] = settings::get('store_zone_code', '');
			}

			// Unset zone if not in country
			if (!empty(self::$data['zone_code'])) {
				if (empty(self::$data['country_code']) || empty(reference::country(self::$data['country_code'])->zones[self::$data['zone_code']])) {
					self::$data['zone_code'] = '';
				}
			}

			// Set first zone in country
			if (empty(self::$data['zone_code']) && !empty(self::$data['country_code']) && !empty(reference::country(self::$data['country_code'])->zones)) {
				self::$data['zone_code'] = array_keys(reference::country(self::$data['country_code'])->zones)[0];
			}

			// The zone is a NOT NULL column, so it must never be null
			self::$data['zone_code'] = (string)self::$data['zone_code'];

			// Set shipping country if empty
			if (empty(self::$data['shipping_address']['country_code'])) {
				self::$data['shipping_address']['country_code'] = self::$data['country_code'] ?? settings::get('default_country_code', '');
				self::$data['shipping_address']['zone_code'] = self::$data['zone_code'] ?? settings::get('default_zone_code', '');
			}

			// Unset zone if not in country
			if (!isset(reference::country(self::$data['shipping_address']['country_code'])->zones[self::$data['shipping_address']['zone_code']])) {
				self::$data['shipping_address']['zone_code'] = '';
			}

			// Set tax from cookie
			if (!isset(self::$data['display_prices_including_tax']) || self::$data['display_prices_including_tax'] === null) {
				if (isset($_COOKIE['display_prices_including_tax'])) {
					self::$data['display_prices_including_tax'] = !empty($_COOKIE['display_prices_including_tax']) ? 1 : 0;
				}
			}

			// Set default tax
			if (!isset(self::$data['display_prices_including_tax']) || self::$data['display_prices_including_tax'] === null) {
				self::$data['display_prices_including_tax'] = settings::get('default_display_prices_including_tax') ? 1 : 0;
			}
		}

		public static function reset(): void {

			$customer = [];

			foreach (database::schema('customers') as $field) {
				$customer[$field['Field']] = database::create_variable($field);
			}

			foreach ($customer as $field => $value) {
				if (preg_match('#^shipping_(.*)$#', $field, $matches)) {
					unset($customer['shipping_'.$matches[1]]);
					$customer['shipping_address'][$matches[1]] = $value;
				}
			}

			$customer['display_prices_including_tax'] = null;

			session::$data['customer'] = $customer;
		}

		public static function load(int $id): void {

			self::reset();

			$customer = database::query(
				"select * from ". DB_PREFIX ."customers
				where id = ". (int)$id ."
				limit 1;"
			)->fetch();

			if ($customer) {
				foreach ($customer as $field => $value) {
					if (preg_match('#^shipping_(.*)$#', $field, $matches)) {
						unset($customer['shipping_'.$matches[1]]);
						$customer['shipping_address'][$matches[1]] = $value;
					}
				}

				session::$data['customer'] = f::array_update(session::$data['customer'], $customer);

				// Mark the session as authenticated for this customer
				session::$data['security.customer']['timestamp'] = time();
			}

			if (!empty(self::$data['language_code']) && language::$selected['code'] != self::$data['language_code']) {
				language::set(self::$data['language_code']);
			}
		}

		public static function require_login(): void {

			if (!self::check_login()) {
				notices::add('warnings', t('warning_must_login_page', 'You must be logged in to view the page.'));
				$redirect_url = strtok($_SERVER['REQUEST_URI'], '?') . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
				header('X-Robots-Tag: noindex, nofollow');
				redirect(document::ilink('f:account/sign_in', ['redirect_url' => $redirect_url]), 303);
				exit;
			}

			// Enforce two-factor verification
			if (!empty(self::$data['two_factor_auth']) || !empty(self::$data['totp_secret'])) {
				if (!empty(session::$data['security.customer']['verification'])) {
					if (!in_array(route::$selected['resource'] ?? '', [
						'f:account/verify',
						'f:account/sign_in',
						'f:account/sign_out'
					])) {
						redirect(document::ilink('f:account/verify', ['redirect_url' => $_SERVER['REQUEST_URI']]), 303);
						exit;
					}
				}
			}
		}

		public static function check_login(): bool {
			if (!empty(self::$data['id'])) return true;
			return false;
		}

		public static function log(array $event): void {

			$event = [
				'session_id' => $event['session_id'] ?? session::$data['id'] ?? null,
				'customer_id' => $event['customer_id'] ?? self::$data['id'] ?? null,
				'customer_email' => $event['customer_email'] ?? self::$data['email'] ?? '',
				'customer_phone' => $event['customer_phone'] ?? self::$data['phone'] ?? '',
				'type' => $event['type'] ?? 'unknown',
				'description' => $event['description'] ?? null,
				'data' => !empty($event['data']) ? f::format_json($event['data']) : null,
				'url' => $event['url'] ?? document::link(),
				'ip_address' => $event['ip_address'] ?? $_SERVER['REMOTE_ADDR'],
				'hostname' => $event['hostname'] ?? reverse_dns($event['ip_address'] ?? $_SERVER['REMOTE_ADDR']),
				'user_agent' => $event['user_agent'] ?? $_SERVER['HTTP_USER_AGENT'] ?? '',
				'expires_at' => isset($event['expires_at']) ? date('Y-m-d H:i:s', strtotime($event['expires_at'])) : date('Y-m-d H:i:s', strtotime('+90 days')),
				'created_at' => date('Y-m-d H:i:s'),
			];

			$event = array_filter($event, function($val){
				return $val != null;
			});

			if (!empty($event['hostname']) && preg_match('#bot|crawl#', $event['hostname'])) {
				return;
			}

			 if (!empty($event['user_agent']) && preg_match('#bot|crawl#', $event['user_agent'])) {
				return;
			}

			database::insert('event_logs', $event);
		}
	}
