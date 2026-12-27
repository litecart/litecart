<?php

	// Delete some files
	perform_action('delete', [
		FS_DIR_APP . 'includes/boxes/box_region.inc.php',
		FS_DIR_APP . 'includes/templates/default.catalog/views/box_region.inc.php',
	]);

	$upgrade_started_at = microtime(true);
	$hostname_lookup_timeout = 60; // seconds

	database::query(
		"select * from ". DB_PREFIX ."newsletter_recipients
		where client_ip != '' and hostname = ''
		order by date_created desc
		limit 1000;"
	)->each(function($recipient) use ($upgrade_started_at, $hostname_lookup_timeout) {

		// Don't do this for more than 60 s
		if (microtime(true) - $upgrade_started_at > $hostname_lookup_timeout) return;

		database::query(
			"update ". DB_PREFIX ."newsletter_recipients
			set hostname = '". database::input(gethostbyaddr($recipient['client_ip'])) ."'
			where id = ". (int)$recipient['id'] ."
			limit 1;"
		);
	});
