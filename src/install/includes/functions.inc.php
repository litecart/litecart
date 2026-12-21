<?php

	/*
		Render the installer output as plain text. The steps emit markup
		for the web view, but the operation output is plain text in the web
		monitor as well as in the CLI, so the markup is reduced to text.
		Status spans are ANSI colored when the output goes to a terminal;
		non-TTY destinations (pipes, file redirects, CI logs without color
		support) get plain text so log files stay clean.
	*/
	function install_text(string $html): string {

		static $is_tty = null;

		if ($is_tty === null) {
			$is_tty = function_exists('stream_isatty') && defined('STDOUT') && @stream_isatty(STDOUT);
		}

		if ($is_tty) {
			$html = preg_replace('#<span class="ok">(.*?)</span>#s', "\033[32m$1\033[0m", $html);
			$html = preg_replace('#<span class="warning">(.*?)</span>#s', "\033[33m$1\033[0m", $html);
			$html = preg_replace('#<span class="error">(.*?)</span>#s', "\033[31m$1\033[0m", $html);
		}

		// Tags are stripped before entities are decoded, so markup that was
		// escaped for the web view is restored as text instead of vanishing.
		return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
	}

	/*
		Send the pending output to the client. Registered as a tick function so
		the operation output reaches the browser and the terminal while the
		operation runs, the way a tail -f view does.
	*/
	function install_stream_flush(): void {

		if (ob_get_level() > 0) {
			@ob_flush();
		}

		@flush();
	}

	/*
		Prepare the response for the operation output. The output is plain
		text, streamed to the monitor frame in the web and to the terminal in
		the CLI.
	*/
	function install_output_start(): void {

		if (!is_cli()) {
			header('Content-Type: text/plain; charset=UTF-8');
			header('X-Accel-Buffering: no');
			header('Cache-Control: no-cache, no-store, must-revalidate');
		}

		// Compression would hold the output back in the deflate buffer
		ini_set('zlib.output_compression', '0');

		// Write the output as it is produced
		register_tick_function('install_stream_flush');
	}

	function br($output) {
		if (is_array($output)) {
			echo implode('<br>' . PHP_EOL, $output);
		} else {
			echo $output;
		}
		echo '<br>' . PHP_EOL;
	}

	function return_bytes($string) {
		sscanf($string, '%u%c', $number, $suffix);
		if (isset($suffix)) {
			$number = $number * pow(1024, strpos(' KMG', strtoupper($suffix)));
		}
		return $number;
	}

	function perform_action($action, $payload, $on_error='skip') {

		// The core: prefix marks app code and app defaults, which are skipped in SaaS mode
		if (strpos($action, 'core:') === 0) {

			if (defined('DISABLE_CORE_MIGRATIONS') && filter_var(DISABLE_CORE_MIGRATIONS, FILTER_VALIDATE_BOOLEAN)) {
				return;
			}

			$action = substr($action, 5);
		}

		switch ($action) {

			case 'copy':

				foreach ($payload as $source => $target) {

					$source = file_realpath($source);
					$target = file_realpath($target);

					if (defined('DISABLE_CORE_MIGRATIONS') && filter_var(DISABLE_CORE_MIGRATIONS, FILTER_VALIDATE_BOOLEAN)) {
						if (!preg_match('#^'. preg_quote(FS_DIR_STORAGE, '#') .'#', $target)) continue;
					}

					br('Copying files from '. preg_replace('#^'. preg_quote(FS_DIR_APP, '#') .'#', '', $source) .' to '. preg_replace('#^'. preg_quote(FS_DIR_APP, '#') .'#', '', $target) . '...' . PHP_EOL);

					$results = [];

					if (!file_xcopy($source, $target, false, $results)) {

						foreach ($results as $file => $result) {

							echo preg_replace('#^'. preg_quote(FS_DIR_APP, '#') .'#', '', $file);

							if ($result) br('<span class="ok">[OK]</span>');

							if ($on_error == 'skip') {
								br(' <span class="warning">[Skipped]</span>');
							} else {
								br(' <span class="error">[Failed]</span>');
								exit;
							}
						}
					}
				}

				break;

			case 'custom':

				foreach ($payload as $source => $operations) {

					if (defined('DISABLE_CORE_MIGRATIONS') && filter_var(DISABLE_CORE_MIGRATIONS, FILTER_VALIDATE_BOOLEAN)) {
						if (!preg_match('#^'. preg_quote(FS_DIR_STORAGE, '#') .'#', $source)) continue;
					}

					$results = [];

					if (!$files = file_search($source)) {
						$results[] = false;
					}

					foreach ($files as $file) {

						br('Performing custom actions on ' . preg_replace('#^'. preg_quote(FS_DIR_APP, '#') .'#', '', $file) .'...');

						foreach ($operations as $i => $operation) {

							echo '  - Operation '. $i +1;

							$result = $operation($file);

							if ($result) {
								br([
									' <span class="ok">[OK]</span>',
									'',
								]);

							} else if ($on_error == 'skip') {
								br([
									' <span class="warning">[Skipped]</span>',
									'',
								]);

							} else {
								br([
									' <span class="error">[Failed]</span>',
									'',
								]);
								exit;
							}

							$results[] = $result;
						}
					}
				}

				break;

			case 'delete':

				foreach ($payload as $source) {

					if (defined('DISABLE_CORE_MIGRATIONS') && filter_var(DISABLE_CORE_MIGRATIONS, FILTER_VALIDATE_BOOLEAN)) {
						if (!preg_match('#^'. preg_quote(FS_DIR_STORAGE, '#') .'#', $source)) continue;
					}

					br('Deleting '. preg_replace('#^'. preg_quote(FS_DIR_APP, '#') .'#', '', $source) .'...');

					$results = [];

					if (!file_delete($source, true, $results)) {

						foreach ($results as $file => $result) {

							if (!$result) {

								echo '  - '. preg_replace('#^'. preg_quote(FS_DIR_APP, '#') .'#', '', $file);

								if ($on_error == 'skip') {
									br(' <span class="warning">[Skipped]</span>');
								} else {
									br(' <span class="error">[Failed]</span>');
									exit;
								}
							}
						}
					}
				}

				break;

			case 'move':
			case 'rename':

				foreach ($payload as $source => $target) {

					if (defined('DISABLE_CORE_MIGRATIONS') && filter_var(DISABLE_CORE_MIGRATIONS, FILTER_VALIDATE_BOOLEAN)) {
						if (!preg_match('#^'. preg_quote(FS_DIR_STORAGE, '#') .'#', $source)) continue;
					}

					br('Moving '. preg_replace('#^'. preg_quote(FS_DIR_APP, '#') .'#', '', $source) .' to '. preg_replace('#^'. preg_quote(FS_DIR_APP, '#') .'#', '', $target) .'...');

					$results = [];

					if (!file_move($source, $target, false, $results)) {

						foreach ($results as $file => $result) {

							if (!$result) {

								echo '  - '. preg_replace('#^'. preg_quote(FS_DIR_APP, '#') .'#', '', $file);

								if ($on_error == 'skip') {
									br(' <span class="warning">[Skipped]</span>');
								} else {
									br(' <span class="error">[Failed]</span>');
									exit;
								}
							}
						}
					}
				}

				break;

				case 'mkdir':

					foreach ($payload as $source) {
						mkdir($source, 02775, true);
					}
					break;

				case 'modify':

					foreach ($payload as $source => $operations) {

						if (defined('DISABLE_CORE_MIGRATIONS') && filter_var(DISABLE_CORE_MIGRATIONS, FILTER_VALIDATE_BOOLEAN)) {
							if (!preg_match('#^'. preg_quote(FS_DIR_STORAGE, '#') .'#', $source)) continue;
						}

						$results = [];

						if (!$files = file_search($source)) {
							$results[] = false;
						}

						foreach ($files as $file) {

							br('Modifying ' . preg_replace('#^'. preg_quote(FS_DIR_APP, '#') .'#', '', $source) .'...');

							$contents = file_get_contents($file);
							$contents = preg_replace('#(\r\n?|\n)#u', PHP_EOL, $contents);

							foreach ($operations as $i => $operation) {

								if (!empty($operation['regex'])) {
									$contents = preg_replace($operation['search'], $operation['replace'], $contents, -1, $count);
								} else {
									$contents = str_replace($operation['search'], $operation['replace'], $contents, $count);
								}

								if (!$count) {
									echo '  - Operation #'. $i+1;

									if ($on_error == 'skip') {
										br(' <span class="warning">[Skipped]</span>');

									} else {
										br([
											' <span class="error">[Failed]</span>',
											'  Search: ' . $operation['search'],
											'  Replace: ' . $operation['replace'],
											'',
										]);
										exit;
									}
								}

								$results[] = file_put_contents($file, $contents);
							}
						}
					}

					break;

			default:
				throw new Error("Unknown action ($action)");
		}
	}

	/*
		Returns true when the installation is marked complete.
		A present storage/install.lock file is authoritative; file size and
		contents are irrelevant — only existence counts.
	*/
	function install_is_locked() {
		return is_file(FS_DIR_STORAGE . 'config.inc.php');
	}

	// Terminate the request if an existing installation is detected
	function install_reject_locked() {

		// $argv is not visible in function scope, the global copy is
		if (is_cli() && in_array('--force', $GLOBALS['argv'] ?? [])) {
			return;
		}

		if (!is_cli() && !headers_sent()) {
			http_response_code(403);
			header('Content-Type: text/plain; charset=UTF-8');
		}

		echo 'Existing installation detected. Go to upgrade.php instead or remove storage/config.inc.php to reinstall.' . PHP_EOL;
		exit;
	}

	// Sanitize installer client IP input for config rendering.
	function install_sanitise_client_ip(string $client_ip): string {
		return filter_var($client_ip, FILTER_VALIDATE_IP) ?: '127.0.0.1';
	}

	// Render install config from template with safely escaped placeholder values.
	function install_render_config(string $template_path, array $values): string {

		if (!is_file($template_path)) {
			throw new Exception('Could not read config template at ' . $template_path);
		}

		$template = file_get_contents($template_path);

		if ($template === false) {
			throw new Exception('Could not read config template at ' . $template_path);
		}

		$escaped_values = [];
		foreach ($values as $key => $value) {
			$escaped_values['{'. $key .'}'] = addcslashes((string)$value, "\\\\'");
		}

		return strtr($template, $escaped_values);
	}
