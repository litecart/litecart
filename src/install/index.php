<?php

	/*
		LiteCart Installer — gateway.

		The gateway informs about the environment and points to the two
		operations. The install and the upgrade each render their own form
		and report their progress as plain text.

		Web entry points:
		  /install/            -> this page
		  /install/index.php   -> this page
		  /install/install.php -> the install form and operation
		  /install/upgrade.php -> the upgrade form and operation

		CLI entry points:
		  php index.php install [options]
		  php index.php upgrade [options]
	*/

	// The command line dispatches to the operation entry points. The web
	// gateway only informs and links to them.
	if (!isset($_SERVER['REQUEST_METHOD'])) {

		// The command word is left in place. The option parser ignores
		// anything that is not an option, so the operation still sees its
		// own options in $_REQUEST.
		$command = $argv[1] ?? null;

		// The operation entry points load the shared bootstrap themselves.
		if (in_array($command, ['install', 'upgrade'], true)) {
			require __DIR__ . '/' . $command . '.php';
			exit;
		}

		require_once __DIR__ . '/includes/init.inc.php';

		$usage = implode(PHP_EOL, [
			'',
			PLATFORM_NAME .' Installer '. PLATFORM_VERSION,
			'Usage: php index.php [command] [options]',
			'',
			'Commands:',
			'  install    Install LiteCart',
			'  upgrade    Upgrade LiteCart',
			'',
			'Run "php index.php install --help" or "php index.php upgrade --help" for a list of options.',
			'',
		]);

		if ($command === null || in_array($command, ['help', '-h', '--help', '/?'], true)) {
			echo $usage;
			exit;
		}

		fwrite(STDERR, 'Unknown command: '. $command . PHP_EOL . PHP_EOL);
		fwrite(STDERR, $usage);
		exit(1);
	}

	require_once __DIR__ . '/includes/init.inc.php';

	// Detect an existing installation
	$installation_detected = is_file(FS_DIR_APP . 'shared/config.inc.php') || is_file(FS_DIR_STORAGE . 'config.inc.php');

	$requirements = json_decode(file_get_contents(__DIR__ . '/requirements.json'), true);

	// The PHP releases below are known to be vulnerable
	$php_vulnerable = (PHP_VERSION_ID < 80200)
		|| (PHP_VERSION_ID >= 80200 && PHP_VERSION_ID < 80235)
		|| (PHP_VERSION_ID >= 80300 && PHP_VERSION_ID < 80336)
		|| (PHP_VERSION_ID >= 80400 && PHP_VERSION_ID < 80427)
		|| (PHP_VERSION_ID >= 80500 && PHP_VERSION_ID < 80512);

?>
<h1>LiteCart Installer</h1>

<p>LiteCart is installed and upgraded from the web or from the command line. Both run the same steps and report their progress as plain text.</p>

<div class="grid">

	<div class="col-md-7">

		<h2>System Requirements</h2>

		<h3>PHP</h3>

		<ul class="installer-requirements">
			<li>
				PHP <?php echo $requirements['scripting']['php']['minimumVersion']; ?>+ (recommended: <?php echo $requirements['scripting']['php']['recommendedVersion']; ?>+)
				<?php echo (PHP_VERSION_ID >= 80000) ? '<span class="ok">'. PHP_VERSION .'</span>' : '<span class="error">'. PHP_VERSION .'</span>'; ?>
				<ul>
					<?php if ($php_vulnerable) { ?>
					<li>
						<span class="warning">[Warning]</span> PHP <?php echo PHP_VERSION; ?> could be vulnerable to CVE-2026-109618 and CVE-2026-109619. Please upgrade to at minimum PHP 8.5.12, 8.4.27, 8.3.36 or 8.2.35.
					</li>
					<?php } ?>
					<li>
						Extensions
						<ul class="installer-requirements">
							<li>apcu <?php echo extension_loaded('apcu') ? '<span class="ok">[OK]</span>' : '<span class="warning">[Missing, optional]</span>'; ?></li>
							<li>dom <?php echo extension_loaded('dom') ? '<span class="ok">[OK]</span>' : '<span class="error">[Missing, required]</span>'; ?></li>
							<li>fileinfo <?php echo extension_loaded('fileinfo') ? '<span class="ok">[OK]</span>' : '<span class="warning">[Missing, optional]</span>'; ?></li>
							<li>gd / imagick <?php echo extension_loaded('imagick') ? '<span class="ok">[OK]</span>' : (extension_loaded('gd') ? '<span class="ok">[OK]</span>' : '<span class="error">[Missing, required]</span>'); ?></li>
							<li>intl <?php echo extension_loaded('intl') ? '<span class="ok">[OK]</span>' : '<span class="error">[Missing, required]</span>'; ?></li>
							<li>json <?php echo extension_loaded('json') ? '<span class="ok">[OK]</span>' : '<span class="error">[Missing, required]</span>'; ?></li>
							<li>libxml <?php echo extension_loaded('libxml') ? '<span class="ok">[OK]</span>' : '<span class="error">[Missing, required]</span>'; ?></li>
							<li>mbstring <?php echo extension_loaded('mbstring') ? '<span class="ok">[OK]</span>' : '<span class="error">[Missing, required]</span>'; ?></li>
							<li>mysqli <?php echo extension_loaded('mysqli') ? '<span class="ok">[OK]</span>' : '<span class="error">[Missing, required]</span>'; ?></li>
							<li>mysqlnd <?php echo extension_loaded('mysqlnd') ? '<span class="ok">[OK]</span>' : '<span class="error">[Missing, required]</span>'; ?></li>
							<li>openssl <?php echo extension_loaded('openssl') ? '<span class="ok">[OK]</span>' : '<span class="error">[Missing, required]</span>'; ?></li>
							<li>simplexml <?php echo extension_loaded('simplexml') ? '<span class="ok">[OK]</span>' : '<span class="error">[Missing, required]</span>'; ?></li>
							<li>zip <?php echo extension_loaded('zip') ? '<span class="ok">[OK]</span>' : '<span class="error">[Missing, required]</span>'; ?></li>
						</ul>
					</li>
					<li>
						register_globals = <?php echo ini_get('register_globals') ?: 'off'; ?>
						<?php echo in_array(strtolower(ini_get('register_globals')), ['off', 'false', '', '0']) ? '<span class="ok">[OK]</span>' : '<span class="error">[Alert! Must be disabled]</span>'; ?>
					</li>
					<li>
						arg_separator.output = <?php echo htmlspecialchars(ini_get('arg_separator.output')); ?>
						<?php echo (ini_get('arg_separator.output') == '&') ? '<span class="ok">[OK]</span>' : '<span class="error">[Not recommended]</span>'; ?>
					</li>
					<li>
						memory_limit = <?php echo ini_get('memory_limit'); ?>
						<?php echo (return_bytes(ini_get('memory_limit')) >= 64*1024*1024) ? '<span class="ok">[OK]</span>' : '<span class="warning">[&gt;64M recommended]</span>'; ?>
					</li>
				</ul>
			</li>
		</ul>

		<h3>HTTP Server</h3>

		<ul class="installer-requirements">
			<li>Apache Version 2 / LiteSpeed
				<ul>
					<li>
						Modules
						<ul class="installer-requirements">
							<?php if (function_exists('apache_get_modules')) $installed_apache_modules = apache_get_modules(); ?>
							<li>mod_deflate <?php if (!empty($installed_apache_modules)) echo in_array('mod_deflate', $installed_apache_modules) ? '<span class="ok">[OK]</span>' : '<span class="warning">[Not Detected]</span>'; ?></li>
							<li>mod_env <?php if (!empty($installed_apache_modules)) echo in_array('mod_env', $installed_apache_modules) ? '<span class="ok">[OK]</span>' : '<span class="warning">[Not Detected]</span>'; ?></li>
							<li>mod_headers <?php if (!empty($installed_apache_modules)) echo in_array('mod_headers', $installed_apache_modules) ? '<span class="ok">[OK]</span>' : '<span class="warning">[Not Detected]</span>'; ?></li>
							<li>mod_rewrite <?php if (!empty($installed_apache_modules)) echo in_array('mod_rewrite', $installed_apache_modules) ? '<span class="ok">[OK]</span>' : '<span class="warning">[Not Detected]</span>'; ?></li>
						</ul>
					</li>
				</ul>
			</li>
		</ul>

		<h3>Database Server</h3>

		<ul class="installer-requirements">
			<?php foreach ($requirements['database'] as $database) { ?>
			<li>
				<?php echo $database['name']; ?> <?php echo $database['minimumVersion']; ?>+ (recommended: <?php echo $database['recommendedVersion']; ?>+)
			</li>
			<?php } ?>
		</ul>

	</div>

	<div class="col-md-5">

		<h2>When you are ready</h2>

		<?php if ($installation_detected) { ?>

		<div class="notice notice-warning">
			<p>
				An existing installation was detected.<br>
				Remove <code>storage/config.inc.php</code> if you want to perform a fresh install instead.
			</p>
		</div>

		<div class="form-group">
			<a class="btn btn-primary btn-block btn-lg" href="upgrade.php">
				Upgrade to <?= PLATFORM_NAME ?> <?= PLATFORM_VERSION ?> <i class="icon icon-arrow-right"></i>
			</a>
		</div>

		<p>From the command line:</p>
		<pre class="installer-commands">php <?= basename(__DIR__) ?>/upgrade.php --help</pre>

		<?php } else { ?>

		<div class="form-group">
			<a class="btn btn-success btn-block btn-lg" href="install.php">
				Install <?= PLATFORM_NAME ?> <?= PLATFORM_VERSION ?> <i class="icon icon-arrow-right"></i>
			</a>
		</div>

		<p>From the command line:</p>
		<pre class="installer-commands">php <?= basename(__DIR__) ?>/install.php --help</pre>

		<?php } ?>
	</div>

</div>
