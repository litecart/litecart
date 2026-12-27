<?php

	class http_client {

		public $follow_redirects = false;
		public $max_redirects = 5;
		public $timeout = 20;
		public $last_request;
		public $last_response;
		public static $stats = [
			'duration' => 0,
			'requests' => 0,
		];

		public function set_timeout(int $timeout): self {
			$this->timeout = $timeout;
			return $this;
		}

		public function call(string $method, string $url='', mixed $data=null, array $headers=[], bool $asynchronous=false, int $redirects=0): string|bool {

			$this->last_request = [];
			$this->last_response = [];

			$parts = parse_url($url);

			if (empty($parts['host'])) {
				trigger_error('No host to connect to', E_USER_WARNING);
				return false;
			}

			if (!$method) {
				$method = 'GET';
			}

			if (empty($parts['scheme']) || $parts['scheme'] == 'http') {
				$parts['scheme'] = 'tcp';
			} else if ($parts['scheme'] == 'https') {
				$parts['scheme'] = 'ssl';
			}

			if (empty($parts['port'])) {
				$parts['port'] = ($parts['scheme'] == 'ssl') ? 443 : 80;
			}

			if (empty($parts['path'])) {
				$parts['path'] = '/';
			}

			if (!empty($parts['user']) && empty($headers['Authorization'])) {
				$headers['Authorization'] = 'Basic ' . base64_encode($parts['user'] . ':' . ($parts['pass'] ?? ''));
			}

			if (empty($headers['User-Agent'])) {
				$headers['User-Agent'] = PLATFORM_NAME.'/'.PLATFORM_VERSION;
			}

			if (empty($headers['Content-Type']) && !empty($data)) {
				$headers['Content-Type'] = 'application/x-www-form-urlencoded';
			}

			if (!empty($data)) {

				// Process data for GET/HEAD requests
				if (in_array($method, ['GET', 'HEAD'])) {

					switch (true) {

						case is_array($data):
							$parts['query'] = (isset($parts['query']) ? $parts['query'] . '&' : '') . http_build_query($data);
							break;

						case is_object($data):

							// Objects are no longer accepted by http_build_query() as of PHP 8.6
							$to_array = function(mixed $value) use (&$to_array): mixed {
								if (is_object($value)) $value = get_object_vars($value);
								if (is_array($value)) {
									foreach ($value as $key => $item) {
										$value[$key] = $to_array($item);
									}
								}
								return $value;
							};

							$parts['query'] = (isset($parts['query']) ? $parts['query'] . '&' : '') . http_build_query($to_array($data));
							break;

						case is_string($data):
							$parts['query'] = (isset($parts['query']) ? $parts['query'] . '&' : '') . $data;
							break;

						default:
							trigger_error('Unknown data type for GET/HEAD request', E_USER_WARNING);
							break;
					}

					$data = '';

				} else {

					// Encode data for other request methods
					if (is_array($data)) {
						switch (true) {

							case (preg_match('#(application|text)/json#i', $headers['Content-Type'])):
								$data = f::format_json($data, "\t");
								break;

							case (preg_match('#application/x-www-form-urlencoded#i', $headers['Content-Type'])):
								$data = http_build_query($data);
								break;

							default:
								trigger_error('Unknown Content-Type for data encoding: '. $headers['Content-Type'], E_USER_WARNING);
								$data = http_build_query($data);
								break;
						}
					}

					if (empty($headers['Content-Length'])) {
						$headers['Content-Length'] = strlen($data);
					}
				}
			}

			if (empty($headers['Connection'])) {
				$headers['Connection'] = 'Close';
			}

			$request_headers = implode("\r\n", [
				"$method $parts[path]" . ((isset($parts['query'])) ? '?' . $parts['query'] : '') ." HTTP/1.1",
				"Host: $parts[host]",
				'', // End of headers
			]);

			foreach ($headers as $key => $value) {
				$request_headers .= "$key: $value\r\n";
			}

			$timestamp = microtime(true);

			$this->last_request = [
				'timestamp' => time(),
				'headers' => $request_headers,
				'body' => $data,
			];

			$this->last_response = [
				'timestamp' => null,
				'status_code' => null,
				'headers' => null,
				'body' => null,
				'duration' => null,
				'bytes' => null,
			];

			// On Windows the script time limit counts real time, so the socket timeout must stay below it. On Unix it counts CPU time, which a blocking read does not consume.
			$max_execution_time = (int)ini_get('max_execution_time');
			$socket_timeout = $this->timeout;

			if ($max_execution_time > 0 && PHP_OS_FAMILY === 'Windows') {
				$request_start = defined('SCRIPT_TIMESTAMP_START') ? SCRIPT_TIMESTAMP_START : (float)($_SERVER['REQUEST_TIME_FLOAT'] ?? $timestamp);
				$script_time_left = $max_execution_time - (int)(microtime(true) - $request_start) - 2;
				$socket_timeout = max(1, min($socket_timeout, $script_time_left));
			}

			// A host that cannot be reached is a normal outcome for an external
			// service, so the failure is reported through the return value only.
			// The connect is given the same timeout as the read, or an
			// unreachable host blocks the request until the script time limit kills it.
			if (!$socket = @stream_socket_client(strtr('scheme://host:port', $parts), $errno, $errstr, $socket_timeout)) {
				return false;
			}

			if ($asynchronous) {
				stream_set_blocking($socket, false);

				$request = $request_headers . "\r\n" . $data;
				$sent = 0;
				while ($sent < strlen($request)) {
					$bytes = @fwrite($socket, substr($request, $sent));
					if ($bytes === false) {
						fclose($socket);
						return false;
					}
					if ($bytes === 0) {
						$read = [];
						$write = [$socket];
						$except = [];
						if (@stream_select($read, $write, $except, 0, 100000) !== 1 || (microtime(true) - $timestamp) > $this->timeout) {
							fclose($socket);
							return false;
						}
						continue;
					}
					$sent += $bytes;
				}

				fclose($socket);
				self::$stats['duration'] += microtime(true) - $timestamp;
				self::$stats['requests']++;
				return true;
			}

			stream_set_timeout($socket, $socket_timeout);

			fwrite($socket, $request_headers . "\r\n" . $data);

			// The head is read line by line, because the head is lines
			$response = '';

			while (!feof($socket) && strpos($response, "\r\n\r\n") === false) {

				// The read is silenced, because the reset is the doing of the
				// peer and not a defect of the shop
				$line = @fgets($socket);

				if ($line === false) {
					$meta = stream_get_meta_data($socket);
					if (!empty($meta['timed_out'])) {
						trigger_error('Timeout during retrieval', E_USER_WARNING);
						return false;
					}
					break; // Connection closed by the remote
				}

				$response .= $line;

				if ((microtime(true) - $timestamp) > $this->timeout) {
					trigger_error('Timeout during retrieval', E_USER_WARNING);
					return false;
				}
			}

			$header_end = strpos($response, "\r\n\r\n");

			// A connection that broke before the response was complete is not a
			// response, and the failure is reported through the return value only
			if ($header_end === false || !preg_match('#HTTP/\d(\.\d)?\s(\d{3})#', $response, $matches)) {
				return false;
			}

			$response_headers = substr($response, 0, $header_end + 2);
			$status_code = $matches[2];

			// The length of the body is known from the head, and a body of a known
			// length is read by that length, because a body without a line break
			// would keep a line based read waiting for a close that never comes
			$chunked = (bool)preg_match('#Transfer-Encoding:\s?Chunked#i', $response_headers);
			$body_length = null;

			if (!$chunked && preg_match('#Content-Length:\s*(\d+)#i', $response_headers, $length_match)) {
				$body_length = (int)$length_match[1];
			}

			$response_body = '';
			$complete = false;

			while (!feof($socket) && !$complete) {

				$chunk = @fread($socket, 8192);

				if ($chunk === false || $chunk === '') {
					$meta = stream_get_meta_data($socket);
					if (!empty($meta['timed_out'])) {
						trigger_error('Timeout during retrieval', E_USER_WARNING);
						return false;
					}
					break; // Connection closed by the remote
				}

				$response_body .= $chunk;

				if ($chunked) {
					// A chunked body ends with a chunk of no size
					$complete = str_starts_with($response_body, "0\r\n") || str_contains($response_body, "\r\n0\r\n");
				} else if ($body_length !== null) {
					$complete = strlen($response_body) >= $body_length;
				}

				if ((microtime(true) - $timestamp) > $this->timeout) {
					trigger_error('Timeout during retrieval', E_USER_WARNING);
					return false;
				}
			}

			// The body is cut to its length, because the read can carry the start of the next response with it
			if ($body_length !== null) {
				$response_body = substr($response_body, 0, $body_length);
			}

			// Decode chunked data
			if ($chunked) {
				$response_body = $this->http_decode_chunked_data($response_body);
			}

			fclose($socket);

			self::$stats['duration'] += microtime(true) - $timestamp;

			$this->last_response = [
				'timestamp' => time(),
				'status_code' => $status_code,
				'headers' => $response_headers,
				'body' => $response_body,
				'duration' => round(microtime(true) - $timestamp, 3),
				'bytes' => strlen($response_headers . "\r\n" . $response_body),
			];

			// Redact sensitive headers before logging
			$redacted_request_headers = preg_replace('#^(Authorization:\s*).*$#mi', '$1[REDACTED]', $this->last_request['headers']);

			file_put_contents('storage://logs/http_request_last-'. $parts['host'] .'.log', implode("\r\n", [
				'##'. str_pad(' ['. date('Y-m-d H:i:s', $this->last_request['timestamp']) .'] Request ', 70, '#', STR_PAD_RIGHT),
				'',
				$redacted_request_headers,
				$this->last_request['body'],
				'',
				'##'. str_pad(' ['. date('Y-m-d H:i:s', $this->last_response['timestamp']) .'] Response — '. $this->last_response['bytes'] .' bytes transferred in '. $this->last_response['duration'] .' s ', 72, '#', STR_PAD_RIGHT),
				'',
				$this->last_response['headers'],
				$this->last_response['body'],
			]));

			self::$stats['requests']++;

			// Redirect
			if (in_array($status_code, [301, 302, 303, 307, 308])) {

				if (!$this->follow_redirects) {
					trigger_error('Destination is redirecting to another destination but follow_redirects is disabled', E_USER_WARNING);
					return false;
				}

				if ($redirects >= $this->max_redirects) {
					trigger_error('Too many redirects', E_USER_WARNING);
					return false;
				}

				$redirect_url = preg_match('#^Location:\s*(.*?)\r?$#mi', $response_headers, $location_match) ? trim($location_match[1]) : '';

				if ($redirect_url === '') {
					trigger_error('Destination is redirecting to a null destination', E_USER_WARNING);
					return false;
				}

				// A location without a host is relative to the host that redirected
				$redirect_scheme = ($parts['scheme'] == 'ssl') ? 'https' : 'http';
				$redirect_port = (($parts['scheme'] == 'ssl' && $parts['port'] != 443) || ($parts['scheme'] == 'tcp' && $parts['port'] != 80)) ? ':'. $parts['port'] : '';

				if (str_starts_with($redirect_url, '//')) {
					$redirect_url = $redirect_scheme .':'. $redirect_url;
				} else if (str_starts_with($redirect_url, '/')) {
					$redirect_url = $redirect_scheme .'://'. $parts['host'] . $redirect_port . $redirect_url;
				}

				// A credential is not carried to another host
				$redirect_parts = parse_url($redirect_url);

				if (!empty($redirect_parts['host']) && strcasecmp($redirect_parts['host'], $parts['host']) !== 0) {
					foreach (array_keys($headers) as $header_name) {
						if (strcasecmp($header_name, 'Authorization') === 0) unset($headers[$header_name]);
					}
				}

				if (in_array($status_code, [307, 308]) && $method != 'HEAD') {
					return $this->call($method, $redirect_url, $data, $headers, false, $redirects + 1);
				}

				// A redirected request with a body is repeated as a GET of the new destination
				foreach (array_keys($headers) as $header_name) {
					if (in_array(strtolower($header_name), ['content-type', 'content-length'])) unset($headers[$header_name]);
				}

				return $this->call($method === 'HEAD' ? 'HEAD' : 'GET', $redirect_url, '', $headers, false, $redirects + 1);
			}

			return $response_body;
		}

		public function http_decode_chunked_data(string $data): string {

			for ($result = ''; $data; $data = trim($data)) {
				$position = strpos($data, "\r\n");
				$length = (int)hexdec(substr($data, 0, $position));
				$result .= substr($data, $position + 2, $length);
				$data = substr($data, $position + 2 + $length);
			}

			return $result;
		}
	}
