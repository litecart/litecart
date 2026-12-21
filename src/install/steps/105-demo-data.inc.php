<?php

	### Database > Tables > Demo Data #############################

	if (!empty($_REQUEST['demo_data'])) {

		try {

			echo '<p>Writing demo data... ' . PHP_EOL;

			## Import CSV Files

			if ($data_files = glob(__DIR__.'/../data/demo/*.csv')) {

				foreach ($data_files as $file) {

					$table = DB_PREFIX . basename($file, '.csv');

					$contents = strtr(file_get_contents($file), [
						'{STORE_NAME}' => isset($_REQUEST['store_name']) ? $_REQUEST['store_name'] : '',
						'{STORE_EMAIL}' => isset($_REQUEST['store_email']) ? $_REQUEST['store_email'] : '',
						'{STORE_COUNTRY_CODE}' => isset($_REQUEST['country_code']) ? $_REQUEST['country_code'] : '',
						'CURRENT_TIMESTAMP' => date('Y-m-d H:i:s'),
					]);

					$rows = f::csv_decode($contents);

					$column_names = array_keys($rows[0]);

					// Look up each column's nullability
					$column_nullable = [];
					foreach (database::query("show fields from ". $table)->fetch_all() as $field) {
						$column_nullable[$field['Field']] = ($field['Null'] === 'YES');
					}

					$query = "INSERT INTO `". database::input($table) ."` (`". implode('`, `', database::input($column_names)) ."`) VALUES ";

					foreach ($rows as $columns) {

						$values = [];

						foreach ($column_names as $name) {

							$value = $columns[$name] ?? '';

							if ($value) {
								// The value is escaped for the SQL literal and nothing more.
								// Unescaping the backslash of a JSON escape here would put a raw
								// newline inside the JSON string, which no longer parses as JSON.
								$values[] = "'" . database::input($value, true) . "'";
							} else if ($column_nullable[$name]) {
								$values[] = 'NULL';
							} else {
								$values[] = "''";
							}
						}

						$query .= "(" . implode(', ', $values) . "),";
					}
					$query = rtrim($query, ',') . ";";

					try {
						echo ' '. basename($file) .' ';
						database::query($query);
						echo '<span class="ok">✔</span>';
					} catch (Throwable $t) {
						echo '<span class="error">𐄂</span>';
						echo ' <span class="error-message">'. htmlspecialchars($t->getMessage()) .'</span>';
					}
				}

				echo '<span class="ok">[OK]</span></p>' . PHP_EOL . PHP_EOL;
			}

			## Import SQL Files

			$sql = file_get_contents(__DIR__.'/../data/demo/data.sql');

			if (!empty($sql)) {
				$sql = preg_replace('#\r\n?#', "\n", $sql);
				$sql = str_replace('`lc_', '`'.DB_PREFIX, $sql);

				foreach (preg_split('#^-- -----*$#m', $sql, -1, PREG_SPLIT_NO_EMPTY) as $query) {
					$query = preg_replace('#^-- .*?\R+#m', '', $query);
					database::query($query);
				}
			}

			echo '<span class="ok">[OK]</span></p>' . PHP_EOL . PHP_EOL;

		} catch (Throwable $t) {
			echo implode(PHP_EOL, [
				'<span class="error">[Error]</span>',
				'<div class="error-message">'. $t->getMessage() .'</div></p>',
				'',
				'',
			 ]);
		}
	}

	### Files > Demo Data #########################################

	if (!empty($_REQUEST['demo_data'])) {

		try {

			echo '<p>Copying demo files...</p>' . PHP_EOL;

			perform_action('copy', [
				__DIR__.'/../data/demo/storage/' => FS_DIR_STORAGE
			]);

			echo PHP_EOL;

		} catch (Throwable $t) {
			echo implode(PHP_EOL, [
				'<p>Copy demo files... <span class="error">[Error]</span></p>',
				'<div class="error-message">'. $t->getMessage() .'</div>',
				'',
				'',
			]);
		}
	}
