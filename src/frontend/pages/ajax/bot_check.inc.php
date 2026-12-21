<?php

	try {

		$payload = file_get_contents('php://input');

		if (!$payload) {
			throw new Exception('No data received');
		}

		// The report carries a canvas fingerprint and the mouse timing samples, so it is far larger than a typical payload
		if (strlen($payload) > 65536) {
			throw new Exception('Payload too large');
		}

		if (!$report = json_decode($payload, true)) {
			throw new Exception('Invalid JSON received');
		}

		foreach ([
			'started',
			'events',
			'mouseMoves',
			'keyEvents',
			'touchEvents',
			'scrollEvents',
			'visibilityChanges',
			'focusChanges',
			'timings',
			'entropy',
			'webdriver',
			'plugins',
			'languages',
			'hardwareConcurrency',
			'deviceMemory',
			'canvas',
			'webgl',
			'suspicious',
			'botScore',
		] as $key) {
			if (isset($report[$key])) {
				security::$data['bot_challenge'][$key] = $report[$key];
			}
		}

	} catch (Exception $e) {

		header('HTTP/1.1 400 Bad Request');
		header('Content-Type: application/json');

		echo json_encode([
			'success' => false,
			'error' => $e->getMessage(),
		]);

		exit;
	}

	ob_clean();
	header('Content-Type: application/json; charset=utf-8');

	echo json_encode([
		'success' => true,
	]);

	exit;
