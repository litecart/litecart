<?php

	include_once __DIR__.'/../src/shared/app_header.inc.php';

	$installed_file = FS_DIR_STORAGE .'vmods/.installed';

	$backup = file_get_contents($installed_file);

	try {

		// A modification that is installed
		file_put_contents($installed_file, $backup .'test_vmod_uninstall;1.0'. PHP_EOL, LOCK_EX);

		vmod::uninstall('test_vmod_uninstall');

		$installed = file_get_contents($installed_file);

		if (strpos($installed, 'test_vmod_uninstall') !== false) {
			throw new Exception('The modification should be removed from the list of installed modifications');
		}

		// The other modifications are kept
		$before = array_filter(explode(PHP_EOL, $backup));
		$after = array_filter(explode(PHP_EOL, $installed));

		if (count($before) != count($after)) {
			throw new Exception('The other modifications should be kept');
		}

		foreach ($before as $line) {
			if (!in_array($line, $after)) {
				throw new Exception('The modification '. $line .' should be kept');
			}
		}

		return true;

	} catch (Exception $e) {

		echo ' [Failed]'. PHP_EOL . 'Error: '. $e->getMessage();
		return false;

	} finally {

		file_put_contents($installed_file, $backup, LOCK_EX);
	}
