<?php

	### Drop Foreign Keys ##################################################

	try {

		echo 'Dropping foreign keys...';

		// All foreign keys are dropped first, an index another table points at cannot be dropped while the reference exists
		$table_names = array_column($structure['tables'], 'name');

		$foreign_keys = database::query(
			"SELECT CONSTRAINT_NAME, TABLE_NAME
			FROM information_schema.TABLE_CONSTRAINTS
			WHERE CONSTRAINT_SCHEMA = '". database::input(DB_DATABASE) ."'
			AND CONSTRAINT_TYPE = 'FOREIGN KEY';"
		)->fetch_all();

		foreach ($foreign_keys as $foreign_key) {
			if (!in_array($foreign_key['TABLE_NAME'], $table_names)) continue;

			database::query(
				"ALTER TABLE `". database::input($foreign_key['TABLE_NAME']) ."`
				DROP FOREIGN KEY `". database::input($foreign_key['CONSTRAINT_NAME']) ."`;"
			);
		}

		echo ' <span class="ok">[OK]</span>' . PHP_EOL . PHP_EOL;

	} catch (Throwable $t) {
		echo implode(PHP_EOL, [
			'<span class="error">[Error]</span>',
			'<div class="error-message">'. $t->getMessage() .'</div>',
			'',
			'',
		]);
	}

	### Drop Keys & Constraints #############################################

	// Drop the keys the alter step recreates; the primary key is replaced in the same statement that creates it
	foreach ($structure['tables'] as $table) {

		try {

			if (empty($table['columns'])) {
				throw new Exception('Table structure for '. $table['name'] .' in structure.json does not contain any columns');
			}

			if (!in_array($table['name'], $existing_tables)) continue;

			$sql = '';

			// Drop unique keys, by name only, so a key changing category is replaced instead of colliding
			if (!empty($table['unique_keys'])) {
				foreach (array_keys($table['unique_keys']) as $key_name) {
					if (database::query(
						"SHOW INDEX FROM `". database::input($table['name']) ."`
						WHERE Key_name = '". database::input($key_name) ."';"
					)->num_rows) {
						$sql .= 'DROP INDEX `'. database::input($key_name) .'`,' . PHP_EOL;
					}
				}
			}

			// Drop keys, by name only, so a key changing category is replaced instead of colliding
			if (!empty($table['keys'])) {
				foreach (array_keys($table['keys']) as $key_name) {
					if (database::query(
						"SHOW INDEX FROM `". database::input($table['name']) ."`
						WHERE Key_name = '". database::input($key_name) ."';"
					)->num_rows) {
						$sql .= 'DROP INDEX `'. database::input($key_name) .'`,' . PHP_EOL;
					}
				}
			}

			// Drop fulltext keys
			if (!empty($table['fulltext_keys'])) {
				foreach (array_keys($table['fulltext_keys']) as $key_name) {
					if (database::query(
						"SHOW INDEX FROM `". database::input($table['name']) ."`
						WHERE Key_name = '". database::input($key_name) ."'
						AND Index_type = 'FULLTEXT';"
					)->num_rows) {
						$sql .= 'DROP INDEX `'. database::input($key_name) .'`,' . PHP_EOL;
					}
				}
			}

			// Drop check constraints
			if (!empty($table['check_constraints'])) {
				foreach (array_keys($table['check_constraints']) as $name) {
					if (database::query(
						"SELECT CONSTRAINT_NAME
						FROM information_schema.table_constraints
						WHERE CONSTRAINT_SCHEMA = '". database::input(DB_DATABASE) ."'
						AND TABLE_NAME = '". database::input($table['name']) ."'
						AND CONSTRAINT_NAME = '". database::input($name) ."';"
					)->num_rows) {
						$sql .= 'DROP CONSTRAINT `'. database::input($name) .'`,' . PHP_EOL;
					}
				}
			}

			if (!$sql) continue;

			database::query(
				"ALTER TABLE `". database::input($table['name']) ."`" . PHP_EOL
				. rtrim($sql, ", \r\n") . ';'
			);

		} catch (Throwable $t) {
			echo implode(PHP_EOL, [
				'<span class="error">[Error]</span> '. $table['name'],
				'<div class="error-message">'. $t->getMessage() .'</div>',
				'',
				'',
			]);
		}
	}
