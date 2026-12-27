<?php

	// Drop the columns that the patch removes, skipping the ones that are already gone
	foreach ([
		['table' => 'customers', 'column' => 'date_blocked_until'],
		['table' => 'customers', 'column' => 'login_attempts'],
		['table' => 'users', 'column' => 'login_attempts'],
	] as $column) {

		if (database::query(
			"SHOW COLUMNS FROM ". DB_PREFIX .$column['table']."
			LIKE '".$column['column']."';"
		)->num_rows) continue;

		database::query(
			"ALTER TABLE ". DB_PREFIX .$column['table']."
			DROP COLUMN `".$column['column']."`;"
		);
	}
