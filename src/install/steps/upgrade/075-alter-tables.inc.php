<?php

  ### Modify Table Columns ############################################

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

			// Add/change columns
			foreach ($table['columns'] as $column_name => $column) {

				if ($table_exists && database::query(
					"SHOW COLUMNS FROM `". database::input($table['name']) ."`
					LIKE '". database::input($column_name) ."';"
				)->num_rows) {
					$column_exists = true;
				} else {
					$column_exists = false;
				}

				if ($table_exists) {

					if ($column_exists) {
						$sql .= 'CHANGE COLUMN `'. database::input($column_name) .'` `'. database::input($column_name) .'` '. $column['type'];
					} else {
						$sql .= 'ADD COLUMN `'. database::input($column_name) .'` '. $column['type'];
					}

				} else {
					$sql .= '  `'. database::input($column_name) .'` '. $column['type'];
				}

				if (isset($column['length']) && strpos($column['type'], '(') === false) {
					$sql .= '('. $column['length'] .')';
				}

				if (isset($column['unsigned']) && $column['unsigned'] === true) {
					$sql .= ' UNSIGNED';
				}

				if (!empty($column['nullable'])) {
					$sql .= ' NULL';
				} else {
					$sql .= ' NOT NULL';
				}

				if (isset($column['auto_increment']) && $column['auto_increment'] === true) {
					$sql .= ' AUTO_INCREMENT';
				}

				if (isset($column['default'])) {
					// MySQL 8.0+ requires parentheses around DEFAULT for BLOB/TEXT/JSON/GEOMETRY columns
					$blob_text = in_array(strtoupper($column['type']), ['TEXT', 'TINYTEXT', 'MEDIUMTEXT', 'LONGTEXT', 'BLOB', 'TINYBLOB', 'MEDIUMBLOB', 'LONGBLOB', 'JSON', 'GEOMETRY']);
					$sql .= ' DEFAULT '. ($blob_text ? '('. $column['default'] .')' : $column['default']);
				}

				if (!empty($column['on_update'])) {
					$sql .= ' ON UPDATE '. $column['on_update'];
				}

				if ($table_exists && !$column_exists && $last_column) {
					$sql .= ' AFTER `'. $last_column .'`';
				}

				$sql .= ',' . PHP_EOL;

				$last_column = $column_name;
			}

			// Create primary key
			if (!empty($table['primary_key'])) {
				if ($table_exists) {
					if (database::query(
						"SHOW INDEX FROM `". database::input($table['name']) ."`
						WHERE Key_name = 'PRIMARY';"
					)->num_rows) {
						// An AUTO_INCREMENT column can only lose its key in the same statement that restores it
						$sql .= 'DROP PRIMARY KEY,' . PHP_EOL;
					}
					$sql .= 'ADD PRIMARY KEY (`'. implode('`, `', database::input($table['primary_key'])) .'`),' . PHP_EOL;
				} else {
					$sql .= '  PRIMARY KEY (`'. implode('`, `', database::input($table['primary_key'])) .'`),' . PHP_EOL;
				}
			}

			// Create unique keys
			if (!empty($table['unique_keys'])) {
				foreach ($table['unique_keys'] as $key_name => $key_columns) {
					if ($table_exists) {
						$sql .= 'ADD CONSTRAINT `'. database::input($key_name) .'` UNIQUE (`'. implode('`, `', database::input($key_columns)) .'`),' . PHP_EOL;
					} else {
						$sql .= '  CONSTRAINT `'. database::input($key_name) .'` UNIQUE (`'. implode('`, `', database::input($key_columns)) .'`),' . PHP_EOL;
					}
				}
			}

			// Create fulltext keys
			if (isset($table['fulltext_keys'])) {
				foreach ($table['fulltext_keys'] as $key_name => $key_columns) {
					if ($table_exists) {
						$sql .= 'ADD FULLTEXT KEY `'. database::input($key_name) .'` (`'. implode('`, `', database::input($key_columns)) .'`),' . PHP_EOL;
					} else {
						$sql .= '  FULLTEXT KEY `' . database::input($key_name) . '` (`' . implode('`, `', database::input($key_columns)) . '`),' . PHP_EOL;
					}
				}
			}

			// Create keys
			if (!empty($table['keys'])) {
				foreach ($table['keys'] as $key_name => $key_columns) {
					if ($table_exists) {
						$sql .= 'ADD KEY `'. database::input($key_name) .'` (`'. implode('`, `', database::input($key_columns)) .'`),' . PHP_EOL;
					} else {
						$sql .= '  KEY `'. database::input($key_name) .'` (`'. implode('`, `', database::input($key_columns)) .'`),' . PHP_EOL;
					}
				}
			}

			// Create check constraints
			if (!empty($table['check_constraints'])) {
				foreach ($table['check_constraints'] as $name => $expression) {
					if ($table_exists) {
						$sql .= 'ADD CONSTRAINT `'. database::input($name) .'` CHECK ('. $expression .'),' . PHP_EOL;
					} else {
						$sql .= '  CONSTRAINT `'. database::input($name) .'` CHECK ('. $expression .'),' . PHP_EOL;
					}
				}
			}

			if ($table_exists) {
				$sql = rtrim($sql, ", \r\n") . ';';
			} else {
				$sql = rtrim($sql, ", \r\n") . PHP_EOL . ") ENGINE='InnoDB' ROW_FORMAT=DYNAMIC DEFAULT CHARSET='utf8mb4' COLLATE='". database::input($default_collation) ."';";
			}

			database::query($sql);

			echo ' <span class="ok">[OK]</span></p>' . PHP_EOL . PHP_EOL;

		} catch (Throwable $t) {
			echo implode(PHP_EOL, [
				'<span class="error">[Error]</span>',
				'<div class="error-message">'. $t->getMessage() .'</div></p>',
				'',
				'',
			]);
		}
	}
