<?php

	administrator::require_login();

	breadcrumbs::add(t('title_about', 'About'), document::link());

	if (!isset($_GET['page']) || !is_numeric($_GET['page']) || $_GET['page'] < 1) {
		$_GET['page'] = 1;
	}

	// Log entries carry a timestamp prefix; PHP prepends the native format for error_log(), the database writer uses [Y-m-d H:i:s e]
	$entry_timestamp_pattern = '#\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2} [^\]\n]+|\d{1,2}-[a-zA-Z]+-\d{4} \d{2}:\d{2}:\d{2} [a-zA-Z/_]+)\](?: ?)#';

	// Splits the log into entries with character ranges, so occurrences can be grouped and removed
	$parse_error_log = function(string $content, int $fallback_timestamp = 0) use ($entry_timestamp_pattern) {

		$entries = [];

		$matches = [];
		preg_match_all($entry_timestamp_pattern, $content, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);

		if (!$matches) {

			// Content logged before entries got a timestamp prefix
			if (trim($content) !== '') {
				$entries[] = [
					'start' => 0,
					'end' => strlen($content),
					'timestamp' => $fallback_timestamp,
					'error' => trim($content),
					'backtrace' => trim($content),
				];
			}

			return $entries;
		}

		// Content logged before the first entry got a timestamp prefix
		$leading = substr($content, 0, $matches[0][0][1]);

		if (trim($leading) !== '') {
			$leading_lines = preg_split('#(?:\r\n?|\n)#', $leading);
			$entries[] = [
				'start' => 0,
				'end' => $matches[0][0][1],
				'timestamp' => $fallback_timestamp,
				'error' => trim($leading_lines[0]),
				'backtrace' => trim(implode(PHP_EOL, $leading_lines)),
			];
		}

		foreach ($matches as $index => $match) {

			// A timestamp prefix may sit mid-line when the previous entry lost its trailing newline
			$start = $match[0][1];
			$body_start = $start + strlen($match[0][0]);
			$end = isset($matches[$index + 1]) ? $matches[$index + 1][0][1] : strlen($content);

			$body = substr($content, $body_start, $end - $body_start);
			$lines = preg_split('#(?:\r\n?|\n)#', $body);

			$entries[] = [
				'start' => $start,
				'end' => $end,
				'timestamp' => strtotime($match[1][0]) ?: $fallback_timestamp,
				'error' => trim($lines[0]),
				'backtrace' => trim(implode(PHP_EOL, array_slice($lines, 1))),
			];
		}

		return $entries;
	};

	if (isset($_POST['clear_all'])) {

		try {

			$log_file = ini_get('error_log');
			file_put_contents($log_file, '');
			notices::add('success', t('success_changes_saved', 'Changes saved'));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['delete'])) {

		try {

			if (empty($_POST['errors'])) {
				throw new Exception(t('error_must_select_errors', 'You must select errors'));
			}

			$log_file = ini_get('error_log');

			ini_set('memory_limit', -1); // Unlimit memory for reading log file
			$content = file_get_contents($log_file);

			foreach ($_POST['errors'] as $error) {

				$ranges = [];

				foreach ($parse_error_log($content, (int)filemtime($log_file)) as $entry) {
					if ($entry['error'] !== $error) continue;
					$ranges[] = [$entry['start'], $entry['end']];
				}

				if (!$ranges) {
					throw new Exception('Failed deleting error from log');
				}

				// Remove from the end backwards so the earlier offsets stay valid
				for ($index = count($ranges) - 1; $index >= 0; $index--) {
					$content = substr($content, 0, $ranges[$index][0]) . substr($content, $ranges[$index][1]);
				}
			}

			file_put_contents($log_file, $content);

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	// CPU Usage
	if (strtoupper(substr(PHP_OS, 0, 3)) != 'WIN') {
		if (function_exists('sys_getloadavg')) {
			$cpu_usage = round(sys_getloadavg()[0], 2);
		}
	}

	// Memory Usage
	if (strtoupper(substr(PHP_OS, 0, 3)) != 'WIN') {

		if (@is_readable('/proc/meminfo')) {
			$fh = fopen('/proc/meminfo','r');

			while ($line = fgets($fh)) {
				$pieces = [];
				if (preg_match('#^MemTotal:\s+(\d+)\skB$#', $line, $pieces)) {
					$ram_usage = $pieces[1];
					continue;
				}
				if (preg_match('#^MemFree:\s+(\d+)\skB$#', $line, $pieces)) {
					$ram_free = $pieces[1];
					continue;
				}
			}

			fclose($fh);

			$ram_usage = round($ram_usage / ($ram_usage + $ram_free) * 100, 2);
		}
	}

	// Server Uptime
	if (strtoupper(substr(PHP_OS, 0, 3)) != 'WIN') {
		if (@is_readable('/proc/uptime')) {
			$raw_uptime = round((float)file_get_contents('/proc/uptime'));
			$seconds = fmod($raw_uptime, 60);  $raw_uptime = intdiv($raw_uptime, 60);
			$minutes = $raw_uptime % 60;  $raw_uptime = intdiv($raw_uptime, 60);
			$hours = $raw_uptime % 24;  $raw_uptime = intdiv($raw_uptime, 24);
			$days = $raw_uptime;

			if ($days) {
				$uptime = $days .' day(s)';
			} else if ($hours) {
				$uptime = $hours .' hour(s)';
			} else if ($minutes) {
				$uptime = $minutes .' minute(s)';
			} else if ($seconds) {
				$uptime = $seconds .' second(s)';
			}
		}
	}

	$machine = [
		'name' => php_uname('n'),
		'architecture' => php_uname('m'),
		'os' => [
			'name' => php_uname('s') .' '. php_uname('r'),
			'version' => php_uname('v'),
		],
		'ip_address' => $_SERVER['SERVER_ADDR'],
		'hostname' => reverse_dns($_SERVER['SERVER_ADDR']),
		'cpu_usage' => $cpu_usage ?? '',
		'memory_usage' => $ram_usage ?? '',
		'uptime' =>  $uptime ?? '',
	];

	$web_server = [
		'name' => $_SERVER['SERVER_SOFTWARE'] ?? '',
		'sapi' => php_sapi_name(),
		'current_user' => get_current_user(),
		'loaded_modules' => function_exists('apache_get_modules') ? apache_get_modules() : [],
	];

	$php = [
		'config_path' => php_ini_loaded_file(),
		'version' => PHP_VERSION .' ('. ((PHP_INT_SIZE === 8) ? '64-bit' : '32-bit') .')',
		'whoami' => (function_exists('exec') && !in_array('exec', preg_split('#\s*,\s*#', ini_get('disabled_functions')))) ? exec('whoami') : '',
		'loaded_extensions' => (function_exists('get_loaded_extensions') && !in_array('get_loaded_extensions', preg_split('#\s*,\s*#', ini_get('disabled_functions')))) ? get_loaded_extensions() : [],
		'disabled_functions' => ini_get('disabled_functions') ?  preg_split('#\s*,\s*#', ini_get('disabled_functions')) : [],
		'memory_limit' => ini_get('memory_limit'),
		'ini' => ini_get_all(null, false),
	];

	sort($php['loaded_extensions'], SORT_NATURAL);
	sort($php['disabled_functions'], SORT_NATURAL);

	$database = [
		'name' => database::server_info(),
		'library' => mysqli_get_client_info(),
		'hostname' => DB_SERVER,
		'user' => DB_USERNAME,
		'database' => DB_DATABASE,
		'variables' => database::query(
			"SHOW VARIABLES
			WHERE Variable_name IN (
				'character_set_system',
				'character_set_client',
				'character_set_connection',
				'character_set_results',
				'collation_connection',
				'global.time_zone',
				'session.time_zone',
				'max_connections',
				'max_user_connections',
				'wait_timeout',
				'interactive_timeout',
				'sql_mode',
				'innodb_buffer_pool_size'
			);"
		)->fetch_all('Value', 'Variable_name'),
	];

	// Errors
	$errors = [];

	if ($log_file = ini_get('error_log')) {

		if (($filesize = filesize($log_file)) > 1024e6) {
			notices::add('warnings', t('warning_truncating_extremely_large_log_file', 'Truncating an extremely large log file') .' ('. f::format_number($filesize / (1024 * 1024)) .' Mbytes)');
			file_put_contents($log_file, '');
		}

		$iniatial_memory_limit = ini_get('memory_limit');
		ini_set('memory_limit', -1); // Unlimit memory for reading log file

		$entries = $parse_error_log(file_get_contents($log_file), (int)filemtime($log_file));

		foreach ($entries as $entry) {

			if ($entry['error'] === '') continue;

			$checksum = crc32($entry['error']);

			if (!isset($errors[$checksum])) {
				$errors[$checksum] = [
					'error' => $entry['error'],
					'backtrace' => $entry['backtrace'],
					'occurrences' => 1,
					'last_occurrence' => $entry['timestamp'],
					'critical' => preg_match('#(Parse|Fatal) error:#is', $entry['error']) ? true : false,
				];
			} else {
				$errors[$checksum]['occurrences']++;
				$errors[$checksum]['last_occurrence'] = max($errors[$checksum]['last_occurrence'], $entry['timestamp']);
			}
		}

		uasort($errors, function($a, $b) {

			if ($a['critical'] != $b['critical']) {
				return ($a['critical'] > $b['critical']) ? -1 : 1;
			}

			if ($a['occurrences'] != $b['occurrences']) {
				return ($a['occurrences'] > $b['occurrences']) ? -1 : 1;
			}

			return ($a['last_occurrence'] > $b['last_occurrence']) ? -1 : 1;
		});

		$rows_per_page = settings::get('data_table_rows_per_page');
		$num_pages = ceil(count($errors) / $rows_per_page);

		$errors = array_slice($errors, ($_GET['page'] - 1) * $rows_per_page, $rows_per_page, true);

		unset($entries);

		ini_set('memory_limit', $iniatial_memory_limit); // Restore limit
	}

?>
<style>
.tabs {
	background: transparent;
	border-bottom: none;
}

.tabs .nav-link:not(.active) {
	background: #eee;
}

.tab-contents {
	margin: 0;
	background: none;
}

#box-about {
	position: relative;
	overflow: hidden;
}

#box-about table + table {
	margin-top: 2em;
}

#box-about tbody th {
	text-align: left;
}

#box-about tr > *:first-child {
	width: 250px;
}

#box-about meter {
	width: 500px;
}

#box-about .credits-wrapper {
	position: absolute;
	top: 2em;
	inset-inline-end: 2em;
	width: 400px;
	height: 600px;
	padding: 2em;
	background: #fff;
	border: 1px solid var(--default-border-color);
	box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
	border-radius: var(--border-radius);
	overflow: hidden;
	transform: translateY(0%);
	z-index: 999;
}

#box-error-log tr.critical {
	background: #c002;
}

#box-error-log td {
	white-space: wrap !important;
	cursor: default;
}

#box-error-log .backtrace {
	background: #f8f8f8;
	white-space: pre-wrap;
	padding: 1em;
	border: 1px solid var(--default-border-color);
	border-radius: var(--border-radius);
	font-family: monospace;
	tab-size: 2;
}
</style>

<nav class="tabs">
	<a class="tab-item active" data-toggle="tab" href="#tab-system"><?= t('title_system', 'System') ?></a>
	<a class="tab-item" data-toggle="tab" href="#tab-php-ini"><?= t('title_php_ini', 'PHP.ini') ?></a>
	<a class="tab-item" data-toggle="tab" href="#tab-errors"><?= t('title_error_log', 'Error Log') ?></a>
</nav>

<div class="tab-contents">
	<section id="tab-system" class="tab-content active">
		<article id="box-about" class="card">
			<header class="card-header">
				<div class="card-title">
					<?= PLATFORM_NAME ?> <?= PLATFORM_VERSION ?>
				</div>
			</header>

			<table class="table data-table">
				<thead>
					<tr>
						<th colspan="2">Application</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<th>System Path</th>
						<td><?= FS_DIR_APP ?></td>
					</tr>
					<tr>
						<th>Document Root</th>
						<td><?= DOCUMENT_ROOT ?></td>
					</tr>
					<tr>
						<th>Web Path</th>
						<td><?= WS_DIR_APP ?></td>
					</tr>
				</tbody>
			</table>

			<table class="table data-table">
				<thead>
					<tr>
						<th colspan="2">Machine</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<th>Name</th>
						<td><?= $machine['name'] ?></td>
					</tr>
					<tr>
						<th>IP Address</th>
						<td><?= $machine['ip_address'] ?></td>
					</tr>
					<tr>
						<th>Hostname</th>
						<td><?= $machine['hostname'] ?></td>
					</tr>
					<tr>
						<th>Operating System</th>
						<td><?= $machine['os']['name'] ?></td>
					</tr>
					<tr>
						<th>Operating System Version</th>
						<td><?= $machine['os']['version'] ?></td>
					</tr>
					<tr>
						<th>System Architecture</th>
						<td><?= $machine['architecture'] ?></td>
					</tr>
					<tr>
						<th>CPU Usage</th>
						<td><?= !empty($machine['cpu_usage']) ? '<meter class="cpu-usage" value="'. (float)$machine['cpu_usage'] .'" max="100" min="0" high="30" low="10" optimum="5"></meter>' : '<em>n/a</em>' ?></td>
					</tr>
					<tr>
						<th>Memory Usage</th>
						<td><?= !empty($machine['memory_usage']) ? '<meter class="memory-usage" value="'. (float)$machine['memory_usage'] .'" max="100" min="0" high="30" low="10" optimum="5"></meter>' : '<em>n/a</em>' ?></td>
					</tr>
					<tr>
						<th>Uptime</th>
						<td><?= $uptime ?? '<em>n/a</em>' ?></td>
					</tr>
				</tbody>
			</table>

			<table class="table data-table">
				<thead>
					<tr>
						<th colspan="2">Web Server</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<th>Daemon</th>
						<td><?= $web_server['name'] ?? '<em>Unknown</em>' ?></td>
					</tr>
					<tr>
						<th>SAPI</th>
						<td><?= $web_server['sapi'] ?? '<em>Unknown</em>' ?></td>
					</tr>
					<tr>
						<th>Current User</th>
						<td><?= $web_server['current_user'] ?? '<em>Unknown</em>' ?></td>
					</tr>
					<tr>
						<th>Enabled Modules</th>
						<td><?= !empty($web_server['loaded_modules']) ? implode(', ', $web_server['loaded_modules']) : '<em>n/a</em>' ?></td>
					</tr>
				</tbody>
			</table>

			<table class="table data-table">
				<thead>
					<tr>
						<th colspan="2">PHP</th>
					</tr>
				</thead>

				<tbody>
					<tr>
						<th>Version</th>
						<td><?= $php['version'] ?></td>
					</tr>
					<tr>
						<th>Configuration File</th>
						<td><?= $php['config_path'] ?? '<em>Unknown</em>' ?></td>
					</tr>
					<tr>
						<th>Whoami</th>
						<td><?= $php['whoami'] ?? '<em>Unknown</em>' ?></td>
					</tr>
					<tr>
						<th>PHP Extensions</th>
						<td style="columns: 100px auto;"><div><?= !empty($php['loaded_extensions']) ? implode('</div><div>', $php['loaded_extensions']) : '<em>None</em>' ?></div></td>
					</tr>
					<tr>
						<th>Disabled PHP Functions</th>
						<td><?= !empty($php['disabled_functions']) ? implode(', ', $php['disabled_functions']) : '<em>None</em>' ?></td>
					</tr>
					<tr>
						<th>Memory Limit</th>
						<td><?= ($php['memory_limit'] ?? '<em>n/a</em>') ?></td>
					</tr>
				</tbody>
			</table>

			<table class="table data-table">
				<thead>
					<tr>
						<th colspan="2">Database</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<th>Server Name</th>
						<td><?= $database['name'] ?? '-' ?></td>
					</tr>
					<tr>
						<th>Client Library</th>
						<td><?= $database['library'] ?? '-' ?></td>
					</tr>
					<tr>
						<th>Hostname</th>
						<td><?= $database['hostname'] ?></td>
					</tr>
					<tr>
						<th>User</th>
						<td><?= $database['user'] ?></td>
					</tr>
					<tr>
						<th>Database</th>
						<td><?= $database['database'] ?></td>
					</tr>
					<tr>
						<th>Variables</th>
						<td><pre><?= f::format_json($database['variables']) ?></pre></td>
					</tr>
				</tbody>
			</table>
		</article>
	</section>

	<section id="tab-php-ini" class="tab-content">
		<article class="card">
			<header class="card-header">
				<div class="card-title">
					<?= t('title_php_configuration', 'PHP Configuration') ?>
				</div>
				<div>&nbsp;</div>
			</header>

			<div class="card-action">
				<?= f::form_input_search('filter', true, ['placeholder' => t('title_filter', 'Filter')]) ?>
			</div>

			<table id="php-config" class="table data-table">
				<thead>
					<tr>
						<th><?= t('title_setting', 'Setting') ?></th>
						<th><?= t('title_value', 'Value') ?></th>
					</tr>
				</thead>

				<tbody>
					<?php foreach ($php['ini'] as $key => $value) { ?>
					<tr>
						<td><tt><?= f::escape_html($key) ?></tt></td>
						<td><?= f::escape_html($value) ?></td>
					</tr>
					<?php } ?>
				</tbody>
			</table>
		</article>
	</section>

	<section id="tab-errors" class="tab-content">
		<article id="box-error-log" class="card">
			<header class="card-header">
				<div class="card-title">
					<?= t('title_error_log', 'Error Log') ?>
				</div>
			</header>

			<?= f::form_begin('errors_form', 'post') ?>

				<div class="card-action">
					<?= f::form_button('clear_all', t('title_clear_all', 'Clear All'), 'submit', [], 'icon-broom') ?>
				</div>

				<table class="table data-table">
					<thead>
						<tr>
							<th class="text-center"><?= f::draw_fonticon('icon-square-check checkbox-toggle', 'data-toggle="checkbox-toggle"') ?></th>
							<th class="main"><?= t('title_error', 'Error') ?></th>
							<th><?= t('title_occurrences', 'Occurrences') ?></th>
							<th><?= t('title_last_occurrence', 'Last Occurrence') ?></th>
						</tr>
					</thead>

					<tbody>
						<?php foreach ($errors as $error) { ?>
						<tr<?= $error['critical'] ? ' class="critical"' : '' ?>>
							<td><?= f::form_checkbox('errors[]', $error['error']) ?></td>
							<td style="white-space: normal;">
								<?= f::escape_html($error['error']) ?><br>
								<div class="backtrace"><?= f::escape_html($error['backtrace']) ?></div>
							</td>
							<td class="text-center"><?= $error['occurrences'] ?></td>
							<td><?= f::datetime_when($error['last_occurrence']) ?></td>
						</tr>
						<?php } ?>
					</tbody>
				</table>

				<div class="card-body">
					<fieldset id="actions">
						<legend><?= t('title_with_selected', 'With Selected') ?></legend>
						<?= f::form_button_predefined('delete') ?>
					</fieldset>
				</div>

				<?php if ($num_pages > 1) { ?>
				<div class="card-body">
					<?= f::draw_pagination($num_pages) ?>
				</div>
				<?php } ?>

			<?= f::form_end() ?>
		</article>
	</section>
</div>

<script>
	<?php if (!empty($machine['cpu_usage']) || !empty($machine['memory_usage'])) { ?>
	setInterval(function() {
		$.ajax({
			cache: false,
			dataType: 'html',
			success: function(result) {
				var $cpu_usage = $('meter.cpu-usage', result);
				var $memory_usage = $('meter.memory-usage', result);
				$('meter.cpu-usage').replaceWith($cpu_usage)
				$('meter.memory-usage').replaceWith($memory_usage)
			},
		});
	}, 3000);
	<?php } ?>

	// Filter
	$('input[name="filter"]').on('input', function() {
		var filter = $(this).val().toLowerCase();
		$('#php-config tbody tr').each(function() {
			if ($(this).text().toLowerCase().indexOf(filter) !== -1) {
				$(this).show();
			} else {
				$(this).hide();
			}
		});
	});

	// Checkbox toggle
	$('#tab-errors .data-table :checkbox').on('change', function() {
		$('#tab-errors #actions').prop('disabled', !$('#tab-errors .data-table :checked').length);
	});

	// Initial state
	$('#tab-errors #actions').prop('disabled', !$('#tab-errors .data-table :checked').length);
</script>