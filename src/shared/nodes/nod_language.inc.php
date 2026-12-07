<?php

	class language {

		public static $selected = [];
		public static $languages = [];
		private static $_cache = [];
		private static $_cache_token;
		private static $_accessed_translations = [];

		public static function init(): void {

			// Get languages from database
			self::load();

			// Bind selected language to session
			if (!empty(route::$selected['endpoint']) && route::$selected['endpoint'] == 'backend') {

				if (empty(session::$data['backend']['language'])) {
					session::$data['backend']['language'] = [];
				}

				self::$selected = &session::$data['backend']['language'];

			} else {

				if (!isset(session::$data['language'])) {
					session::$data['language'] = [];
				}

				self::$selected = &session::$data['language'];
			}

			// Identify/set language
			self::set();

			if (!empty(self::$selected['database_connection_collation'])) {
				database::query("set names '". database::input(strtok(self::$selected['database_connection_collation'], '_')) ."' collate '". database::input(self::$selected['database_connection_collation']) ."';");
			}

			self::$_cache_token = cache::token('translations', ['endpoint', 'language']);

			if (!self::$_cache['translations'] = cache::get(self::$_cache_token)) {
				self::$_cache['translations'] = [];

				$is_backend = !empty(route::$selected['endpoint']) && route::$selected['endpoint'] == 'backend';

				database::query(
					"select id, code, coalesce(nullif(json_value(`text`, '$.". database::input(self::$selected['code']) ."'), ''), json_value(`text`, '$.en')) as text
					from ". DB_PREFIX ."translations
					where ". ($is_backend ? "backend = 1" : "frontend = 1") ."
					having text != '';"
				)->each(function($translation){
					self::$_cache['translations'][self::$selected['code']][$translation['code']] = $translation['text'];
				});
			}

			event::register('before_output', [__CLASS__, 'before_output']);
			event::register('shutdown', [__CLASS__, 'shutdown']);
		}

		public static function before_output(): void {
			header('Content-Language: '. self::$selected['code']);
		}

		public static function shutdown(): void {

			// The access timestamps are updated at most once per hour, as writing them on
			// every request is both slow and pointless
			$last_update = function_exists('apcu_fetch') ? apcu_fetch('translations_last_accessed_'. md5(FS_DIR_APP)) : false;

			if ($last_update === false || (time() - $last_update) > 3600) {

				if (!empty(self::$_accessed_translations)) {

					database::query(
						"update ". DB_PREFIX ."translations
						set ". ((!empty(route::$selected['endpoint']) && route::$selected['endpoint'] == 'backend') ? "backend = 1" : "frontend = 1") .",
							last_accessed = '". date('Y-m-d H:i:s') ."'
						where code in ('". implode("', '", database::input(self::$_accessed_translations)) ."');"
					);
				}

				if (function_exists('apcu_store')) {
					apcu_store('translations_last_accessed_'. md5(FS_DIR_APP), time(), 3600);
				}
			}

			if (!empty(self::$_cache['translations'])) {
				cache::set(self::$_cache_token, self::$_cache['translations']);
			}
		}

		## Node specific methods

		// Detects the endpoint from the request path, as the route is not resolved at this point
		private static function detect_backend(): bool {

			$path = strtok($_SERVER['REQUEST_URI'] ?? '', '?') ?: ''; // Don't rely on parse_url() as it can be spoofed

			// Remove the path to the application directory
			$path = preg_replace('#^'. preg_quote(WS_DIR_APP, '#') .'#', '', $path);

			// Remove the language code from the path
			if (self::$languages) {
				$language_codes = implode('|', array_map(fn($code) => preg_quote($code, '#'), array_keys(self::$languages)));
				$path = preg_replace('#^('. $language_codes .')(/|$)#', '', $path);
			}

			// Remove the index.php prefix
			$path = preg_replace('#^(index\.php/)?#', '', $path);

			return (bool)preg_match('#^'. preg_quote(BACKEND_ALIAS, '#') .'(/|$)#', $path);
		}

		public static function load(): void {
			self::$languages = database::query(
				"select * from ". DB_PREFIX ."languages
				where status
				order by priority, name;"
			)->fetch_all(null, 'code');
		}

		public static function set(string $code=''): void {

			if (!$code) {
				$code = self::identify();
			}

			if (!isset(self::$languages[$code])) {
				trigger_error('Cannot set unsupported language ('. $code .')', E_USER_WARNING);
				$code = self::identify();
			}

			if (!empty(route::$selected['endpoint']) && route::$selected['endpoint'] == 'backend') {
				session::$data['backend']['language'] = self::$languages[$code];
			} else {
				session::$data['language'] = self::$languages[$code];

				// Update customer language
				if (class_exists('customer', false) && customer::check_login()) {
					database::query(
						"update ". DB_PREFIX ."customers
						set language_code = '". database::input(self::$selected['code']) ."'
						where id = ". (int)session::$data['customer']['id'] ."
						limit 1;"
					);
				}
			}

			// Sort by relevance / fallback order
			uasort(self::$languages, function($a, $b){
				$pos_a = array_search($a['code'], [self::$selected['code'], settings::get('store_language_code')]);
				$pos_b = array_search($b['code'], [self::$selected['code'], settings::get('store_language_code')]);

				if ($pos_a === false && $b === false) return 0;
				else if ($pos_a === false) return 1;
				else if ($b === false) return -1;
				else return $pos_a - $pos_b;
			});

			if (!empty($_COOKIE['cookies_accepted']) || !settings::get('cookie_policy')) {
				header('Set-Cookie: language_code='. $code .'; Path='. WS_DIR_APP .'; Expires='. gmdate('r', strtotime('+3 months')) .'; SameSite=Lax', false);
			}

			// Set system locale
			if (self::$selected['locale'] && !setlocale(LC_TIME, f::string_split(self::$selected['locale']))) {
				trigger_error('Warning: Failed setting locale '. self::$selected['locale'] .' for '. self::$selected['name'], E_USER_WARNING);
			}

			if (self::$selected['intl_locale'] && !locale_set_default(self::$selected['intl_locale'])) {
				trigger_error('Warning: Failed setting intl locale '. self::$selected['intl_locale'] .' for '. self::$selected['name'], E_USER_WARNING);
			}
		}

		public static function identify(): ?string {

			$all_languages = array_keys(self::$languages);
			$enabled_languages = [];

			foreach (self::$languages as $language) {
				if (administrator::check_login() || $language['status'] == 1) {
					$enabled_languages[] = $language['code'];
				}
			}

			// Return language by regional domain
			foreach ($enabled_languages as $language_code) {
				if (self::$languages[$language_code]['url_type'] == 'domain') {
					if (!empty(self::$languages[$language_code]['domain_name']) && preg_match('#^'. preg_quote(self::$languages[$language_code]['domain_name'], '#') .'$#', $_SERVER['HTTP_HOST'] ?? '')) {
						return $language_code;
					}
				}
			}

			// Return language from URI query
			if (!empty($_GET['language'])) {
				if (in_array($_GET['language'], $all_languages)) {
					return $_GET['language'];
				}
			}

			// Return language from URI path
			$code = current(explode('/', substr($_SERVER['REQUEST_URI'] ?? '/', strlen(WS_DIR_APP))));
			if (in_array($code, $all_languages)) return $code;

			// Return language by root
			foreach ($enabled_languages as $language_code) {
				if (self::$languages[$language_code]['url_type'] == 'root') {
					if (preg_match('#^'. preg_quote(WS_DIR_APP, '#') .'(?![a-z]{2})(?:/|$)#', $_SERVER['REQUEST_URI'] ?? '/', $matches)) {
						return $language_code;
					}
				}
			}

			// Return language from session
			if (isset(self::$selected['code']) && in_array(self::$selected['code'], $all_languages)){
				return self::$selected['code'];
			}

			// Return language from cookie
			if (isset($_COOKIE['language_code']) && in_array($_COOKIE['language_code'], $all_languages)){
				return $_COOKIE['language_code'];
			}

			// Return language from country (TLD)
			if (preg_match('#\.([a-z]{2})$#', $_SERVER['HTTP_HOST'] ?? '', $matches)) {

				$country = database::query(
					"select * from ". DB_PREFIX ."countries
					where iso_code_2 = '". database::input(strtoupper($matches[1])) ."'
					limit 1;"
				)->fetch();

				if ($country && in_array($country['language_code'], $enabled_languages)){
					return $country['language_code'];
				}
			}

			// Return language from browser request headers
			if (isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
				$browser_locales = explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE']);
			} elseif (isset($_SERVER['LC_CTYPE'])) {
				$browser_locales = explode(',', $_SERVER['LC_CTYPE']);
			} else {
				$browser_locales = [];
			}

			foreach ($browser_locales as $browser_locale) {
				if (preg_match('#('. implode('|', array_keys(self::$languages)) .')-?.*#', $browser_locale, $reg)) {
					if (!empty($reg[1]) && in_array($reg[1], $enabled_languages)) {
						return $reg[1];
					}
				}
			}

			// Return default language
			if (in_array(settings::get('default_language_code'), $all_languages)) {
				return settings::get('default_language_code');
			}

			// Return system language
			if (in_array(settings::get('store_language_code'), $all_languages)) {
				return settings::get('store_language_code');
			}

			// Return first language
			return (!empty($enabled_languages)) ? $enabled_languages[0] : $all_languages[0];
		}

		public static function translate(string $code, string $default='', string $language_code=''): string {

			$code = strtolower($code);

			self::$_accessed_translations[] = $code;

			if (!$language_code) {
				$language_code = self::$selected['code'];
			}

			if (!$language_code || empty(self::$languages[$language_code])) {
				trigger_error('Unknown language code for translation ('. $language_code .')', E_USER_WARNING);
				return $default;
			}

			// Return from cache
			if (isset(self::$_cache['translations'][$language_code][$code])) {
				return self::$_cache['translations'][$language_code][$code];
			}

			// Get translation from database
			$translation = database::query(
				"select id, json_value(`text`, '$.en') as text_en, json_value(`text`, '$.". database::input($language_code) ."') as text_". $language_code ."
				from ". DB_PREFIX ."translations
				where code = '". database::input($code) ."'
				limit 1;"
			)->fetch();

			// Create translation if it doesn't exist
			if (!$translation) {
				$translation_text = json_encode(['en' => $default], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

				database::insert('translations', [
					'code' => $code,
					'text' => $translation_text,
					'html' => ($default != strip_tags($default)) ? 1 : 0,
					'updated_at' => date('Y-m-d H:i:s'),
					'created_at' => date('Y-m-d H:i:s'),
				], 'default', ['text']);

				$translation = [
					'text_en' => $default,
					'text_'.$language_code => '',
				];
			}

			// Return translation
			if (!empty($translation['text_'.$language_code])) {
				return self::$_cache['translations'][$language_code][$code] = $translation['text_'.$language_code];
			}

			// Fall back to english translation
			if (!empty($translation['text_en'])) {
				return self::$_cache['translations'][$language_code][$code] = $translation['text_en'];
			}

			// Otherwise return default translation
			return self::$_cache['translations'][$language_code][$code] = $default;
		}

		public static function number_format(float $number, int $decimals=0): string {
			return number_format($number, $decimals, self::$selected['decimal_point'], self::$selected['thousands_sep']);
		}

		public static function strftime(string $format, ?int $timestamp=null): string {
			trigger_error('Method language::strftime() is deprecated. Instead, use f::datetime_format()', E_USER_DEPRECATED);
			return f::datetime_format($format, $timestamp);
		}
	}
