<?php

	### Update Database Structure ##########################################

	try {

		echo 'Update table structures...' . PHP_EOL;

		// Get all existing tables
		$existing_tables = database::query(
			"select table_name from information_schema.tables
			where table_schema = '". DB_DATABASE ."';"
		)->fetch_all('table_name');

		$default_collation = database::query(
			"SELECT DEFAULT_COLLATION_NAME
			FROM INFORMATION_SCHEMA.SCHEMATA
			WHERE SCHEMA_NAME = '". database::input(DB_DATABASE) ."';"
		)->fetch('DEFAULT_COLLATION_NAME');

		// Fetch MySQL table structures from structure.json
		$structure_file = __DIR__ . '/../../structure.json';

		if (!is_file($structure_file)) {
			throw new Exception('Could not find structure.json');
		}

		// Read structure.json
		$structure = file_get_contents($structure_file);

		// Set table prefixes
		$structure = str_replace('"table": "', '"table": "'. DB_PREFIX, $structure);

		// Decode database structure
		$structure = json_decode($structure, true);

		// Check if structure.json could be decoded
		if ($structure === null) {
			throw new Exception('structure.json could not be decoded: ' . json_last_error_msg());
		}

		// Check if structure.json does not contain any tables
		if (empty($structure['tables'])) {
			throw new Exception('structure.json does not contain any tables.');
		}

		// Assign table name with table prefix
		foreach ($structure['tables'] as $key => $table) {
			$structure['tables'][$key]['name'] = DB_PREFIX . $key;

			// Assign table prefix to foreign key references
			if (!empty($table['foreign_keys'])) {
				foreach ($table['foreign_keys'] as $fk_key => $fk) {
					$structure['tables'][$key]['foreign_keys'][$fk_key]['references']['table'] = DB_PREFIX . $fk['references']['table'];
				}
			}
		}

	} catch (Throwable $t) {
		echo implode(PHP_EOL, [
			'<span class="error">[Error]</span>',
			'<div class="error-message">'. $t->getMessage() .'</div></p>',
			'',
			'',
		]);
	}

	### Ensure Specific Table Properties ###################################

	// Iterate through each table (this is to ensure specific table properties)
	foreach ($structure['tables'] as $table) {

		// If table exists
		if (in_array($table['name'], $existing_tables)) {

			// Get existing table properties
			$existing_table = database::query(
				"SHOW TABLE STATUS LIKE '". database::input($table['name']) ."';"
			)->fetch();

			// Convert engine and row format if needed
			if ($existing_table['Engine'] != 'InnoDB' || $existing_table['Row_format'] != 'Dynamic') {
				database::query(
					"ALTER TABLE `". database::input($table['name']) ."`
					ENGINE='InnoDB' ROW_FORMAT=DYNAMIC;"
				);
			}

			// Convert charset and collation if needed
			if ($existing_table['Create_options'] != 'CHARSET=utf8mb4' || $existing_table['Collation'] != $default_collation) {
				database::query(
					"ALTER TABLE `". database::input($table['name']) ."`
					CONVERT TO CHARACTER SET utf8mb4 COLLATE ". database::input($default_collation) .";"
				);
			}
		}
	}
