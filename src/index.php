<?php

	/*!
		LiteCart® 3.0.0

		This application is provided free without warranty.

		Author:   LiteCart <development@litecart.net>
		License:  CC BY-ND 4.0 https://creativecommons.org/licenses/by-nd/4.0/
		Website:  https://www.litecart.net/

		LiteCart is a registered trademark, property of T. Almroth, LiteCart AB.
	*/

	require_once __DIR__ . '/shared/app_header.inc.php';

	// Process a CLI request
	if (is_cli()) {

		if (!isset($argv[1]) || (in_array($argv[1], ['help', '-h', '--help', '/?']))) {
			echo implode(PHP_EOL, [
				'',
				PLATFORM_NAME .'® '. PLATFORM_VERSION,
				'Copyright (c) '. date('Y') .' LiteCart AB',
				'https://www.litecart.net/',
				'Usage: php '. basename(__FILE__) .' [command]',
				'',
				'Command:',
				'  push_jobs          Run the background jobs',
				'  mcp_server         Start the MCP server (Listens to JSON-RPC 2.0 request from stdin)',
				'  navigate {uri}     Navigate to a specific URI',
				'',
				'Environment Variables:',
				'  ACCESS_KEY      Access key (Required for mcp_server command)',
				'',
				'Example:',
				'  echo \'{"jsonrpc":"2.0","method":"server/discover","id":1}\' | ACCESS_KEY={key} php '. basename(__FILE__) .' mcp_server',
				'',
			]);
			exit;
		}

		switch ($argv[1]) {

			case 'push_jobs':

				// Run the background jobs
				require_once stream_app::resolve('app://frontend/pages/push_jobs.inc.php');
				exit;

			case 'mcp_server':

				// Provide the access token via an environment variable (not CLI args — env vars are not visible in process listings)
				$_SERVER['HTTP_AUTHORIZATION'] = 'Bearer '. (string)getenv('ACCESS_KEY');
				$_SERVER['REQUEST_METHOD'] = 'POST';

				require_once stream_app::resolve('app://backend/pages/mcp.inc.php');
				exit;

			case 'navigate':

				// Navigate to a specific URI
				if (empty($argv[2])) {
					echo 'Error: Missing URI argument.' . PHP_EOL;
					exit(1);
				}

				$_SERVER['REQUEST_URI'] = $argv[2];

				customer::load(1);

				break;

			default:
				echo 'Unknown command: '. $argv[1] . PHP_EOL;
				echo 'Run "php '. basename(__FILE__) .' help" for a list of commands.' . PHP_EOL;
				exit(1);
		}
	}

	// Bot challenge security
	if (settings::get('bot_challenge')) {
		if (!isset($_COOKIE['__challenge']) || $_COOKIE['__challenge'] != 'passed') {
			include stream_app::resolve('app://frontend/pages/bot_challenge.inc.php');
			return;
		}
	}

	// Recognize some destinations
	route::load('app://frontend/routes/url_*.inc.php');
	route::load('app://backend/routes/url_*.inc.php');

	// Append a route for last destination
	route::add('*', [
		'resolve' => [
			'#^.+$#' => [
				'controller' => 'app://frontend/pages/$0.inc.php',
				'params' => '',
			],
		],
		'endpoint' => 'frontend',
	]);

	// Find destination for the current request
	route::identify();

	// Initialize endpoint
	if (!empty(route::$selected['endpoint']) && route::$selected['endpoint'] == 'backend') {
		require stream_app::resolve('app://backend/init.inc.php');
	} else {
		require stream_app::resolve('app://frontend/init.inc.php');
	}

	// Process the route
	route::process();

	// Run operations after processing the route
	require_once stream_app::resolve('app://shared/app_footer.inc.php');
