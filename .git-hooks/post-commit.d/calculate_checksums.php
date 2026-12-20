#!/usr/bin/env php
<?php

	declare(strict_types=1);

	$checksums_file = 'src/install/checksums.md5';
	$tracked_files = preg_split('#(\r\n?|\n)#', (string)shell_exec('git ls-files'), -1, PREG_SPLIT_NO_EMPTY);
	$committed_files = preg_split('#(\r\n?|\n)#', (string)shell_exec('git diff-tree --no-commit-id --name-only -r -m HEAD 2>&1'), -1, PREG_SPLIT_NO_EMPTY);

	// Create list of files for checksums
	$checksums = [];
	foreach ($tracked_files as $file) {
		if (!str_starts_with($file, 'src/')) continue;
		if ($file == $checksums_file) continue;
		$checksums[preg_replace('#^src/#', '', $file)] = '';
	}

	// Reinsert previous checksums
	if (is_file($checksums_file)) {
		$checksum_files = preg_split('#(\r\n?|\n)#', (string)file_get_contents($checksums_file), -1, PREG_SPLIT_NO_EMPTY);
		foreach ($checksum_files as $line) {
			list($checksum, $short_file) = explode("\t", $line);
			if (isset($checksums[$short_file])) {
				$checksums[$short_file] = $checksum;
			}
		}
	}

	echo 'Updating checksums...' . PHP_EOL;

	// Go through all tracked files if no committed files were detected, or if forced with --all
	if (in_array('--all', $argv, true)) {
		echo 'Recalculating checksums for all tracked files...' . PHP_EOL;
		$committed_files = $tracked_files;
	} elseif (empty($committed_files)) {
		echo 'No committed files detected. Going through all tracked files in repository...' . PHP_EOL;
		$committed_files = $tracked_files;
	}

	// Update checksums for committed and tracked files
	foreach ($committed_files as $file) {
		$short_file = str_starts_with($file, 'src/') ? substr($file, strlen('src/')) : $file;

		if (isset($checksums[$short_file])) {

			$tmp_file = tempnam(sys_get_temp_dir(), '_blob');

			$blob_out = [];
			exec('git cat-file blob ":' . $file . '" > ' . $tmp_file, $blob_out, $rc);
			if ($rc !== 0) {
				echo 'ERROR: could not read blob for ' . $file . PHP_EOL;
				if ($checksums[$short_file] === '') { unset($checksums[$short_file]); }
				unlink($tmp_file);
				continue;
			}

			$blob = file_get_contents($tmp_file);

			$checksum = md5(preg_replace('#(\r\n?|\n)#', "\n", $blob));

			if ($checksum != $checksums[$short_file]) {
				$checksums[$short_file] = $checksum;
				echo '  - '. $short_file . PHP_EOL;
			}

			unlink($tmp_file);
		}
	}

	// Store checksums
	$output = '';
	foreach ($checksums as $short_file => $checksum) {
		$output .= $checksum ."\t". $short_file . PHP_EOL;
	}

	file_put_contents($checksums_file, $output);
