<?php

	administrator::require_login();

	// The settings table has no datatype column, the type is carried by the
	// function name such as toggle() or number()
	$setting_datatype = function($function) {

		if (!preg_match('#^(\w+)#', (string)$function, $matches)) {
			return 'string';
		}

		return match($matches[1]) {
			'toggle' => 'boolean',
			'number' => 'number',
			'float', 'percent' => 'decimal',
			default => str_starts_with($matches[1], 'regional_') ? 'array' : 'string',
		};
	};

	document::$title[] = t('title_settings', 'Settings');

	breadcrumbs::add(t('title_settings', 'Settings'), document::ilink());

	if (empty($_GET['page']) || !is_numeric($_GET['page']) || $_GET['page'] < 1) {
		$_GET['page'] = 1;
	}

	if (isset($_POST['save'])) {

		try {

			foreach (array_keys($_POST['settings'] ?? []) as $key) {

				$setting = database::query(
					"select * from ". DB_PREFIX ."settings
					where `key` = '". database::input($key) ."'
					limit 1;"
				)->fetch();

				if (!$setting) {
					throw new Exception(t('error_setting_key_does_not_exist', 'The settings key does not exist'));
				}

				if (!empty($setting['required']) && empty($_POST['settings'][$key])) {
					throw new Exception(t('error_cannot_set_empty_value_for_setting', 'You cannot set an empty value for this setting'));
				}

				switch ($setting_datatype($setting['function'])) {

					case 'boolean':
					case 'bool':
						$value = !empty($_POST['settings'][$key]) ? '1' : '0';
						break;

					case 'csv':
						$value = implode(',', array_map(function($value){
							return preg_match('#", \R#', $value) ? '"' . str_replace('"', '""', $value) . '"' : $value;
						}, (array)($_POST['settings'][$key] ?? [])));
						break;

					case 'array':
						$value = json_encode((array)($_POST['settings'][$key] ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
						break;

					case 'json':
						$value = (string)($_POST['settings'][$key] ?? '');
						break;

					case 'number':
					case 'integer':
						$value = (int)($_POST['settings'][$key] ?? 0);
						break;

					case 'decimal':
					case 'float':
					case 'double':
						$value = (float)($_POST['settings'][$key] ?? 0);
						break;

					case 'string':
					default:
						$value = (string)($_POST['settings'][$key] ?? '');
						break;
				}

				database::query(
					"update ". DB_PREFIX ."settings
					set `value` = '". database::input($value) ."',
						updated_at = '". date('Y-m-d H:i:s') ."'
					where `key` = '". database::input($key) ."'
					limit 1;"
				);

				// Specific operations
				match($key) {

					'store_timezone' => file_put_contents(
						'storage://config.inc.php',
						preg_replace(
							'#ini_set\(\'date.timezone\'\, [^\)]+\);#',
							'ini_set(\'date.timezone\', \''. addcslashes($value, '"\\\'') .'\');',
							file_get_contents('storage://config.inc.php')
						)
					),

					default => null,
				};
			}

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::ilink(null, [], true, ['action']), 303);
			exit;

		} catch (Exception $e) {
			notices::add('success', $e->getMessage());
		}
	}

	$settings_group = database::query(
		"select *,
			coalesce(nullif(json_value(name, '$.". database::input(language::$selected['code']) ."'), ''), json_value(name, '$.en')) as name,
			coalesce(nullif(json_value(description, '$.". database::input(language::$selected['code']) ."'), ''), json_value(description, '$.en')) as description
		from ". DB_PREFIX ."settings_groups
		where `key` = '". database::input(__DOC__) ."'
		order by priority, `key`
		limit 1;"
	)->fetch();

	if (!$settings_group) {
		notices::add('errors', 'Invalid settings group ('. __DOC__ .')');
		return;
	}

	// Table Rows, Total Number of Rows, Total Number of Pages
	$settings = database::prepare(
		"select *,
			coalesce(nullif(json_value(title, '$.". database::input(language::$selected['code']) ."'), ''), json_value(title, '$.en')) as title,
			coalesce(nullif(json_value(description, '$.". database::input(language::$selected['code']) ."'), ''), json_value(description, '$.en')) as description
		from ". DB_PREFIX ."settings
		where `group_key` = '". database::input($settings_group['key']) ."'
		order by priority, `key` asc;"
	)->fetch_page(function(&$setting) use ($setting_datatype) {

		// Set Display Value
		switch (true) {

			case (preg_match('#^password#', $setting['function'])):
				$setting['display_value'] = '****************';
				break;

			case (preg_match('#^order_status\b#', $setting['function'])):
				$setting['display_value'] = $setting['value'] ? reference::order_status($setting['value'])->name : '';
				break;

			case (preg_match('#^page$#', $setting['function'])):
				$setting['display_value'] = $setting['value'] ? reference::page($setting['value'])->title : '';
				break;

			case (preg_match('#^regional_#', $setting['function'])):
				$setting['value'] = is_array($setting['value']) ? $setting['value'] : (!empty($setting['value']) ? json_decode($setting['value'], true) : []);
				$setting['display_value'] = isset($setting['value'][language::$selected['code']]) ? $setting['value'][language::$selected['code']] : '';
				break;

			case (preg_match('#^toggle\b#', $setting['function'])):
				// The toggle type is carried by the function arguments e.g. toggle("y/n")
				$labels = match (true) {
					str_contains($setting['function'], 'y/n') => ['on' => ['title_yes', 'Yes'], 'off' => ['title_no', 'No']],
					str_contains($setting['function'], 'e/d') => ['on' => ['title_enabled', 'Enabled'], 'off' => ['title_disabled', 'Disabled']],
					str_contains($setting['function'], 'a/i') => ['on' => ['title_active', 'Active'], 'off' => ['title_inactive', 'Inactive']],
					str_contains($setting['function'], 'o/o') => ['on' => ['title_on', 'On'], 'off' => ['title_off', 'Off']],
					default => ['on' => ['title_true', 'True'], 'off' => ['title_false', 'False']],
				};

				$state = match (true) {
					in_array($setting['value'], ['1', 'active', 'enabled', 'on', 'true', 'yes'], true) => 'on',
					in_array($setting['value'], ['', '0', 'inactive', 'disabled', 'off', 'false', 'no'], true) => 'off',
					default => null,
				};

				if ($state !== null) {
					[$key, $fallback] = $labels[$state];
					$setting['display_value'] = t($key, $fallback);
				}
				break;

			default:

				$setting['display_value'] = match($setting_datatype($setting['function'])) {

					'array', 'json' => json_encode($setting['value'], true),

					default => $setting['value'],
				};

				break;
		}

		// Set HTTP POST Value
		$_POST['settings'][$setting['key']] = match($setting_datatype($setting['function'])) {
			'array' => (array)$setting['value'],
			'boolean', 'bool' => !empty($setting['value']) ? '1' : '0',
			'csv' => str_getcsv($setting['value']),
			'decimal', 'float', 'double' => (float)$setting['value'],
			'json' => is_array($setting['value']) ? $setting['value'] : ($setting['value'] ? json_decode($setting['value'], true) : []),
			'number', 'integer' => (int)$setting['value'],
			default => (string)$setting['value'],
		};

	}, null, $_GET['page'], null, $num_rows, $num_pages);

?>
<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= t('title_settings', 'Settings') ?> &ndash; <?= f::escape_html($settings_group['name']) ?>
		</div>
	</header>

	<?= f::form_begin('settings_form', 'post') ?>

		<table class="table data-table">
			<thead>
				<tr>
					<th style="width: 35%;"><?= t('title_key', 'Key') ?></th>
					<th><?= t('title_value', 'Value') ?></th>
					<th></th>
				</tr>
			</thead>

			<tbody>
				<?php foreach ($settings as $setting) { ?>
				<?php if (isset($_GET['action']) && $_GET['action'] == 'edit' && ($_GET['key'] ?? '') == $setting['key']) { ?>
				<tr>
					<td>
						<strong><?= $setting['title'] ?></strong><br>
						<?= $setting['description'] ?>
					</td>
					<td><?= f::form_function('settings['.$setting['key'].']', $setting['function'], true) ?></td>
					<td class="text-end">
						<?= f::form_button_predefined('save') ?>
						<?= f::form_button_predefined('cancel') ?>
					</td>
				</tr>
				<?php } else { ?>
				<tr>
					<td class="text-start"><a class="link" href="<?= document::href_ilink(null, ['action' => 'edit', 'key' => $setting['key']]) ?>" title="<?= t('title_edit', 'Edit') ?>"><?= $setting['title'] ?></a></td>
					<td style="white-space: normal;">
						<div style="max-height: 200px; overflow-y: auto;" title="<?= f::escape_html($setting['description']) ?>">
							<?= nl2br((string)($setting['display_value'] ?? ''), false) ?>
						</div>
					</td>
					<td class="text-end">
						<a class="btn btn-default btn-sm" href="<?= document::href_ilink(null, ['action' => 'edit', 'key' => $setting['key']]) ?>" title="<?= t('title_edit', 'Edit') ?>">
							<?= f::draw_fonticon('edit') ?>
						</a>
					</td>
				</tr>
				<?php } ?>
				<?php } ?>
			</tbody>
		</table>

	<?= f::form_end() ?>

	<?php if ($num_pages > 1) { ?>
	<footer class="card-footer">
		<?= f::draw_pagination($num_pages) ?>
	</footer>
	<?php } ?>
</article>

<script>
	$(':input[name="settings[store_zone_code]"]:disabled').prop('disabled', false);
	$(':input[name="settings[default_zone_code]"]:disabled').prop('disabled', false);
</script>
