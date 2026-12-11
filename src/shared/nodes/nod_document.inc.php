<?php

	class document {

		public static $canonical = '';
		public static $console = [];
		public static $content = [];
		public static $csp = [];
		public static $description = '';
		public static $head_tags = [];
		public static $foot_tags = [];
		public static $javascript = [];
		public static $jsenv = [];
		public static $layout = 'default';
		public static $opengraph = [];
		public static $preloads = [];
		public static $schema = [];
		public static $settings = [];
		public static $snippets = [];
		public static $style = [];
		public static $title = [];

		public static function init(): void {

			// Default to AJAX layout on AJAX request
			if (is_ajax_request()) {
				self::$layout = 'ajax';
			}

			event::register('before_capture', [__CLASS__, 'before_capture']);
			event::register('after_capture', [__CLASS__, 'after_capture']);
		}

		public static function before_capture(): void {

			header('X-Powered-By: '. PLATFORM_NAME);
			header('Strict-Transport-Security: max-age=63072000; includeSubDomains; preload'); // HSTS
			header('Access-Control-Allow-Origin: '. self::ilink('')); // Only allow HTTP POST data from own domain
			header('Referrer-Policy: strict-origin-when-cross-origin'); // Referrer Policy
			header('X-Content-Type-Options: nosniff'); // Prevent MIME type sniffing
			header('Access-Control-Allow-Origin: '. self::ilink('')); // Only allow HTTP POST data from own domain

			header('Permissions-Policy: ' . implode(',', [
				'camera=()',
				'clipboard-read=()',
				'clipboard-write=(self)',
				'fullscreen=(self)',
				'payment=()',
				'geolocation=()',
			]));

			// Content-Security-Policy headers are generated after capture to allow dynamic additions
			self::add_csp('default-src', ["'self'", "'unsafe-eval'", "data:"]);
			self::add_csp('font-src', ["'self'", "data:"]); // Must match default-src, a directive replaces the fallback
			self::add_csp('script-src', ["'self'", "'unsafe-eval'", "'nonce-". security::$data['nonce'] ."'"]); // A nonce makes 'unsafe-inline' inert, so it is not listed
			self::add_csp('style-src', ["'self'", "'unsafe-inline'", "data:"]);
			self::add_csp('img-src', ["'self'", "data:", "blob:"]); // Strict core, pages with external images widen it themselves
			self::add_csp('frame-ancestors', ["'self'"]); // Clickjacking Protection
			self::add_csp('report-uri', [self::ilink('f:ajax/csp_report')]); // CSP Violation Reporting

			self::$title = [settings::get('store_name')];

			// Set some snippets
			self::$snippets['language'] = language::$selected['code'];
			self::$snippets['text_direction'] = language::$selected['direction'];
			self::$snippets['charset'] = mb_http_output();
			self::$snippets['home_path'] = WS_DIR_APP;
			self::$snippets['nonce'] = security::$data['nonce'];

			self::$snippets['template_path'] = match(route::$selected['endpoint'] ?? null) {
				'backend' => WS_DIR_APP . 'backend/template/',
				'frontend' => WS_DIR_APP . 'frontend/templates/'.settings::get('template').'/',
				default => WS_DIR_APP . 'frontend/templates/'.settings::get('template').'/',
			};

			// Floating error indicator for administrators
			if (administrator::check_login()) {
				self::add_head_tags([
					'<script nonce="'. security::$data['nonce'] .'">var _e=0;addEventListener("error",function(){var b=document.getElementById("_e")||(b=document.createElement("button"),b.id="_e",b.title="Open console (F12)",b.class="hidden-print",b.style.cssText="position:fixed;right:12px;bottom:12px;z-index:2147483647;display:none;padding:4px 8px;background:#c00;color:#fff;border:0;border-radius:4px;font:600 12px sans-serif;cursor:pointer",b.onclick=function(){alert("Open browser console (F12) to view errors")},document.body.appendChild(b));b.textContent=++_e+" Error";b.style.display="block"});</script>',
				], 'alert_errors');

				// Client-side error reporter, installed in the head so a page script throwing cannot disable it
				self::add_head_tags([
					'<script nonce="'. security::$data['nonce'] .'">',
					'	window.onerror = function(message, file, line) {',
					'		fetch("' . document::ilink('f:ajax/report_error') . '", {',
					'			method: "POST",',
					'			headers: {',
					'				"Content-Type": "application/json; charset=utf-8"',
					'			},',
					'			body: JSON.stringify({',
					'				url: location.href,',
					'				message: message,',
					'				file: file,',
					'				line: line',
					'			})',
					'		});',
					'	};',
					'</script>',
				], 'error_reporter');
			}

			// Wait For (Mini version)
			self::add_head_tags([
				'<script nonce="'. security::$data['nonce'] .'">window.waitFor=window.waitFor||((i,o)=>{void 0!==window[i]?o(window[i]):setTimeout((()=>waitFor(i,o)),25)});</script>',
			], 'waitFor');

			// Load jQuery
			self::load_script('app://assets/jquery/jquery-4.0.0.min.js', 'jquery');

			// CSRF token for AJAX requests
			self::$snippets['javascript']['csrf'] = implode(PHP_EOL, [
				'window.fetch = function(input, init={}) {',
				'	init.headers = new Headers(init.headers);',
				'	init.headers.set("X-CSRF-Token", "'. security::csrf_token() .'");',
				'	return _fetch.call(this, input, init);',
				'};',
				'',
				'$.ajaxPrefilter(function(options, originalOptions, jqXHR) {',
				'  if (!/^(GET|HEAD|OPTIONS)$/i.test(options.type)) {',
				'    jqXHR.setRequestHeader("X-CSRF-Token", "'. security::csrf_token() .'");',
				'  }',
				'});',
			]);

			// Get template settings
			$template_config_file = match(route::$selected['endpoint'] ?? null) {
				'backend' => 'app://backend/template/config.inc.php',
				'frontend' => 'app://frontend/templates/'.settings::get('template').'/config.inc.php',
				default => 'app://frontend/templates/'.settings::get('template').'/config.inc.php',
			};

			$template_config = [];

			if (is_file($template_config_file)) {
				if (!$template_config = include stream_app::resolve($template_config_file)) {
					$template_config = [];
				}
			}

			self::$settings = settings::get('template_settings') ? json_decode(settings::get('template_settings'), true) : [];

			foreach ($template_config as $setting) {
				if (!isset(self::$settings[$setting['key']])) {
					self::$settings[$setting['key']] = $setting['default_value'];
				}
			}
		}

		public static function after_capture(): void {

			// Content Security Policy
			if (self::$csp) {
				//header('Content-Security-Policy-Report-Only: '. implode('; ', [
				header('Content-Security-Policy: '. implode(';', array_map(function($type, $values) {
					return $type . ' ' . implode(' ', $values);
				}, array_keys(self::$csp), self::$csp)));
			}

			// JavaScript Environment

			self::$jsenv['platform'] = [
				'path' => WS_DIR_APP,
				'url' => self::ilink('f:'),
			];

			self::$jsenv['template'] = [
				'settings' => self::$settings,
			];

			self::$jsenv['template']['url'] = match(route::$selected['endpoint'] ?? null) {
				'backend' => WS_DIR_APP . 'backend/template/',
				'frontend' => WS_DIR_APP . 'frontend/templates/'. settings::get('template') .'/',
				default => WS_DIR_APP . 'frontend/templates/'. settings::get('template') .'/',
			};

			self::$jsenv['session']['id'] = session::$data['id'];
			self::$jsenv['csrf_token'] = security::csrf_token();

			document::$jsenv['currency'] = [
				'code' => &currency::$selected['code'],
				'name' => &currency::$selected['name'],
				'decimals' => &currency::$selected['decimals'],
				'prefix' => &currency::$selected['prefix'],
				'suffix' => &currency::$selected['suffix'],
			];

			document::$jsenv['language'] = [
				'code' => &language::$selected['code'],
				'name' => &language::$selected['name'],
				'decimal_point' => &language::$selected['decimal_point'],
				'thousands_separator' => &language::$selected['thousands_sep'],
			];

			self::$jsenv['customer'] = [
				'id' => customer::check_login() ? customer::$data['id'] : null,
				'name' => customer::$data['firstname'] ? customer::$data['firstname'] .' '. customer::$data['lastname'] : null,
				'email' => customer::$data['email'] ?: null,
				'country_code' => customer::$data['country_code'],
			];

			self::add_head_tags([
				'<script nonce="'. security::$data['nonce'] .'">window._env='. f::format_json(self::$jsenv, false) .'</script>',
			]);

			// Custom CSS overrides
			$custom_css_file = match(route::$selected['endpoint'] ?? null) {
				'backend' => WS_DIR_APP . 'backend/template/css/custom.css',
				'frontend' => WS_DIR_APP . 'frontend/templates/'.settings::get('template').'/css/custom.css',
				default => WS_DIR_APP . 'frontend/templates/'.settings::get('template').'/css/custom.css',
			};

			if (is_file($custom_css_file)) {
				self::load_style($custom_css_file);
			}
		}

		## Node specific methods

		public static function optimize(string &$output): void {

			// Strip HTML comments
			$output = preg_replace('#<!--[\s\S]*?-->#', '', $output);

			// Fragment responses (e.g. AJAX partials) are not wrapped in
			// <html>/<body>, so the inline-script extraction below never runs
			// for them and their <script> blocks would go out without a nonce.
			// When jQuery injects such a partial into the DOM it evaluates those
			// inline scripts, which the parent page's CSP then blocks (because a
			// nonce in the policy disables 'unsafe-inline'). Tag them here.
			if (stripos($output, '</body>') === false) {
				$output = preg_replace_callback('#<script\b(?![^>]*\ssrc=)(?![^>]*\snonce=)([^>]*)>#is', function($match) {
					return '<script nonce="'. security::$data['nonce'] .'"'. $match[1] .'>';
				}, $output);
			}

			// Extract styling
			$output = preg_replace_callback('#(<html[^>]*>)(.*)(</html>)#is', function($matches) use (&$stylesheets, &$style, &$javascripts, &$javascript) {

				// Extract external stylesheets
				$stylesheets = [];

				$matches[2] = preg_replace_callback('#<link([^>]*rel="stylesheet"[^>]*)>\R*#is', function($match) use (&$stylesheets) {
					$stylesheets[] = trim($match[0]);
				}, $matches[2]);

				// Extract internal styling
				$style = [];

				$matches[2] = preg_replace_callback('#<style[^>]*>(.+?)</style>\R*#is', function($match) use (&$style) {
					$style[] = trim(preg_replace('#/\*[\s\S]*?\*/#', '', $match[1]), "\r\n"); // Trim comments
				}, $matches[2]);

				return $matches[1] . $matches[2] . $matches[3];
			}, $output);

			// Extract javascripts
			$output = preg_replace_callback('#(<body[^>]*>)(.*)(</body>)#is', function($matches) use (&$javascripts, &$javascript) {

				// Extract external scripts
				$javascripts = [];

				$matches[2] = preg_replace_callback('#\R?<script([^>]+src="[^"]+"[^>]*)></script>\R*#is', function($match) use (&$javascripts) {
					$javascripts[] = '<script ' . trim($match[1]) .'></script>';
				}, $matches[2]);

				// Extract internal scripts
				$javascript = [];

				$matches[2] = preg_replace_callback('#<script[^>]*(?!src="[^"]+")[^>]*>(.+?)</script>\R*#is', function($match) use (&$javascript) {

					// Strip comments
					$match[1] = preg_replace([
						'#^\s*//.*$#m', // Single-line comments
						'#/\*[^*]*\*+(?:[^/*][^*]*\*+)*/#s', // Multi-line comments (non-greedy, C-style)
					], '', $match[1]);

					$javascript[] = trim($match[1], "\r\n");
				}, $matches[2]);

				return $matches[1] . $matches[2] . $matches[3];
			}, $output);

			// Reinsert external stylesheets
			if ($stylesheets) {
				$stylesheets = implode(PHP_EOL, $stylesheets) . PHP_EOL;
				$output = preg_replace('#</head>#', addcslashes($stylesheets . '</head>', '\\$'), $output, 1);
			}

			// Reinsert internal styles
			if ($style) {

				// Convert to string
				$style = implode(PHP_EOL, $style);

				// Minify internal styles
				foreach([
					'#/\*(?:.(?!/)|[^\*](?=/)|(?<!\*)/)*\*/#s' => '', // Remove comments
					'#([a-zA-Z0-9 \#=",-:()\[\]]+\{\s*\}\s*)#' => '', // Remove empty selectors
					'#\s+#' => ' ', // Replace multiple whitespace
					'#\s*([,:;{}])\s*#' => '$1', // Remove whitespace around delimiters
					'#;}#' => '}', // Remove trailing semicolons before closing brackets
				] as $search => $replace) {
					$style = preg_replace($search, $replace, $style);
				}

				// Build integrity hash
				$checksum = hash('sha256', $style, true);

				// Prepare style tag
				$style = implode(PHP_EOL, [
					'<style nonce="'. security::$data['nonce'] .'" integrity="sha256-'. base64_encode($checksum) .'" crossorigin="anonymous">',
					$style,
					'</style>',
				]);

				// Insert style tag before </head>
				$output = preg_replace('#</head>#', addcslashes($style, '\\$') . PHP_EOL . '</head>', $output . PHP_EOL, 1);
			}

			// Reinsert external javascripts
			if ($javascripts) {
				$javascripts = implode(PHP_EOL, $javascripts) . PHP_EOL;
				$output = preg_replace('#</body>#is', addcslashes($javascripts .'</body>', '\\$'), $output, 1);
			}

			// Reinsert internal javascript
			if ($javascript) {

				// Convert to string
				// The deferred script bundles are executed after the parsing, so the inline scripts must wait for the DOM ready event
				$javascript = implode(PHP_EOL, [
					'(function() {',
					'	var run = function() {',
					'		waitFor(\'jQuery\', function($) {',
					implode(PHP_EOL . PHP_EOL, $javascript),
					'		});',
					'	};',
					'	if (document.readyState == \'loading\') {',
					'		document.addEventListener(\'DOMContentLoaded\', run);',
					'	} else {',
					'		run();',
					'	}',
					'})();',
				]);

				// Build integrity hash
				$checksum = hash('sha256', $javascript, true);

				// Prepare script tag
				$javascript = implode(PHP_EOL, [
					'<script nonce="'. security::$data['nonce'] .'" integrity="sha256-'. base64_encode($checksum) .'" crossorigin="anonymous">',
					$javascript,
					'</script>',
				]) . PHP_EOL;

				// Insert javascript before </body>
				$output = preg_replace('#</body>#is', addcslashes($javascript . '</body>', '\\$'), $output, 1);
			}

			// Static domain
			if ($static_domain = settings::get('static_domain')) {
				$output = preg_replace_callback('#"https?://'. preg_quote($_SERVER['HTTP_HOST'], '#') .'(/[^"]+\.(a?png|avif|bmp|css|eot|gif|ico|jpe?g|js|jxl|map|otf|png|svg|tiff?|ttf|woff2?)(\?[^"]+)?)"#', function($matches) use ($static_domain) {
					return '"'. rtrim($static_domain, '/') .$matches[1].'"';
				}, $output);
			}
		}

		public static function render() {

			// Preloading of resources
			foreach (self::$preloads as $link => $type) {
				header('Link: <'.$link.'>; rel=preload; as='.$type, false);
			}

			stats::start_watch('rendering');

			// Set view
			$_layout = new ent_view(match(route::$selected['endpoint'] ?? null) {
				'backend' => 'app://backend/template/layouts/'.self::$layout.'.inc.php',
				'frontend' => 'app://frontend/templates/'.settings::get('template').'/layouts/'.self::$layout.'.inc.php',
				default => 'app://frontend/templates/'.settings::get('template').'/layouts/'.self::$layout.'.inc.php',
			}, array_merge(self::$snippets, [
				'head_tags' => self::$head_tags,
				'style' => self::$style,
				'breadcrumbs' => breadcrumbs::render(),
				'notices' => notices::render(),
				'content' => self::$content,
				'foot_tags' => self::$foot_tags,
				'javascript' => self::$javascript,
				'important_notice' => settings::get('important_notice'),
				'theme' => !empty($_COOKIE['theme']) && in_array($_COOKIE['theme'], ['light', 'dark']) ? $_COOKIE['theme'] : null,
			]));

			// Prepare title
			if (!empty(self::$title)) {

				if (!is_array(self::$title)) {
					self::$title = [self::$title];
				}

				self::$title = array_filter(self::$title);
				$_layout->snippets['title'] = implode(' – ', array_reverse(self::$title));
			}

			// Add meta description
			if (!empty(self::$description)) {
				$_layout->snippets['head_tags'][] = '<meta name="description" content="'. f::escape_attr(self::$description) .'">';
			}

			// Add canonical URL
			if (!empty(self::$canonical)) {
				$_layout->snippets['head_tags'][] = '<link rel="canonical" href="'. f::escape_attr(self::$canonical) .'">';
			}

			// Add hreflang tags for multilingual support
			if (!empty(language::$languages)) {
				$hreflang_tags = [];
				foreach (language::$languages as $language) {
					if ($language['url_type'] == 'none') continue;
					$hreflang_tags[] = '<link rel="alternate" hreflang="'. f::escape_attr($language['code']) .'" href="'. f::escape_html(self::ilink(null, [], true, [], $language['code'])) .'">';
				}
				if (!empty($hreflang_tags)) {
					$default_lang = settings::get('store_language_code');
					$hreflang_tags[] = '<link rel="alternate" hreflang="x-default" href="'. f::escape_html(self::ilink(null, [], true, [], $default_lang)) .'">';
					$_layout->snippets['head_tags']['hreflang'] = implode(PHP_EOL, $hreflang_tags);
				}
			}

			// Prepare JSON Schema
			if (!empty(self::$schema)) {
				$_layout->snippets['head_tags']['schema_json'] = implode('', [
					'<script type="application/ld+json" nonce="'. security::$data['nonce'] .'">',
					f::format_json(self::$schema, false),
					'</script>',
				]);
			}

			// Prepare OpenGraph Tags
			if (!empty(self::$opengraph)) {
				$_layout->snippets['head_tags']['opengraph'] = implode(PHP_EOL, array_map(function($property, $content) {
					return '<meta property="og:'. f::escape_attr($property) .'" content="'. f::escape_attr($content) .'">';
				}, array_keys(self::$opengraph), self::$opengraph));
			}

			// Prepare internal styles
			if (!empty(self::$style)) {
				$_layout->snippets['head_tags'][] = implode(PHP_EOL, [
					'<style>',
					implode(PHP_EOL . PHP_EOL, self::$style),
					'</style>',
				]);
			}

			// Prepare console log
			if (!empty(self::$console)) {
				self::$javascript[] = implode(PHP_EOL, f::array_each(self::$console, fn($log) =>
					'console.'. $log['type'] .'("'. f::escape_attr($log['message']) .'", '. f::format_json($log['data'], '') .');'
				));
			}

			// Prepare internal javascript
			if (!empty(self::$javascript)) {
				$_layout->snippets['foot_tags'][] = implode(PHP_EOL, [
					'<script nonce="'. security::$data['nonce'] .'">',
					implode(PHP_EOL . PHP_EOL, self::$javascript),
					'</script>',
				]);
			}

			// Prepare snippets
			foreach ($_layout->snippets as $key => $snippet) {
				if (is_array($snippet)) {
					$_layout->snippets[$key] = implode(PHP_EOL, $snippet);
				}
			}

			$_layout->cleanup = true;

			$output = $_layout->render();

			self::optimize($output);

			stats::stop_watch('rendering');

			$output .= PHP_EOL . stats::render();

			return $output;
		}

		public static function add_csp(string $type, string|array $values): void {

			if (!isset(self::$csp[$type])) {
				self::$csp[$type] = [];
			}

			if (is_string($values)) {
				$values = f::string_split($values, ' ');
			}

			foreach ($values as $value) {
				if (!in_array($value, self::$csp[$type])) {
					self::$csp[$type][] = $value;
				}
			}
		}

		public static function add_head_tags(string|array $tags, ?string $key=''): void {

			if (is_array($tags)) {
				$tags = implode(PHP_EOL, $tags);
			}

			self::$head_tags[$key] = $tags;
		}

		public static function add_foot_tags(string|array $tags, ?string $key=''): void {

			if (is_array($tags)) {
				$tags = implode(PHP_EOL, $tags);
			}

			self::$foot_tags[$key] = $tags;
		}

		public static function load_style(string|array $resources, ?string $key=''): void {

			if (!is_array($resources)) {
				$resources = [$resources];
			}

			$styles = [];

			foreach ($resources as $resource) {
				if (preg_match('#^(app://|storage://|'. preg_quote(DOCUMENT_ROOT, '#') .')#', $resource)) {
					if (is_file($resource)) {
						$styles[] = '<link rel="stylesheet" nonce="'. security::$data['nonce'] .'" integrity="sha256-'. base64_encode(hash_file('sha256', $resource, true)) .'" crossorigin="anonymous" href="'. self::href_rlink($resource) .'">';
					} else {
						trigger_error('Stylesheet not found: '. $resource, E_USER_WARNING);
					}
				} else {
					$styles[] = '<link rel="stylesheet" nonce="'. security::$data['nonce'] .'" href="'. self::href_link($resource) .'">';
				}
			}

			self::$head_tags[$key] = implode(PHP_EOL, $styles);
		}

		public static function load_script(string|array $resources, ?string $key=''): void {

			if (!is_array($resources)) {
				$resources = [$resources];
			}

			$scripts = [];

			foreach ($resources as $resource) {
				if (preg_match('#^(app://|storage://|'. preg_quote(DOCUMENT_ROOT, '#') .')#', $resource)) {
					if (is_file($resource)) {
						$scripts[] = '<script defer src="'. self::href_rlink($resource) .'" nonce="'. security::$data['nonce'] .'" integrity="sha256-'. base64_encode(hash_file('sha256', $resource, true)) .'" crossorigin="anonymous"></script>';
					} else {
						trigger_error('Script not found: '. $resource, E_USER_WARNING);
					}
				} else {
					$scripts[] = '<script defer src="'. self::href_link($resource) .'" nonce="'. security::$data['nonce'] .'" cross-origin="anonymous"></script>';
				}
			}

			self::$foot_tags[$key] = implode(PHP_EOL, $scripts);
		}

		public static function add_script(string|array $lines, string $key=''): void {

			if (is_array($lines)) {
				$lines = implode(PHP_EOL, $lines);
			}

			if (!preg_match('#^( |\t)#', $lines)) {
				$lines = preg_replace('#^#m', "\t", $lines);
			}

			self::$javascript[$key] = $lines;
		}

		public static function add_style(string|array $lines, string $key=''): void {

			if (is_array($lines)) {
				$lines = implode(PHP_EOL, $lines);
			}

			if (!preg_match('#^( |\t)#', $lines)) {
				$lines = preg_replace('#^#m', "\t", $lines);
			}

			self::$style[$key] = $lines;
		}

		public static function add_preload(string $url, string $type=''): void {

			if (!$type) {
				$path = parse_url($url, PHP_URL_PATH);

				$type = match (true) {
					(preg_match('#\.(ttf|otf|woff2?)$#', $path)) => 'font',
					(preg_match('#\.(a?png|avif|gif|jpe?g|jxl|tiff?|webp)$#', $path)) => 'image',
					(preg_match('#\.css$#', $path)) => 'style',
					(preg_match('#\.js$#', $path)) => 'script',
				};
			}

			self::$preloads[$url] = $type;
		}

		// Send a message to the console
		public static function console(string $type, string $message, mixed $data=null): void {

			if (!in_array($type, ['debug', 'log', 'info', 'warn', 'error', 'table'])) {
				$type = 'log';
			}

			self::$console[] = [
				'type' => $type,
				'message' => $message,
				'data' => $data,
			];
		}

		public static function ilink(?string $resource=null, array|null $new_params=[], bool|array|null $inherit_params=null, array|null $skip_params=[], ?string $language_code=null): string {

			switch (true) {

				case ($resource === null):
					if ($inherit_params === null) $inherit_params = true;
					$resource = WS_DIR_APP . route::$request;
					break;

				case (preg_match('#^b:(.*)$#', $resource, $matches)):
					$resource = WS_DIR_APP . BACKEND_ALIAS .'/'. $matches[1];
					break;

				case (preg_match('#^f:(.*)$#', $resource, $matches)):
					$resource = WS_DIR_APP . $matches[1];
					break;

				default:
					$resource = match(route::$selected['endpoint'] ?? null) {
						'backend' => WS_DIR_APP . BACKEND_ALIAS .'/'. $resource,
						'frontend' => WS_DIR_APP . $resource,
						default => WS_DIR_APP . $resource,
					};
					break;
			}

			return (string)route::create_link($resource, $new_params, $inherit_params, $skip_params, $language_code, true);
		}

		public static function href_ilink(?string $resource=null, array $new_params=[], bool|array|null $inherit_params=null, array|null $skip_params=[], ?string $language_code=null): string {
			return f::escape_attr(self::ilink($resource, $new_params, $inherit_params, $skip_params, $language_code));
		}

		public static function link(?string $path=null, array|null $new_params=[], bool|array|null $inherit_params=null, array|null $skip_params=[], ?string $language_code=null): string {

			if (!$path) {
				$path = strtok($_SERVER['REQUEST_URI'], '?'); // Don't rely on parse_url(..., PHP_URL_PATH) as it can be spoofed by the client.

				if ($inherit_params === null) {
					$inherit_params = true;
				}
			}

			if (preg_match('#^(app://|storage://|'. preg_quote(DOCUMENT_ROOT, '#') .')#', $path)) {
				$path = f::file_webpath($path);
			}

			return (string)route::create_link($path, $new_params, $inherit_params, $skip_params, $language_code, false);
		}

		public static function href_link(?string $path=null, array|null $new_params=[], bool|array|null $inherit_params=null, array|null $skip_params=[], ?string $language_code=null): string {
			return f::escape_attr(self::link($path, $new_params, $inherit_params, $skip_params, $language_code));
		}

		public static function rlink(?string $resource, array|null $new_params=[], bool|array|null $inherit_params=null, array|null $skip_params=[]): string {

			if (!$resource) {
				return '';
			}

			if (preg_match('#^app://#', $resource)) {
				$webpath = preg_replace('#^app://#', WS_DIR_APP, $resource);

			} else if (preg_match('#^storage://#', $resource)) {
				$webpath = preg_replace('#^storage://#', WS_DIR_STORAGE, $resource);

			} else {
				$webpath = preg_replace('#^'. preg_quote(DOCUMENT_ROOT, '#') .'#', '', str_replace('\\', '/', $resource));
			}

			if (is_file($resource)) {
				$new_params = array_merge(['_' => filemtime($resource)], $new_params);
			}

			return self::link($webpath, $new_params, $inherit_params, $skip_params);
		}

		public static function href_rlink(?string $resource, array|null $new_params=[], bool|array|null $inherit_params=null, array|null $skip_params=[]): string {
			return f::escape_attr(self::rlink($resource, $new_params, $inherit_params, $skip_params));
		}
	}
