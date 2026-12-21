<?php

	/*
		Upgrade LiteCart.

		The form is presented on its own and submits to the monitor frame
		next to it. The operation reports its progress as plain text in the
		web as well as in the CLI.

		Web entry points:
		  /install/upgrade.php         -> the upgrade form
		  /install/upgrade.php (POST)  -> the upgrade operation

		Unattended upgrade:
		  /install/upgrade.php?upgrade=true&redirect={url}

		CLI entry point:
		  php upgrade.php upgrade [options]
	*/

	// Enable per-statement ticks so the tick function can send the output to
	// the client while the operation runs. The tick setting is inherited by
	// the step files, so their output is sent as well.
	declare(ticks=1);

	// Load an existing configuration if present
	$installation_detected = null;

	foreach ([
		__DIR__ . '/../storage/config.inc.php', // 3.0.0+
		__DIR__ . '/../shared/config.inc.php', // Prior to 3.x
	] as $file) {
		if (is_file($file)) {
			$installation_detected = true;
			include($file);
			break;
		}
	}

	if (!$installation_detected) {
		$installation_detected = false;
	}

	// The operation reports its progress as plain text, streamed to the
	// monitor frame in the web and to the terminal in the CLI.
	$run_operation = !isset($_SERVER['REQUEST_METHOD']) || !empty($_REQUEST['upgrade']);

	if ($run_operation) {
		define('INSTALL_PLAIN_OUTPUT', true);
	}

	require_once __DIR__ . '/includes/init.inc.php';

	// The CLI helpers are needed before the confirmation prompt below
	require_once FS_DIR_APP . 'shared/functions/func_cli.inc.php';

	if (is_cli()) {

		if (!isset($argv[1]) || in_array($argv[1], ['help', '-h', '--help', '/?'], true) || isset($_REQUEST['help'])) {
			echo implode(PHP_EOL, [
				'',
				'LiteCart® 3.0.0',
				'Copyright (c) '. date('Y') .' LiteCart AB',
				'https://www.litecart.net/',
				'Usage: php upgrade.php upgrade [options]',
				'',
				'Options:',
				'  --from_version       Manually set version migrating from. Omit for auto detection',
				'  --development_type   Set development type "standard" or "development" (Default: standard)',
				'  --backup             Backup the database before running upgrade (Default: true)',
				'  --cleanup            Delete the install/ directory after finishing the upgrade.',
				'',
			]);
			exit;
		}

		// Options already collected into $_REQUEST by init.inc.php.
		$_REQUEST['upgrade'] = true;

		if (isset($_REQUEST['cleanup'])) {
			$_REQUEST['cleanup'] = true;
		}
	}

	// Without an installation there is nothing to upgrade
	if (!$installation_detected) {

		if (is_cli()) {
			echo 'No installation detected. Run the installer to install LiteCart.' . PHP_EOL;
			exit(1);
		}

		?>
		<h1>Upgrade LiteCart</h1>

		<div class="notice notice-warning">
			<p>
				No installation was detected.
				<a href="install.php">Install LiteCart</a> instead.
			</p>
		</div>
		<?php

		return;
	}

	error_reporting(E_ALL);
	ini_set('ignore_repeated_errors', 'On');
	ini_set('log_errors', 'On'); // A failure here must reach the error log, or it is only a blank page
	ini_set('display_errors', $run_operation ? 'On' : 'Off');
	ini_set('html_errors', 'On');

	require_once __DIR__ . '/includes/functions.inc.php';

	if (!defined('FS_DIR_APP')) {
		define('FS_DIR_APP', FS_DIR_HTTP_ROOT . WS_DIR_HTTP_HOME); // Prior to 2.2.x
	}

	if (!defined('FS_DIR_STORAGE')) {
		define('FS_DIR_STORAGE', FS_DIR_APP . 'storage/'); // Prior to 3.x
	}

	if (!defined('WS_DIR_STORAGE')) {
		define('WS_DIR_STORAGE', WS_DIR_APP. 'storage/'); // Prior to 2.5.x
	}

	require_once FS_DIR_APP . 'shared/error_handler.inc.php';
	require_once FS_DIR_APP . 'shared/functions/func_file.inc.php';
	require_once FS_DIR_APP . 'shared/nodes/nod_database.inc.php';
	require_once FS_DIR_APP . 'shared/nodes/nod_event.inc.php';
	require_once FS_DIR_APP . 'shared/nodes/nod_functions.inc.php';
	require FS_DIR_APP . 'shared/nodes/nod_stats.inc.php';

	$requirements = json_decode(file_get_contents(__DIR__ . '/requirements.json'), true);

	// Get current platform database version
	$platform_database_version = database::query(
		"select `value` from ". DB_PREFIX ."settings
		where `key` = 'platform_database_version'
		limit 1;"
	)->fetch('value');

	if (!empty($platform_database_version)) {
		$version_detected = true;
		define('PLATFORM_DATABASE_VERSION', $platform_database_version);
	} else if (!empty($_REQUEST['from_version'])) {
		define('PLATFORM_DATABASE_VERSION', $_REQUEST['from_version']);
	} else {
		define('PLATFORM_DATABASE_VERSION', false);
	}

	// List supported upgrades
	$supported_versions = ['1.0'];
	foreach (glob(__DIR__ . '/migrations/*') as $file) {
		if (preg_match('#/([^/]+)\.(?:inc\.php|sql)$#', $file, $matches)) {
			$supported_versions[] = $matches[1];
		}
	}

	usort($supported_versions, function($a, $b) {
		return version_compare($a, $b, '>') ? 1 : -1;
	});

	if (empty($_REQUEST['development_type'])) {
		if (is_file($file = FS_DIR_APP . 'frontend/templates/default/.development')) {
			$_REQUEST['development_type'] = file_get_contents($file);
		}
	}

	// The form is presented unless the operation was requested.
	if (!$run_operation) {

		$development_type = $_REQUEST['development_type'] ?? 'standard';

		// The frame name matches the target of the form
		$monitor_name = 'upgrade_output';
		$monitor_title = 'Console';

		?>
		<h1>Upgrade LiteCart <?php echo htmlspecialchars(PLATFORM_VERSION); ?></h1>

		<div class="grid">

			<div class="col-md-7">

				<form name="upgrade_form" method="post" action="upgrade.php" target="upgrade_output">

					<h2>Application</h2>

					<div class="grid">
						<div class="col-md-4">
							<label class="form-group">
								<div class="form-label">MySQL/MariaDB Server</div>
								<div class="form-input">
									<?php echo htmlspecialchars(DB_SERVER); ?>
								</div>
							</label>
						</div>

						<div class="col-md-4">
							<label class="form-group">
								<div class="form-label">MySQL/MariaDB Database</div>
								<div class="form-input">
									<?php echo htmlspecialchars(DB_DATABASE); ?>
								</div>
							</label>
						</div>
					</div>

					<div class="grid">
						<?php if ($version_detected) { ?>
						<div class="col-md-3">
							<label class="form-group">
								<div class="form-label">Current Version</div>
								<div class="form-input"><?php echo htmlspecialchars(PLATFORM_DATABASE_VERSION); ?></div>
							</label>
						</div>
						<?php } else { ?>
						<div class="col-md-3">
							<label class="form-group">
								<div class="form-label">Select the <?php echo htmlspecialchars(PLATFORM_NAME); ?> version you are upgrading from:</div>
								<select class="form-input" name="from_version">
									<option value="">-- Select Version --</option>
									<?php foreach ($supported_versions as $version) { ?>
									<option value="<?php echo htmlspecialchars($version); ?>"<?php echo (isset($_REQUEST['from_version']) && $_REQUEST['from_version'] == $version) ? ' selected' : ''; ?>><?php echo htmlspecialchars(PLATFORM_NAME .' '. $version); ?></option>
									<?php } ?>
								</select>
							</label>
						</div>
						<?php } ?>

						<div class="col-md-3">
							<label class="form-group">
								<div class="form-label">New Version</div>
								<div class="form-input"><?php echo htmlspecialchars(PLATFORM_VERSION); ?></div>
							</label>
						</div>
					</div>

					<label class="form-group">
						<input class="form-check" type="checkbox" name="backup" value="true" checked> Backup my database before performing the upgrade.
					</label>

					<label class="form-group">
						<input type="checkbox" class="form-check" name="download_updates" value="1" checked> Download the latest updates
					</label>

					<h2>Development</h2>

					<?php require __DIR__ . '/template/partials/development_type.inc.php'; ?>

					<button class="btn btn-success btn-block" type="submit" name="upgrade" value="true" onclick="if(!confirm('Warning! The procedure cannot be undone.')) return false;" style="font-size: 1.5em; padding: 0.5em;">Upgrade To <?php echo htmlspecialchars(PLATFORM_NAME); ?> <?php echo htmlspecialchars(PLATFORM_VERSION); ?></button>

				</form>

			</div>

			<div class="col-md-5">
				<?php require __DIR__ . '/template/partials/output_monitor.inc.php'; ?>
			</div>

		</div>
		<?php

		return;
	}

	// Plain text output, streamed to the monitor frame in the web and to the
	// terminal in the CLI.
	install_output_start();

	// Confirm before any destructive step in CLI mode.
	if (is_cli()) {
		echo PHP_EOL;
		echo 'Current database version: '. (defined('PLATFORM_DATABASE_VERSION') ? PLATFORM_DATABASE_VERSION : 'undetected') . PHP_EOL;
		echo 'Target version:           '. PLATFORM_VERSION . PHP_EOL;
		echo 'Development type:         '. (!empty($_REQUEST['development_type']) ? $_REQUEST['development_type'] : 'standard') . PHP_EOL;
		echo 'Backup:                   '. (isset($_REQUEST['backup']) && !$_REQUEST['backup'] ? 'no' : 'yes') . PHP_EOL;
		echo 'Cleanup install/:         '. (!empty($_REQUEST['cleanup']) ? 'yes' : 'no') . PHP_EOL;
		echo PHP_EOL;

		if (!cli_confirm('Proceed with the upgrade using the parameters above?')) {
			exit("Aborted.\n");
		}
	}

	try {

		ignore_user_abort(true);

		echo 'Upgrade '. PLATFORM_VERSION . PHP_EOL . PHP_EOL;

		## Perform the upgrade ################################################

		// Reset the error log before the upgrade starts, so the log holds the upgrade run and not the state before it
		if (is_file(FS_DIR_STORAGE . 'logs/errors.log')) {
			@file_put_contents(FS_DIR_STORAGE . 'logs/errors.log', '');
		}

		// Execute sub-steps in order
		foreach (scandir(__DIR__ . '/steps/upgrade/') as $file) {
			if (preg_match('#^[0-9]+-.*\.inc\.php$#', $file)) {
				require __DIR__ . '/steps/upgrade/' . $file;
			}
		}

		########################################################################

		echo implode(PHP_EOL, [
			'',
			'Complete',
			'',
			'Upgrade complete! Please delete the ~/install/ folder.',
			'',
		]);

		if (!empty($_REQUEST['redirect'])) {
			header('Location: '. $_REQUEST['redirect'], 303);
			exit;
		}

	} catch (Throwable $t) {

		// Rollback if we are in a transaction
		if (version_compare(PLATFORM_DATABASE_VERSION, '3.0.0', '>=')) {
			database::rollback();
		}

		echo implode(PHP_EOL, [
			'',
			'Upgrade failed. Please check the error log for more information.',
			'',
			'Error: '. $t->getMessage(),
			'',
		]);

		if (is_cli()) exit(1);
	}
