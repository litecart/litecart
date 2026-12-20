<?php

	function file_copy(string $source, string $target, bool $overwrite=false, array &$results=[]): bool {

		$source = str_replace('\\', '/', $source);
		$target = str_replace('\\', '/', $target);

		if (!isset($results) || !is_array($results)) {
			$results = [];
		}

		// Resolve logic
		if (preg_match('#[*!\[\]{}]#', $source)) {

			foreach (file_search($source, GLOB_BRACE) as $file) {
				$base_source = preg_replace('#^([^*!\[\]{}]+/).*$#', '$1', $source);
				file_copy($file, rtrim($target, '/') .'/'. preg_replace('#^'. preg_quote($base_source, '#') .'#', '', $file), $overwrite, $results);
			}

		} else {

			if (is_dir($source)) {

				if (!is_dir($target)) {
					$results[$target] = mkdir($target, 02775, true);
					if (!$results[$target]) return false;
				}

				foreach (scandir($source) as $file) {
					if ($file == '.' || $file == '..') continue;
					file_copy(rtrim($source, '/') .'/'. $file, rtrim($target, '/') .'/'. $file, $overwrite, $results);
				}
			}

			if (is_file($source) || is_link($source)) {

				clearstatcache(true, dirname($source));
				clearstatcache(true, dirname($target));

				if (file_exists($target)) {
					if ($overwrite) {
						$results[$target] = unlink($target) && copy($source, $target);
					} else {
						$results[$target] = false;
					}
				} else {
					$results[$target] = copy($source, $target);
				}
			}
		}

		return in_array(false, $results) ? false : true;
	}

	// PHP doesn't always clean up temp files, so let's create a function that does
	function file_create_tempfile(string $data='', string $extension=''): string {

		while (!isset($tmp_file) || is_file($tmp_file)) {
			$tmp_file = stream_get_meta_data(tmpfile())['uri'].$extension;
		}

		if ($data !== null) {
			file_put_contents($tmp_file, $data);
		}

		register_shutdown_function(function($f){
			is_file($f) && unlink($f);
		}, $tmp_file);

		return $tmp_file;
	}

	function file_delete(string $file, bool $recursive=false, array &$results=[]): bool {

		if (!isset($results) || !is_array($results)) {
			$results = [];
		}

		// Resolve logic
		if (preg_match('#[*!\[\]{}]#', $file)) {

			foreach (file_search($file, GLOB_BRACE) as $entry) {
				file_delete($entry, $recursive, $results);
			}

		} else {

			clearstatcache(true, dirname($file));

			if (is_dir($file)) {

				if ($recursive) {
					file_delete(rtrim($file, '/') . '/*', $recursive, $results);
				}

				$results[$file] = rmdir($file);

			} else if (is_file($file) || is_link($file)) {
				$results[$file] = unlink($file);

			} else if (file_exists($file)) {
				$results[$file] = false;
			}
		}

		return !in_array(false, $results);
	}

	function file_format_size(int|float $bytes): string {

		if ($bytes <= 0) return '-';

		$units = ['B', 'kB', 'MB', 'GB', 'TB'];
		$factor = min((int) floor(log($bytes, 1024)), count($units) - 1);

		$value = $bytes / (1024 ** $factor);

		return f::format_number($value,	($factor === 0) ? 0 : 2) . ' ' . $units[$factor];
	}

	function file_is_binary(string $file): bool {

		$fh = fopen($file, 'r');
		$block = fread($fh, 512);
		fclose($fh);

		return (substr_count($block, "^ -~")/512 > 0.3) or (substr_count($block, "\x00") > 0);
	}

	function file_join(...$parts) {
		return preg_replace('#(?<!:)//+#', '/', str_replace('\\', '/', implode('/', $parts)));
	}

	function file_move(string $source, string $target, bool $overwrite=false, array &$results=[]): bool {

		$source = str_replace('\\', '/', $source);
		$target = str_replace('\\', '/', $target);

		if (preg_match('#[*!\[\]{}]#', $source)) {

			foreach (file_search($source, GLOB_BRACE) as $file) {
				$base_source = preg_replace('#^(.*/).*?$#', '$1', strtok($source, '*'));
				file_move($file, rtrim($target, '/') .'/'. preg_replace('#^'. preg_quote($base_source, '#') .'#', '', $file), $overwrite, $results);
			}

		} else {

			clearstatcache(true, dirname($source));
			clearstatcache(true, dirname($target));

			if (file_exists($target)) {
				if ($overwrite) {
					$results[$source] = unlink($target) && rename($source, $target);
				} else {
					$results[$source] = false;
				}
			} else {
				$results[$source] = rename($source, $target);
			}
		}

		return !in_array(false, $results);
	}

	function file_permissions(string $file): string {
		return '-'.strtr(substr(decoct(fileperms($file)), -3), [
			'0'	=> '---', // No Permission
			'1'	=> '--x', // Execute
			'2' => '-w-', // Write
			'3' => '-wx', // Execute + Write
			'4' => 'r--', // Read
			'5' => 'r-x', // Read + Execute
			'6' => 'rw-', // Read + Write
			'7' => 'rwx', // Read + Write + Execute
		]);
	}

	function file_realpath(string $path): string {

		if (!$path) {
			return '';
		}

		if (preg_match('#^app://#', $path)) {
			$path = preg_replace('#^app://#', FS_DIR_APP, $path);

			foreach (glob(FS_DIR_STORAGE .'addons/*/'.file_relative_path($path)) as $file) {
				$path = $file;
			}

		} else if (preg_match('#^storage://#', $path)) {
			$path = preg_replace('#^storage://#', FS_DIR_STORAGE, $path);
		}

		if (file_exists($path)) {
			$path = str_replace('\\', '/', realpath($path));
		} else {
			$path = str_replace('\\', '/', $path);
		}

		if (is_dir($path)) {
			$path = rtrim($path, '/') . '/';
		}

		return $path;
	}

	function file_relative_path(string $target, string $base = FS_DIR_APP): string {

		if ($base === null) {
			$base = getcwd();
		}

		$base = explode('/', rtrim(str_replace('\\', '/', file_realpath($base)), '/'));
		$target = explode('/', rtrim(str_replace('\\', '/', file_realpath($target)), '/'));

		while (count($base) && count($target) && ($base[0] == $target[0])) {
			array_shift($base);
			array_shift($target);
		}

		return str_pad('', count($base) * 3, '../') . implode('/', $target);
	}

	// Strip paths from logic e.g. ./ ../
	function file_resolve_path(string $path): string {

		if (empty($path)) return $path;

		$path = str_replace('\\', '/', $path); // Normalize
		$path = preg_replace('#(?<!:)//+#', '/', $path); // Remove multiple directory separators

		$new_path = [];

		foreach (explode('/', $path) as $part) {
			if ($part === '.') continue;

			if ($part !== '..') array_push($new_path, $part);
			else if (count($new_path) > 0) array_pop($new_path);
			else throw new \Exception('Climbing above the root is not permitted.');
		}

		return implode('/', $new_path);
	}

	// PHP glob() does not support stream wrappers, so let's create our own glob.
	// And while we are at it, let's throw in support for double globstars **. :)
	function file_search(string $glob, int $flags=0): array {

		// Unixify paths
		$glob = str_replace('\\', '/', $glob);

		// Set basedir and remains
		$basedir = '';
		$remains = $glob;

		for ($i=0; $i<strlen($glob); $i++) {
			if (in_array($glob[$i], ['*', '[', ']', '{', '}'])) break;
			if ($glob[$i] == '/') {
				$basedir = substr($glob, 0, $i+1);
				$remains = substr($glob, $i+1);
			}
		}

		// Halt if basedir does not exist
		if ($basedir && !is_dir($basedir)) {
			return [];
		}

		// If there are no pattern remains, return base directory if valid
		if (!$remains) {
			if (is_dir($basedir)) {
				return [$basedir];
			} else {
				return [];
			}
		}

		// Extract pattern for current directory
		if (($pos = strpos($remains, '/')) !== false) {
			list($pattern, $remains) = [substr($remains, 0, $pos+1), substr($remains, $pos+1)];
		} else {
			list($pattern, $remains) = [$remains, ''];
		}

		// fnmatch() doesn't support GLOB_BRACE. Let's create a regex pattern instead.
		$regex = strtr($pattern, [
			'[!' => '[^',
			'\\' => '\\\\',
			'.'  => '\\.',
			'('  => '\\(',
			')'  => '\\)',
			'|'  => '\\|',
			'+'  => '\\+',
			'^'  => '\\^',
			'$'  => '\\$',
			'*'  => '[^/]*',
			'**' => '.*',
			'?'  => '.',
		]);

		// Resolve some glob flags into regex
		if ($flags & GLOB_BRACE) {

			$regex = preg_replace_callback('#\{[^\}]+\}#', function($matches) {
				return strtr($matches[0], ['{' => '(', '}' => ')', ',' => '|']);
			}, $regex);

		} else {
			$regex = strtr($regex, ['{' => '\\{', '}' => '\\}']);
		}

		$regex = '#^'.$regex.'$#';

		$folders = [];
		$files = [];

		// Open directory
		$dh = opendir($basedir ?: './');

		if ($dh === false) return [];

		// Step through each file in directory
		while ($file = readdir($dh)) {
			if (preg_match('#\.{1,2}/?$#', $file)) continue;

			// Prepend path
			$file = $basedir . $file;

			if (is_dir($file)) {

				$file = rtrim($file, '/') . '/';

				// Resolve double globstars
				if (str_contains($pattern, '**')) {
					$folders = array_merge($folders, file_search($file.$pattern.$remains, $flags));
				}

				// Collect a matching folder
				if (preg_match($regex, basename($file)) || preg_match($regex, basename($file).'/')) {
					if ($remains) {
						$folders = array_merge($folders, file_search($file.$remains, $flags));
					} else {
						$folders[] = $file;
					}
				}

			} else if (is_file($file) || is_link($file)) {

				// Skip if not a directory during GLOB_ONLYDIR
				if ($flags & GLOB_ONLYDIR) continue;

				// Collect a matching file
				if (preg_match($regex, basename($file))) {
					$files[] = $file;
				}
			}
		}

		closedir($dh);

		// Merge folders and files into one and same result
		$results = array_merge($folders, $files);

		// Sort results
		asort($results);

		return $results;
	}

	function file_size(string $file): int|false {

		if (is_file($file)) {
			return filesize($file);
		}

		if (is_dir($file)) {
			$size = 0;
			foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($file)) as $f) {
				$size += $f->getSize();
			}
			return $size;
		}

		return false;
	}

	function file_webpath(string $file): string {

		$file = file_realpath($file);

		return preg_replace('#^'. preg_quote(DOCUMENT_ROOT, '#') .'#', '/', $file);
	}

	function file_xcopy(string $source, string $target, bool $overwrite=false, array &$results=[]): bool {
		if (!isset($results) || !is_array($results)) {
			$results = [];
		}

		$source = str_replace('\\', '/', $source);
		$target = str_replace('\\', '/', $target);

		// Resolve logic
		if (preg_match('#[*!\[\]{}]#', $source)) {

			foreach (file_search($source, GLOB_BRACE) as $file) {
				$base_source = preg_replace('#^([^*!\[\]{}]+/).*$#', '$1', $source);
				file_xcopy($file, rtrim($target, '/') .'/'. preg_replace('#^'. preg_quote($base_source, '#') .'#', '', $file), $overwrite, $results);
			}

		} else {

			clearstatcache(true, dirname($source));
			clearstatcache(true, dirname($target));

			if (!file_exists($source)) {
				$results[$target] = false;

			} else if (is_dir($source)) {

				if (!is_dir($target)) {
					$results[$target] = mkdir($target, 02775, true);
					if (!$results[$target]) return false;
				}

				file_xcopy(rtrim($source, '/') .'/*', rtrim($target, '/') .'/', $overwrite, $results);

			} else if (is_file($source) || is_link($source)) {

				if (is_dir($target)) {
					$target_file = rtrim($target, '/') .'/'. basename($source);
				} else {
					$target_file = $target;
				}

				if (file_exists($target_file)) {
					if ($overwrite) {
						$results[$target_file] = unlink($target_file) && copy($source, $target_file);
					} else {
						$results[$target_file] = false;
					}
				} else {
					$results[$target_file] = copy($source, $target_file);
				}
			}
		}

		return !in_array(false, $results);
	}
