#!/usr/bin/env php
<?php

	declare(strict_types=1);

	include_once __DIR__.'/../src/shared/app_header.inc.php';

	ini_set('display_errors', 1);
	ini_set('display_startup_errors', 1);
	error_reporting(E_ALL);

	// The configuration sets a script timeout of 20 seconds for web requests.
	// The runner supervises the test processes, so it must never be killed by
	// it, and every test file gets a budget of its own.
	set_time_limit(0);

	// Usage: php tools/run_tests.php [test-directory]
	//
	// Every test file in the directory runs, even when an earlier one fails.
	// Each file runs in its own PHP process so that a file which exits, fatals
	// or leaves global state behind cannot take the rest of the suite with it.
	// The runner exits non-zero when any file failed.

	$directory = isset($argv[1]) ? $argv[1] : __DIR__.'/../tests/';

	$directory = f::file_resolve_path($directory);

	if (!is_dir($directory)) {
		echo 'Test directory not found: '. $directory . PHP_EOL;
		exit(1);
	}

	$files = f::file_search($directory . '/*.php');

	sort($files);

	if (empty($files)) {
		echo 'No test files found in '. $directory . PHP_EOL;
		exit(1);
	}

	echo 'Found '. count($files) . ' test files' . PHP_EOL;
	echo implode(PHP_EOL, f::array_each($files, fn($file) => ' - '. basename($file))) . PHP_EOL;

	$failed = [];
	$passed = 0;

	foreach ($files as $file) {

		echo 'Running tests from '. basename($file) .'...';

		[$status, $output, $reason] = run_test_file($file);

		if ($output !== '') {
			echo PHP_EOL . $output . PHP_EOL;
		}

		if ($status === 0) {
			echo ' [OK]' . PHP_EOL;
			$passed++;
			continue;
		}

		echo ' [FAIL]' . PHP_EOL;

		$failed[] = basename($file) .': '. $reason;
	}

	echo PHP_EOL .'Summary: '. $passed .' passed, '. count($failed) .' failed of '. count($files) .' test files' . PHP_EOL;

	if (!empty($failed)) {
		echo PHP_EOL .'Failures:' . PHP_EOL;
		foreach ($failed as $failure) {
			echo ' - '. $failure . PHP_EOL;
		}
		exit(1);
	}

	exit(0);

	// Runs a single test file in an isolated PHP process.
	//
	// Returns [exit status, output, reason]. The status is 0 when the file
	// passed, 2 when it raised an error, and 1 when it failed or died.

	function run_test_file(string $file): array {

		$app_header = __DIR__.'/../src/shared/app_header.inc.php';

		$code = 'require_once '. var_export($app_header, true) .';'
			.'set_time_limit(300);'
			.'try { $litecart_test_result = require '. var_export($file, true) .'; }'
			.'catch (Throwable $e) { echo "LC_TEST_REASON: ". get_class($e) .": ". $e->getMessage() ." in ". $e->getFile() ." on line ". $e->getLine() . PHP_EOL; exit(2); }'
			.'if ($litecart_test_result !== true) { echo "LC_TEST_REASON: the test file did not return true". PHP_EOL; exit(1); }'
			.'exit(0);';

		$stderr_file = tempnam(sys_get_temp_dir(), 'litecart_test_');

		$descriptors = [
			0 => ['pipe', 'r'],
			1 => ['pipe', 'w'],
			2 => ['file', $stderr_file, 'w'],
		];

		$process = proc_open([PHP_BINARY, '-r', $code], $descriptors, $pipes);

		if (!is_resource($process)) {
			return [2, '', 'the PHP process could not be started'];
		}

		fclose($pipes[0]);

		$output = (string)stream_get_contents($pipes[1]);

		fclose($pipes[1]);

		$status = proc_close($process);

		$stderr = trim((string)file_get_contents($stderr_file));

		unlink($stderr_file);

		if (preg_match('#^LC_TEST_REASON: (.*)$#m', $output, $matches)) {
			$reason = $matches[1];
		} else if ($stderr !== '') {
			$reason = $stderr;
		} else {
			$reason = 'the PHP process exited with code '. $status;
		}

		// Keep the machine readable marker out of the printed output
		$output = trim(preg_replace('#^LC_TEST_REASON: .*$#m', '', $output));

		if ($stderr !== '') {
			$output = trim($output . PHP_EOL . $stderr);
		}

		return [$status === 0 ? 0 : $status, $output, $reason];
	}
