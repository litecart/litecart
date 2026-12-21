<?php

	/*
		Install LiteCart.

		The form is presented on its own and submits to the monitor frame
		next to it. The operation reports its progress as plain text in the
		web as well as in the CLI.

		Web entry points:
		  /install/install.php         -> the install form
		  /install/install.php (POST)  -> the install operation

		CLI entry point:
		  php install.php install [options]
	*/

	// Enable per-statement ticks so the tick function can send the output to
	// the client while the operation runs. The tick setting is inherited by
	// the step files, so their output is sent as well.
	declare(ticks=1);

	// The operation reports its progress as plain text, streamed to the
	// monitor frame in the web and to the terminal in the CLI.
	$run_operation = !isset($_SERVER['REQUEST_METHOD']) || !empty($_REQUEST['install']);

	if ($run_operation) {
		define('INSTALL_PLAIN_OUTPUT', true);
	}

	require_once __DIR__ . '/includes/init.inc.php';

	// The CLI helpers are needed before the confirmation prompt below
	require_once FS_DIR_APP . 'shared/functions/func_cli.inc.php';

	if (is_cli()) {
		// CLI sets $_REQUEST['install'] explicitly after option parsing below.
		$_REQUEST['install'] = true;
	}

	// Normalize alternative parameter names to what the steps expect. The web
	// form and the CI workflow use store_* names, while the steps read
	// country_code / timezone.
	$_REQUEST['country_code'] ??= $_REQUEST['store_country_code'] ?? '';
	$_REQUEST['timezone'] ??= $_REQUEST['store_time_zone'] ?? null;
	$_REQUEST['language_code'] ??= $_REQUEST['store_language_code'] ?? null;

	require_once FS_DIR_APP . 'shared/compatibility.inc.php';

	if (is_cli()) {

		if (!isset($argv[1]) || in_array($argv[1], ['help', '-h', '--help', '/?'], true) || isset($_REQUEST['help'])) {
			echo implode(PHP_EOL, [
				'',
				PLATFORM_NAME .'® '. PLATFORM_VERSION,
				'Copyright (c) '. date('Y') .' LiteCart AB',
				'https://www.litecart.net/',
				'Usage: php install.php install [options]',
				'',
				'Options:',
				'  --db_server          Set database hostname (Default: 127.0.0.1)',
				'  --db_username        Set database username',
				'  --db_password        Set database user password',
				'',
				'  --db_database        Set database name',
				'  --db_prefix          Set database table prefix (Default: lc_).',
				'  --db_collation       Set database collation (Default: utf8mb4_swedish_ci)',
				'  --document_root      Set document root',
				'',
				'  --store_name         Set store name',
				'  --store_email        Set store email',
				'  --store_country_code Set store country code (e.g. US)',
				'  --store_language_code Set store language code (e.g. en)',
				'  --store_time_zone    Set store time zone e.g. Europe/London',
				'',
				'  --backend_alias       Set admin folder name (Default: admin)',
				'  --username           Set admin username',
				'  --password           Set admin user password',
				'',
				'  --development_type   Set development type "standard" or "advanced" (Default: standard)',
				'  --demo_data          Install demo data',
				'  --cleanup            Delete the install/ directory after finishing the installation.',
				'',
			]);
			exit;
		}

		// Options already collected into $_REQUEST by init.inc.php.
	}

	// The form is presented unless the operation was requested.
	if (!$run_operation) {

		$requirements = json_decode(file_get_contents(__DIR__ . '/requirements.json'), true);

		// Countries from the data shipped with the installer
		$countries = [];
		if ($countries_csv = f::csv_decode(file_get_contents(__DIR__ . '/data/default/countries.csv'))) {
			foreach ($countries_csv as $country) {
				if (!empty($country['iso_code_2'])) {
					$countries[$country['iso_code_2']] = $country['name'];
				}
			}
			ksort($countries);
		}

		// Time zones
		$timezones = [];
		foreach (timezone_identifiers_list() as $timezone) {
			$timezone = explode('/', $timezone);
			if (!in_array($timezone[0], [
				'Africa',
				'America',
				'Antarctica',
				'Arctic',
				'Asia',
				'Atlantic',
				'Australia',
				'Europe',
				'Indian',
				'Pacific'
			]) || empty($timezone[1])) continue;
			$timezones[] = implode('/', $timezone);
		}

		// Preselect the country from the request headers, if any
		$country_code = $_GET['country_code']
			?? $_SERVER['HTTP_CF_IPCOUNTRY']
			?? $_SERVER['HTTP_X_COUNTRY_CODE']
			?? $_SERVER['HTTP_X_COUNTRY']
			?? '';

		// Preselect the time zone of the server, if it is among the choices
		$store_time_zone = date_default_timezone_get();
		if (!in_array($store_time_zone, $timezones)) {
			$store_time_zone = '';
		}

		$installation_detected = is_file(FS_DIR_APP . 'shared/config.inc.php') || is_file(FS_DIR_STORAGE . 'config.inc.php');

		// The frame name matches the target of the form
		$monitor_name = 'install_output';
		$monitor_title = 'Console';

		?>
		<h1>Install LiteCart</h1>

		<?php if ($installation_detected) { ?>
		<div class="notice notice-warning">
			<p>
				An existing installation was detected.
				<a href="upgrade.php">Upgrade it instead</a>, or remove the configuration
				file to install again.
			</p>
		</div>
		<?php } ?>

		<div class="grid">

			<div class="col-md-7">

				<form name="installation_form" method="post" action="install.php" target="install_output">

					<input class="form-input" name="client_ip" type="hidden" value="<?php echo htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? ''); ?>">

					<h3>File System</h3>

					<div class="grid">
						<div class="col-md-9">
							<label class="form-group">
								<div class="form-label">Installation Path</div>
								<div class="form-input text-ellipsis" title="<?php echo htmlspecialchars(FS_DIR_APP); ?>"><?php echo htmlspecialchars(FS_DIR_APP); ?></div>
							</label>
						</div>

						<div class="col-md-3">
							<label class="form-group">
								<div class="form-label">Storage Directory</div>
								<div class="form-input">storage/</div>
							</label>
						</div>
					</div>

					<h3>Database</h3>

					<div class="grid">

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label">Type</div>
								<select class="form-select" name="db_type" required>
									<option value="mysql">MySQL / MariaDB</option>
								</select>
							</label>
						</div>

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label">Hostname</div>
								<input class="form-input" name="db_server" type="text" placeholder="127.0.0.1">
							</label>
						</div>
					</div>

					<div class="grid">

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label">Database</div>
								<input class="form-input" type="text" name="db_database" required>
							</label>
						</div>

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label">Collation</div>
								<select class="form-select" name="db_collation" required>
									<option>utf8mb4_bin</option>
									<option>utf8mb4_general_ci</option>
									<option>utf8mb4_unicode_ci</option>
									<option selected>utf8mb4_unicode_520_ci</option>
									<option>utf8mb4_0900_ai_ci</option>
									<option>utf8mb4_uca1400_ai_ci</option>
									<option>utf8mb4_icelandic_ci</option>
									<option>utf8mb4_latvian_ci</option>
									<option>utf8mb4_romanian_ci</option>
									<option>utf8mb4_slovenian_ci</option>
									<option>utf8mb4_polish_ci</option>
									<option>utf8mb4_estonian_ci</option>
									<option>utf8mb4_spanish_ci</option>
									<option>utf8mb4_swedish_ci</option>
									<option>utf8mb4_turkish_ci</option>
									<option>utf8mb4_czech_ci</option>
									<option>utf8mb4_danish_ci</option>
									<option>utf8mb4_lithuanian_ci</option>
									<option>utf8mb4_slovak_ci</option>
									<option>utf8mb4_spanish2_ci</option>
									<option>utf8mb4_roman_ci</option>
									<option>utf8mb4_persian_ci</option>
									<option>utf8mb4_esperanto_ci</option>
									<option>utf8mb4_hungarian_ci</option>
									<option>utf8mb4_sinhala_ci</option>
								</select>
								<div class="form-check">
									<input type="checkbox" name="set_default_collation" value="1" checked> Set default collation for the database
								</div>
							</label>
						</div>
					</div>

					<div class="grid">

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label">Username</div>
								<input class="form-input" type="text" name="db_username" required>
							</label>
						</div>

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label">Password</div>
								<input class="form-input" type="password" name="db_password">
							</label>
						</div>
					</div>

					<div class="grid">

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label">Table Prefix</div>
								<input class="form-input" name="db_prefix" type="text" value="lc_" style="max-width: 50%;">
							</label>
						</div>

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label">Demo Data</div>
								<label class="form-check">
									<input name="demo_data" type="checkbox" value="true"> Install demo data
								</label>
							</label>
						</div>

					</div>

					<h3>Store Information</h3>

					<div class="grid">
						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label">Store Name</div>
								<input class="form-input" name="store_name" type="text" value="My Store" required>
							</label>
						</div>

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label">Store Email</div>
								<input class="form-input" name="store_email" type="text" value="store@email.com" required>
							</label>
						</div>
					</div>

					<div class="grid">
						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label">Country</div>
								<select class="form-input" name="country_code" required>
									<option value="">-- Select --</option>
									<?php foreach ($countries as $code => $name) echo '<option value="'. $code .'"'. ($code == $country_code ? ' selected' : '') .'>'. htmlspecialchars($name) .'</option>' . PHP_EOL; ?>
								</select>
							</label>
						</div>

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label">Time Zone</div>
								<select class="form-input" name="store_time_zone" required>
									<option value="">-- Select --</option>
									<?php foreach ($timezones as $timezone) { ?>
									<option<?php echo ($timezone == $store_time_zone) ? ' selected' : ''; ?>><?php echo $timezone; ?></option>
									<?php } ?>
								</select>
							</label>
						</div>
					</div>

					<h3>Development</h3>

					<?php require __DIR__ . '/template/partials/development_type.inc.php'; ?>

					<h3>Backend</h3>

					<div class="grid">

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label">Backend URL</div>
								<div class="input-group">
									<span class="input-group-text"><?php echo preg_replace('#install/.*$#', '', strtok($_SERVER['REQUEST_URI'] ?? '', '?')); ?></span>
									<input class="form-input" name="backend_alias" type="text" value="admin" required>
								</div>
							</label>
						</div>

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label">Username</div>
								<input class="form-input" name="username" type="text" id="username" value="admin" autocomplete="username" required>
							</label>
						</div>
					</div>

					<div class="grid">
						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label">Password</div>
								<input class="form-input" name="password" type="password" id="password" autocomplete="new-password" required>
							</label>
						</div>

					</div>

					<hr>

					<div class="text-center">
						This software is licensed under <a href="https://creativecommons.org/licenses/by-nd/4.0/" target="_blank">Creative Commons BY-ND 4.0</a>.
					</div>

					<div class="form-group text-center">
						<label class="form-check">
							<input id="accept_terms" name="accept_terms" value="1" type="checkbox" required> I agree to the terms and conditions.
						</label>
					</div>

					<input class="btn btn-success btn-block" type="submit" name="install" value="Install Now" onclick="if(!confirm('This will now install LiteCart. Any existing databases tables will be overwritten with new data.')) return false;" style="font-size: 1.5em; padding: 0.5em;">
				</form>

			</div>

			<div class="col-md-5">
				<?php require __DIR__ . '/template/partials/output_monitor.inc.php'; ?>
			</div>

		</div>
		<?php

		return;
	}

	// reject installer runs on a completed installation.
	if (install_is_locked()) {
		install_reject_locked();
	}

	// Define DOCUMENT_ROOT if missing
	if (!defined('DOCUMENT_ROOT')) {
		if (!empty($_SERVER['DOCUMENT_ROOT'])) {
			define('DOCUMENT_ROOT', rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])), '/') . '/');

		} else if (is_cli() && !empty($_REQUEST['document_root'])) {
			define('DOCUMENT_ROOT', rtrim(str_replace('\\', '/', realpath($_REQUEST['document_root'])), '/') . '/');

		} else {
			throw new Exception('Could not detect $_SERVER[\'DOCUMENT_ROOT\']. If you are using CLI, make sure you pass the parameter "document_root" e.g. --document_root="/var/www/mysite.com/src"');
		}
	}

	// The output is plain text, streamed to the monitor frame in the web and
	// to the terminal in the CLI.
	install_output_start();

	// Confirm before any destructive step in CLI mode.
	if (is_cli()) {
		echo PHP_EOL;
		echo 'Database server: '. ($_REQUEST['db_server'] ?? '') . PHP_EOL;
		echo 'Database name:   '. ($_REQUEST['db_database'] ?? '') . PHP_EOL;
		echo 'Table prefix:    '. ($_REQUEST['db_prefix'] ?? 'lc_') . PHP_EOL;
		echo 'Collation:       '. ($_REQUEST['db_collation'] ?? 'utf8mb4_swedish_ci') . PHP_EOL;
		echo 'Time zone:       '. ($_REQUEST['timezone'] ?? '') . PHP_EOL;
		echo 'Backend alias:   '. ($_REQUEST['backend_alias'] ?? 'admin') . PHP_EOL;
		echo 'Admin username:  '. ($_REQUEST['username'] ?? 'admin') . PHP_EOL;
		echo 'Development:     '. ($_REQUEST['development_type'] ?? 'standard') . PHP_EOL;
		echo PHP_EOL;

		if (!cli_confirm('Proceed with the installation using the parameters above?')) {
			exit("Aborted.\n");
		}
	}

	if (!defined('VMOD_DISABLED')) {
		define('VMOD_DISABLED', 'true');
	}

	require_once FS_DIR_APP . 'shared/shorthand.inc.php';
	require_once FS_DIR_APP . 'shared/nodes/nod_database.inc.php';
	require_once FS_DIR_APP . 'shared/nodes/nod_functions.inc.php';
	require_once FS_DIR_APP . 'shared/clients/http_client.inc.php';
	require_once FS_DIR_APP . 'shared/functions/func_file.inc.php';
	require_once FS_DIR_APP . 'shared/functions/func_csv.inc.php';
	require_once FS_DIR_APP . 'shared/error_handler.inc.php';

	require_once __DIR__ . '/includes/functions.inc.php';

	$requirements = json_decode(file_get_contents(__DIR__ . '/requirements.json'), true);

	try {

		## Perform installation ############################################

		echo 'LiteCart Installer'. PHP_EOL . PHP_EOL;

		// Execute sub-steps in order
		foreach (scandir(__DIR__ . '/steps/') as $file) {
			if (preg_match('#^[0-9]+-.*\.inc\.php$#', $file)) {
				require __DIR__ . '/steps/' . $file;
			}
		}

		### ################################################################

		echo implode(PHP_EOL, [
			'',
			'Complete',
			'',
			'Installation complete!',
			'',
			'You may now log in to the backend at '. WS_DIR_APP . BACKEND_ALIAS .'/ and start configuring your store.',
			'Check out the LiteCart Wiki website for some great tips, and our community forums if you have questions.',
			'',
		]);

	} catch (Throwable $t) {

		echo implode(PHP_EOL, [
			'',
			'[ABORTED] '. $t->getMessage(),
			'',
		]);

		if (is_cli()) {
			exit(1);
		}
	}

	if (!empty($_REQUEST['redirect'])) {
		header('Location: '. $_REQUEST['redirect'], 303);
		exit;
	}
