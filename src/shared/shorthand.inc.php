<?php

	// Shorthand f:: for functions:: (class_alias() doesn't work here)
	class f {
		public static function __callstatic($function, $arguments) {
			if (!class_exists('functions', true)) {
				require __DIR__.'/nodes/nod_functions.inc.php';
			}
			return forward_static_call(['functions', $function], ...$arguments);
		}
	}

	// Shorthand sql() for database::query() e.g. sql("SELECT * FROM table WHERE id = :id", $input)->fetch_all();
	function sql(...$args) {
		return forward_static_call_array(['database', 'query'], $args);
	}

	// Shorthand sqlp() for database::prepare() e.g. sqlp("SELECT * FROM table WHERE id = :id")->bind(...)->fetch();
	function sqlp(...$args) {
		return forward_static_call_array(['database', 'prepare'], $args);
	}

	// Shorthand t() for language::translate()
	function t(...$args) {
		return forward_static_call_array(['language', 'translate'], $args);
	}

	// Shorthand multiline() for imploding an array of strings with newlines
	function multiline(...$lines) {
		return implode(PHP_EOL, $lines);
	}

	// Redirect to a URL and stop script execution
	function redirect($url=null, $status_code=null) {

		if (!$url) {
			$url = $_SERVER['REQUEST_URI'];
		}

		if ($status_code === null) {
			if (file_get_contents('php://input')) {
				$status_code = 303; // See Other
			} else {
				$status_code = 302; // Found
			}
		}

		if (!in_array($status_code, [301, 302, 303, 307, 308])) {
			trigger_error('Unsupported response status code for redirect ('. (int)$status_code .')');
		}

		header('Location: '. $url, true, $status_code);
		exit;
	}

	// Stop script execution and reload the current page
	function reload($status_code=null) {
		redirect($_SERVER['REQUEST_URI'], $status_code);
		exit;
	}

	function reverse_dns(?string $ip): string {

		static $cache = [];
		static $pending = [];
		static $failed = [];
		static $registered = false;
		static $loaded = [];

		if (!$ip) {
			return '';
		}

		if (isset($cache[$ip])) {
			return $cache[$ip]['hostname'];
		}

		// A lookup that ran out of time is remembered for the rest of the request only
		if (isset($failed[$ip])) {
			return '';
		}

		if (!filter_var($ip, FILTER_VALIDATE_IP)) {
			return '';
		}

		$ttl = 2592000;

		// The cache is kept in shards, so a request only reads and writes the slice that holds the addresses it looks up
		$dir = defined('FS_DIR_STORAGE') ? rtrim(FS_DIR_STORAGE, '/\\') .'/cache/reverse_dns' : '';

		$shard = substr(md5($ip), 0, 2);

		// A shard that holds more addresses than this drops the ones that expire first
		$max_entries = 2000;

		if ($dir !== '' && !isset($loaded[$shard])) {

			$loaded[$shard] = true;

			$file = $dir .'/'. $shard .'.csv';

			if (is_file($file)) {
				$now = time();
				$written = filemtime($file);
				$handle = @fopen($file, 'r');

				if ($handle) {

					while (($line = fgets($handle)) !== false) {

						$parts = explode(',', trim($line), 3);

						if (count($parts) != 3 || !is_numeric($parts[2])) continue;

						$expires = $written + (int)$parts[2];

						if ($expires <= $now) continue;

						$cache[$parts[0]] = ['hostname' => $parts[1], 'expires' => $expires];
					}

					fclose($handle);
				}
			}
		}

		if (isset($cache[$ip])) {
			return $cache[$ip]['hostname'];
		}

		$timeout = defined('REVERSE_DNS_TIMEOUT') ? (int)REVERSE_DNS_TIMEOUT : 500;

		// A PTR lookup can take seconds, so it is run in a child process with a hard deadline
		$hostname = null;
		$child = null;
		$sockets = null;

		if (function_exists('pcntl_fork') && function_exists('posix_kill') && function_exists('stream_socket_pair')) {

			$sockets = @stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);

			if ($sockets !== false) {

				$child = pcntl_fork();

				if ($child === -1) {
					fclose($sockets[0]);
					fclose($sockets[1]);
					$sockets = null;
					$child = null;
				}
			}
		}

		if ($child === null) {

			// Without pcntl the resolver call cannot be interrupted, so it runs in a helper process
			$hostname = null;
			$helper_ran = false;

			// The helper uses the timeout and getent commands, which are not available on Windows
			if (function_exists('proc_open') && DIRECTORY_SEPARATOR !== '\\') {

				$null = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';

				$descriptors = [
					0 => ['pipe', 'r'],
					1 => ['pipe', 'w'],
					2 => ['file', $null, 'w'],
				];

				$started = microtime(true);

				$process = @proc_open(['timeout', '-k', '1', (string)($timeout / 1000), 'getent', 'hosts', $ip], $descriptors, $pipes);

				if (is_resource($process)) {

					$helper_ran = true;

					fclose($pipes[0]);
					$output = trim(stream_get_contents($pipes[1]));
					fclose($pipes[1]);

					$status = proc_get_status($process);
					$exitcode = (int)($status['exitcode'] ?? -1);

					if ($status['running']) @proc_terminate($process);

					@proc_close($process);

					// getent exits with 0 for a hostname and 2 when the address has none, but the time it took tells a cut off lookup from an answer that came straight back
					if ($exitcode === 127) {

						// The helper command is not installed, so the resolver call has to run inline
						$helper_ran = false;

					} else if ($output !== '') {

						$parts = preg_split('#\s+#', $output);

						$hostname = $parts[1] ?? $ip;

					} else if ($exitcode === 124 || (microtime(true) - $started) >= ($timeout / 1000)) {

						// The lookup was cut off, so it tells us nothing about the address
						$hostname = null;

					} else if ($exitcode === 2) {

						// The resolver answered without a name, so the address has none
						$hostname = $ip;

					} else {
						$hostname = $ip;
					}
				}
			}

			if (!$helper_ran) {

				// No helper process available, the resolver call has to run inline
				$hostname = gethostbyaddr($ip);
			}

		} else if ($child === 0) {

			// Child process: hand the result back and die without running any shutdown handlers
			fclose($sockets[0]);
			$hostname = gethostbyaddr($ip);
			@fwrite($sockets[1], ($hostname === false ? '' : $hostname) . "\n");
			@fclose($sockets[1]);
			posix_kill(getmypid(), SIGKILL);
			exit;

		} else {

			// Parent process: read the result, but never wait longer than the timeout
			fclose($sockets[1]);
			stream_set_blocking($sockets[0], false);

			$deadline = microtime(true) + ($timeout / 1000);

			while (true) {

				$remaining = $deadline - microtime(true);

				if ($remaining <= 0) break;

				$read = [$sockets[0]];
				$write = null;
				$except = null;
				$seconds = (int)$remaining;
				$microseconds = (int)(($remaining - $seconds) * 1000000);

				if (@stream_select($read, $write, $except, $seconds, $microseconds) === false) break;
				if (!$read) break;

				$data = fread($sockets[0], 4096);

				if ($data === false || $data === '') break;

				$hostname = trim($data);

				break;
			}

			fclose($sockets[0]);

			// Stop the child process, it is not needed anymore
			@posix_kill($child, SIGKILL);
			pcntl_waitpid($child, $status);
		}

		// A lookup that ran out of time tells us nothing, so it is not cached
		if ($hostname === false || $hostname === null || $hostname === '') {

			$failed[$ip] = true;

			return '';
		}

		$cache[$ip] = ['hostname' => $hostname, 'expires' => time() + $ttl];

		if ($dir === '') {
			return $hostname;
		}

		$pending[$shard][$ip] = $cache[$ip];

		if (!$registered) {

			$registered = true;

			register_shutdown_function(function() use (&$pending, $dir, $max_entries) {

				if (!$pending) return;

				$now = time();

				if (!is_dir($dir)) @mkdir($dir, 0777, true);

				foreach ($pending as $shard => $new_entries) {
					$file = $dir .'/'. $shard .'.csv';

					// Merge with the entries written by concurrent requests instead of overwriting them
					if ($handle = @fopen($file, 'c+')) {

						flock($handle, LOCK_EX);

						clearstatcache(true, $file);
						$written = filemtime($file);

						$entries = [];

						while (($line = fgets($handle)) !== false) {
							$parts = explode(',', trim($line), 3);
							if (count($parts) != 3 || !is_numeric($parts[2])) continue;
							$expires = $written + (int)$parts[2];
							if ($expires <= $now) continue;
							$entries[$parts[0]] = ['hostname' => $parts[1], 'expires' => $expires];
						}

						foreach ($new_entries as $ip => $entry) {
							$entries[$ip] = $entry;
						}

						// The oldest entries are dropped when there are too many, so a shard keeps a size that stays cheap to read and to rewrite
						if (count($entries) > $max_entries) {
							uasort($entries, function($a, $b) {
								return $b['expires'] <=> $a['expires'];
							});
							$entries = array_slice($entries, 0, $max_entries, true);
						}

						$lines = [];

						foreach ($entries as $ip => $entry) {
							$lines[] = $ip .',' . $entry['hostname'] .',' . max(0, $entry['expires'] - $now);
						}

						ftruncate($handle, 0);
						rewind($handle);
						fwrite($handle, implode(PHP_EOL, $lines) . PHP_EOL);
						fflush($handle);

						flock($handle, LOCK_UN);
						fclose($handle);
					}
				}
			});
		}

		return $hostname;
	}

	// Checks if variables are not set, null, (bool)false, (int)0, (float)0, (string)"", (string)"0", (string)"0.00", (array)[], or array with nil nodes
	function nil(&...$args) { // ... as of PHP 5.6

		foreach ($args as $arg) {

			if (is_array($arg)) {
				foreach ($arg as $node) {
					if (!nil($node)) return !1;
				}
			}

			if (!empty($arg) || (is_numeric($arg) && (float)$arg != 0)) {
				return !1;
			}
		}

		return !0;
	}

	// Check if variable indicates a truthy value
	function is_true($string) {
		//return (!empty($string) && preg_match('#^(1|true|yes|on|active|enabled)$#i', $string));
		return filter_var($string, FILTER_VALIDATE_BOOLEAN);
	}

	// Check if variable indicates a falsy value
	function is_false($string) {
		//return (empty($string) || preg_match('#^(|0|false|no|none|off|inactive|disabled)$#i', $string));
		return !filter_var($string, FILTER_VALIDATE_BOOLEAN);
	}

	function is_binary($string) {
		return preg_match('#[^\x09\x0A\x0D\x20-\x7E]#', $string) === 1;
	}

	function is_cli() {
		return !empty($_SERVER['SERVER_SOFTWARE']) && $_SERVER['SERVER_SOFTWARE'] == 'CLI';
	}

	// Attempt to determine if the request was loaded via JavaScript
	function is_ajax_request() {

		// Using sec-fetch-mode header
		// https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Sec-Fetch-Mode
		if (isset($_SERVER['HTTP_SEC_FETCH_MODE']) && strtolower($_SERVER['HTTP_SEC_FETCH_MODE']) != 'navigate') {
			return true;
		}

		// Using X-Requested-With header
		if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
			return true;
		}

		return false;
	}

	// Output any variable to the browser console
	function console_dump(...$vars) { // ... as of PHP 5.6
		foreach ($vars as $var) {

			// Determine if output can be shown as a table
			if (is_array($var) && count($var) > 0 && array_reduce($var, function($carry, $item) { return $carry || (is_array($item) && count($item) > 0); }, false)) {
				echo '<script>console.table('. json_encode($var, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) .');</script>';
				continue;
			}

			// Output as regular log
			echo '<script>console.log('. json_encode($var, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) .');</script>';
		}
	}
