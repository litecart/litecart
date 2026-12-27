<?php

	class security {
		public static $data;

		public static function init() {

			if (empty(session::$data['security'])) {
				session::$data['security'] = [];
			}

			self::$data = &session::$data['security'];

			// Set default values for security data
			foreach ([
				'nonce' => bin2hex(random_bytes(16)),
				'is_bot' => false,
				'is_human' => false,
				'is_whitelisted' => null,
				'last_requests' => [],
				'caught_in_honeypot' => false,
				'failed_authentications' => 0,
				'404_hits' => 0,
				'page_loads' => 0,
			] as $key => $default_value) {
				self::$data[$key] ??= $default_value;
			}

			// Do we need to check if human?
			if (empty(self::$data['is_human']) && empty(self::$data['is_whitelisted'])) {
				if (!preg_match('#(are_you_human|mcp|api/|ajax/csp_report|ajax/report_error|account/sign_out|'. preg_quote(BACKEND_ALIAS, '#')	.'/(logout|manifest))#', route::$request)) {

					try {

						// Check if client has been caught in a honeypot
						if (!empty(self::$data['stuck_in_honeypot'])) {
							throw new Exception('Caught in a honeypot');
						}

						// Check if burst of requests in the session
						if (!empty(self::$data['last_requests'])) {

							$measure_breakpoint = strtotime('-10 seconds');
							$num_requests = 0;

							foreach (self::$data['last_requests'] as $request) {
								if (strtotime($request['timestamp']) > $measure_breakpoint) {
									$num_requests++;
								}
							}

							if ($num_requests > 5) {
								throw new Exception('Burst of requests in the session');
							}
						}

						// Check if we have too many failed authentications in the session
						if (isset(self::$data['failed_authentications']) && self::$data['failed_authentications'] >= 5) {
							throw new Exception('Many failed authentications');
						}

						// Check if we have too many 404 hits in the session
						if (isset(self::$data['404_hits']) && self::$data['404_hits'] >= 10) {
							throw new Exception('Suspiciously large amount of 404 hits');
						}

						// Check if we have a large amount of page loads in the session
						if (isset(self::$data['page_loads']) && self::$data['page_loads'] >= 100) {
							throw new Exception('Suspiciously large amount of page loads');
						}

						// Check if client IP address lacks a hostname
						$hostname = reverse_dns($_SERVER['REMOTE_ADDR']);

						// An empty hostname means the lookup timed out, not that the IP has no hostname
						if ($hostname && $hostname === $_SERVER['REMOTE_ADDR']) {
							throw new Exception('IP address without a hostname');
						}

						// All good for now

					} catch (Exception $e) {
						self::require_human();
					}
				}
			}

			// CSRF protection for state-changing requests
			if (settings::get('csrf_protection') && $_SERVER['SERVER_SOFTWARE'] != 'CLI') {
				if (isset($_SERVER['REQUEST_METHOD']) && in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PATCH', 'PUT', 'DELETE'])) {

					$skip_csrf = false;

					foreach ([
						'#^ext/#', // 3rd party stuff
						'#^ajax/event(\?|$)#', // As beacons don't support X-CSRF-Token
						'#^ajax/bot_check(\?|$)#', // As beacons don't support X-CSRF-Token
						'#^ajax/csp_report(\?|$)#', // As browsers don't support X-CSRF-Token on CSP reports
						'#^ajax/report_error(\?|$)#', // As browsers don't support X-CSRF-Token on error reports
						'#^api(/|$)#', // The REST API authenticates with an access key, not with the session
						'#/mcp(\?|$)#',
						'#^order_process(\?|$)#',
						'#(webhook|callback)#i',
					] as $pattern) {
						if (preg_match($pattern, route::$request)) {
							$skip_csrf = true;
							break;
						}
					}

					if (!$skip_csrf) {
						$submitted_token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
						if (!security::is_valid_csrf_token($submitted_token)) {
							http_response_code(403);
							$error_message = t('error_csrf_token_mismatch', 'CSRF token mismatch. Please go back and try again.');
							if (is_ajax_request()) {
								header('Content-Type: application/json');
								echo f::format_json(['error' => $error_message]);
								exit;
							} else {
								http_response_code(403);
								notices::add('errors', $error_message);
								include stream_app::resolve('app://frontend/pages/error_document.inc.php');
								include stream_app::resolve('app://shared/app_footer.inc.php');
								exit;
							}
						}
					}
				}
			}
		}

		public static function is_human() {
			return !empty(self::$data['is_human']);
		}

		public static function require_human() {

			if (!empty(self::$data['is_human']) || !empty(self::$data['is_whitelisted'])) {
				return;
			}

			if (!preg_match('#(are_you_human|mcp|api/|ajax/csp_report|ajax/report_error|account/sign_out|'. preg_quote(BACKEND_ALIAS, '#')	.'/(logout|manifest))#', route::$request)) {
				return;
			}

			$remote_hostname = reverse_dns($_SERVER['REMOTE_ADDR']);

			foreach ([
				'.applebot.apple.com',
				'.amazonbot.amazon.com',
				'.bytedance.com',
				'.facebook.com',
				'.fbsv.net',
				'.googlebot.com',
				'.google.com',
				'.huawei.com',
				'.search.msn.com',
				'.slurp.yahoo.com',
				'.duckduckgo.com',
				'.bing.com',
				'.yandex.com',
				'.yandex.ru',
				'.yandex.net',
				'.baidu.com',
				'.baidu.jp',
				'.x.com',

			] as $bot_hostname) {
				if (str_ends_with($remote_hostname, $bot_hostname)) {
					session::$data['is_bot'] = true;
					self::$data['is_whitelisted'] = true;
					break;
				}
			}

			if (!empty(self::$data['is_whitelisted'])) return;

			redirect(document::ilink('f:are_you_human', ['redirect_url' => $_SERVER['REQUEST_URI']]));
			exit;
		}

		public static function csrf_token(): string {
			if (empty(self::$data['csrf_token'])) {
				self::$data['csrf_token'] = bin2hex(random_bytes(32));
			}
			return self::$data['csrf_token'];
		}

		// Validates a submitted token without raising a TypeError on non-string input
		public static function is_valid_csrf_token($submitted_token): bool {
			return is_string($submitted_token) && hash_equals(self::csrf_token(), $submitted_token);
		}

		public static function rotate_csrf_token(): string {
			self::$data['csrf_token'] = bin2hex(random_bytes(32));
			return self::$data['csrf_token'];
		}
	}
