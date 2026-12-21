<?php

	// Iterate through each table and add/change columns and keys
	foreach ($structure['tables'] as $table) {

		try {

			if (empty($table['columns'])) {
				throw new Exception('Table structure for '. $table['name'] .' in structure.json does not contain any columns');
			}

			if (in_array($table['name'], $existing_tables)) {
				$table_exists = true;
			} else {
				$table_exists = false;
			}

			if ($table_exists) {
				$sql = "ALTER TABLE `". database::input($table['name']) ."`" . PHP_EOL;
			} else {
				$sql = "CREATE TABLE `". database::input($table['name']) ."` (" . PHP_EOL;
			}

			$last_column = null;

			// Drop primary key
			if ($table_exists && !empty($table['primary_key'])) {
				if (database::query(
					"SHOW INDEX FROM `". database::input($table['name']) ."`
					WHERE Key_name = 'PRIMARY';"
				)->num_rows) {
					$sql .= 'DROP PRIMARY KEY,' . PHP_EOL;
				}
			}

			// Drop unique keys, by name only, so a key changing category is replaced instead of colliding
			if ($table_exists && !empty($table['unique_keys'])) {
				foreach (array_keys($table['unique_keys']) as $key_name) {
					if (database::query(
						"SHOW INDEX FROM `". $table['name'] ."`
						WHERE Key_name = '". database::input($key_name) ."';"
					)->num_rows) {
						$sql .= "DROP INDEX `". database::input($key_name) ."`," . PHP_EOL;
					}
				}
			}

			// Drop keys, by name only, so a key changing category is replaced instead of colliding
			if ($table_exists && !empty($table['keys'])) {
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
			if ($table_exists && !empty($table['fulltext_keys'])) {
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
			if ($table_exists && !empty($table['check_constraints'])) {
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