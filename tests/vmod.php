<?php

	include_once __DIR__.'/../src/shared/app_header.inc.php';

	$installed_file = FS_DIR_STORAGE .'vmods/.installed';

	$backup = file_get_contents($installed_file);

	$id = 'test_vmod_uninstall_'. getmypid();
	$vmod_file = sys_get_temp_dir() .'/'. $id .'.xml';

	try {

		// A modification that is installed
		file_put_contents($installed_file, $backup . $id .';1.0'. PHP_EOL, LOCK_EX);

		file_put_contents($vmod_file, '<?xml version="1.0" encoding="UTF-8"?>'. PHP_EOL
			.'<vmod>'. PHP_EOL
			.'	<name>Test vMod</name>'. PHP_EOL
			.'	<version>1.0</version>'. PHP_EOL
			.'	<file name="test.txt">'. PHP_EOL
			.'		<operation type="inline" method="replace">'. PHP_EOL
			.'			<find><![CDATA[a]]></find>'. PHP_EOL
			.'			<insert><![CDATA[b]]></insert>'. PHP_EOL
			.'		</operation>'. PHP_EOL
			.'	</file>'. PHP_EOL
			.'</vmod>');

		$vmod = new ent_vmod($vmod_file);
		$vmod->delete(true);

		$installed = file_get_contents($installed_file);

		if (strpos($installed, $id) !== false) {
			throw new Exception('The modification should be removed from the list of installed modifications');
		}

		if (is_file($vmod_file)) {
			throw new Exception('The file of the modification should be removed');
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

		if (is_file($vmod_file)) {
			unlink($vmod_file);
		}

		file_put_contents($installed_file, $backup, LOCK_EX);
	}
