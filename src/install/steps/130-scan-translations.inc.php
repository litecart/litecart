<?php

	### Scan translations #########################################

	try {

		echo "<p>Scanning installation for translations... ";

		// Both the t() shorthand and language::translate() are matched, because
		// every call in the source goes through the shorthand.
		$pattern = '#\b(?:language::translate|t)\s*\((?:(?!\$)(?:(__CLASS__)?\.)?(?:[\'"])([^\'"]+)(?:[\'"])(?:,?\s+(?:[\'"])([^\'"]+)?(?:[\'"]))?)\)#';

		$translations = [];

		$dir_iterator = new RecursiveDirectoryIterator(FS_DIR_APP);
		$iterator = new RecursiveIteratorIterator($dir_iterator, RecursiveIteratorIterator::SELF_FIRST);

		foreach ($iterator as $file) {
			if (!preg_match('#\.php$#', $file)) continue;
			if (preg_match('#vmods/.cache/#', $file)) continue;

			if (!preg_match_all($pattern, file_get_contents($file), $matches)) continue;

			for ($i=0; $i<count($matches[0]); $i++) {
				if ($matches[1][$i]) {
					$code = substr(pathinfo($file, PATHINFO_BASENAME), 0, strpos(pathinfo($file, PATHINFO_BASENAME), '.')) . $matches[2][$i];
				} else {
					$code = $matches[2][$i];
				}
				$translations[strtolower($code)][] = strtr($matches[3][$i], ["\\r" => "\r", "\\n" => "\n"]);
			}

		}

		// A key can be used from several places with different wording. The
		// wording that is used most wins, so every store gets the same text
		// and the text does not depend on the order the files were read in.
		$wording = [];
		$shape_conflicts = [];

		foreach ($translations as $code => $defaults) {

			$counts = array_count_values(array_filter($defaults));

			if (!$counts) {
				$wording[$code] = '';
				continue;
			}

			// The placeholders of a key must be the same at every call site,
			// otherwise the wording picked below either drops the detail it
			// was meant to carry or leaves a literal "{placeholder}" behind.
			$shapes = [];
			foreach (array_keys($counts) as $default) {
				preg_match_all('#\{([a-z0-9_]+)\}#i', $default, $matches);
				$shapes[implode(',', $matches[1])] = true;
			}
			if (count($shapes) > 1) {
				$shape_conflicts[] = $code;
			}

			uksort($counts, function($a, $b) use ($counts) {
				if ($counts[$a] !== $counts[$b]) return $counts[$b] <=> $counts[$a];
				return strcmp($a, $b);
			});

			$wording[$code] = array_key_first($counts);
		}

		foreach ($wording as $code => $translation) {
			database::query(
				"insert ignore into ". DB_PREFIX ."translations
				(code, `text`, html, created_at)
				values ('". database::input($code) ."', '". database::input(json_encode(['en' => $translation], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), true) ."', '". (($translation != strip_tags($translation)) ? 1 : 0) ."', '". date('Y-m-d H:i:s') ."');"
			);
		}

		echo '<span class="ok">[OK]</span> ('. count($wording) .' keys)'. (count($shape_conflicts) ? ', <span class="error">'. count($shape_conflicts) .' with mismatched placeholders</span>' : '') .'</p>' . PHP_EOL . PHP_EOL;

		if ($shape_conflicts) {
			echo '<p>These keys are used with different placeholders, fix the call sites: '. implode(', ', $shape_conflicts) .'</p>' . PHP_EOL . PHP_EOL;
		}

	} catch (Throwable $t) {
		echo implode(PHP_EOL, [
			'<span class="error">[Error]</span>',
			'<div class="error-message">'. $t->getMessage() .'</div></p>',
			'',
			'',
		]);
	}
