<?php

	administrator::require_login();

	document::$title[] = t('title_secrets', 'Secrets');

	breadcrumbs::add(t('title_settings', 'Settings'), document::ilink());
	breadcrumbs::add(t('title_secrets', 'Secrets'), document::ilink());

	if (isset($_POST['save_secret'])) {

		try {

			$key = trim((string)($_POST['key'] ?? ''));

			if ($key === '') {
				throw new Exception(t('error_secret_key_required', 'A key is required'));
			}

			if (isset($_POST['json'])) {

				// A structured editor posts one field per key, so a credential pair stays in one row
				$fields = is_array($_POST['fields'] ?? null) ? $_POST['fields'] : [];

				$filled = array_filter($fields, fn($value) => trim((string)$value) !== '');

				// Everything blank is a page save, not a replace
				if (!$filled && ent_secret::has($key)) {
					notices::add('success', t('success_secret_unchanged', 'Secret left unchanged'));
				} else {
					ent_secret::set($key, json_encode(array_map('strval', $fields), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
					notices::add('success', t('success_secret_saved', 'Secret saved'));
				}

			} else {

				$value = (string)($_POST['value'] ?? '');

				// A blank field leaves the stored value alone, the same as the structured editor
				if ($value === '') {
					notices::add('success', t('success_secret_unchanged', 'Secret left unchanged'));
				} else {
					ent_secret::set($key, $value);
					notices::add('success', t('success_secret_saved', 'Secret saved'));
				}
			}

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}

		redirect(document::ilink(null, [], true, ['action', 'key']), 303);
		exit;
	}

	if (isset($_POST['delete_secret'])) {

		try {

			ent_secret::delete((string)($_POST['key'] ?? ''));

			notices::add('success', t('success_secret_deleted', 'Secret deleted'));

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}

		redirect(document::ilink(null, [], true, ['action', 'key']), 303);
		exit;
	}

	// A stored value that decodes to a JSON object is edited as one field per key
	$secret_json_fields = function(string $key): ?array {

		$raw = ent_secret::get($key);

		if ($raw === '') {
			return null;
		}

		$decoded = json_decode($raw, true);

		// A list is data, not a set of named fields
		if (!is_array($decoded) || array_is_list($decoded)) {
			return null;
		}

		return $decoded;
	};

	// Renders the editor for one vault secret, never passing a stored value into the markup
	$render_secret_input = function(string $key) use ($secret_json_fields): void {

		$fields = $secret_json_fields($key);

		echo f::form_input_hidden('key', $key);

		if ($fields === null) {
			echo f::form_input_password('value', '');
			return;
		}

		echo f::form_input_hidden('json', '1');

		foreach (array_keys($fields) as $field) {

			echo '<label class="form-group">'
				.'<div class="form-label">'. f::escape_html($field) .'</div>'
				. f::form_input_password('fields['.$field.']', '')
				.'</label>';
		}
	};

	$vault_secrets = database::query(
		"select `key`, updated_at, created_at from ". DB_PREFIX ."secrets
		order by `key` asc;"
	)->fetch_all();

	$setting_secrets = database::query(
		"select `key`, `group_key`, `value` from ". DB_PREFIX ."settings
		where `function` like 'password%'
		order by `key` asc;"
	)->fetch_all();

	// A secret declared by a module lives in the module settings blob, edited on the module screen
	$module_dirs = [
		'am_' => ['authentication', 'edit_authentication'],
		'chk_' => ['checkout', 'edit_checkout'],
		'cm_' => ['customer', 'edit_customer'],
		'job_' => ['jobs', 'edit_job'],
		'om_' => ['order', 'edit_order'],
		'pm_' => ['payment', 'edit_payment'],
		'sm_' => ['shipping', 'edit_shipping'],
		'tm_' => ['translation', 'edit_translation'],
	];

	$module_secrets = [];
	$unmanaged_modules = [];

	$modules = database::query(
		"select module_id, settings from ". DB_PREFIX ."modules
		order by module_id;"
	)->fetch_all();

	foreach ($modules as $module) {

		$module_id = $module['module_id'];
		$settings = json_decode((string)$module['settings'], true);

		if (!is_array($settings)) continue;

		$installed = false;
		$edit_doc = '';

		foreach ($module_dirs as $prefix => $meta) {

			if (!str_starts_with($module_id, $prefix)) continue;

			$edit_doc = $meta[1];
			$installed = is_file('app://shared/modules/'. $meta[0] .'/'. $module_id .'.inc.php');
			break;
		}

		// Encrypted at rest, but with no module left to declare or edit it
		if (!$installed) {

			if (preg_match('#"v1:[^"]+"#', (string)$module['settings'])) {
				$unmanaged_modules[] = $module_id;
			}

			continue;
		}

		try {
			$instance = new $module_id;
			$structure = $instance->settings();
		} catch (Throwable $e) {
			continue;
		}

		foreach ($structure as $setting) {

			if (empty($setting['function']) || !preg_match('#^password#', $setting['function'])) continue;

			$module_secrets[] = [
				'module_id' => $module_id,
				'key' => $setting['key'],
				'title' => $setting['title'] ?? $setting['key'],
				'description' => $setting['description'] ?? '',
				'stored' => !empty($settings[$setting['key']]),
				'edit_doc' => $edit_doc,
			];
		}
	}

	$editing = isset($_GET['action']) && $_GET['action'] == 'edit' ? ($_GET['key'] ?? '') : '';

?>
<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= t('title_vault_secrets', 'Vault Secrets') ?>
		</div>
		<div class="card-body">
			<?= t('description_vault_secrets', 'Credentials stored in their own table, encrypted at rest. Leave the field blank to keep the stored value.') ?>
		</div>
	</header>

	<?= f::form_begin('vault_form', 'post') ?>

		<table class="table data-table">
			<thead>
				<tr>
					<th><?= t('title_key', 'Key') ?></th>
					<th class="text-end"><?= t('title_updated_at', 'Updated') ?></th>
					<th class="text-end"><?= t('title_actions', 'Actions') ?></th>
				</tr>
			</thead>

			<tbody>
				<?php foreach ($vault_secrets as $secret) { ?>
				<?php if ($editing !== '' && $editing === $secret['key']) { ?>
				<tr>
					<td>
						<?php $render_secret_input($secret['key']); ?>
					</td>
					<td class="text-end">
						<?= f::form_button('save_secret', t('title_save', 'Save'), 'submit', ['class' => 'btn btn-success'], 'save') ?>
						<?= f::form_button_predefined('cancel') ?>
					</td>
					<td class="text-end">
						<?= f::form_button('delete_secret', t('title_delete', 'Delete'), 'submit', ['formnovalidate' => true, 'class' => 'btn btn-danger', 'data-toggle' => 'confirm', 'data-confirm' => t('text_are_you_sure', 'Are you sure?')], 'delete') ?>
					</td>
				</tr>
				<?php } else { ?>
				<tr>
					<td><a class="link" href="<?= document::href_ilink(null, ['action' => 'edit', 'key' => $secret['key']]) ?>"><?= f::escape_html($secret['key']) ?></a></td>
					<td class="text-end"><?= f::datetime_format('datetime', $secret['updated_at']) ?></td>
					<td class="text-end">
						<a class="btn btn-default btn-sm" href="<?= document::href_ilink(null, ['action' => 'edit', 'key' => $secret['key']]) ?>" title="<?= t('title_edit', 'Edit') ?>">
							<?= f::draw_fonticon('edit') ?>
						</a>
					</td>
				</tr>
				<?php } ?>
				<?php } ?>

				<?php if ($editing !== '' && !in_array($editing, array_column($vault_secrets, 'key'), true)) { ?>
				<tr>
					<td>
						<?php $render_secret_input($editing); ?>
					</td>
					<td class="text-end"><?= t('title_new', 'New') ?></td>
					<td class="text-end"><?= f::form_button('save_secret', t('title_save', 'Save'), 'submit', ['class' => 'btn btn-success'], 'save') ?></td>
				</tr>
				<?php } ?>
			</tbody>
		</table>

	<?= f::form_end() ?>

	<div class="card-body">
		<form method="get">
			<div class="input-group">
				<?= f::form_input_text('key', !empty($_GET['add_key']) ? $_GET['add_key'] : '', ['placeholder' => t('text_new_secret_key', 'New secret key')]) ?>
				<button class="btn btn-default" name="action" value="edit" type="submit">
					<?= t('title_add', 'Add') ?>
				</button>
			</div>
		</form>
	</div>
</article>

<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= t('title_module_secrets', 'Module Secrets') ?>
		</div>
		<div class="card-body">
			<?= t('description_module_secrets', 'Declared by a module as a password(). Encrypted inside the module settings, and edited on the module screen.') ?>
		</div>
	</header>

	<table class="table data-table">
		<thead>
			<tr>
				<th><?= t('title_module', 'Module') ?></th>
				<th><?= t('title_key', 'Key') ?></th>
				<th class="text-end"><?= t('title_value', 'Value') ?></th>
				<th class="text-end"><?= t('title_actions', 'Actions') ?></th>
			</tr>
		</thead>

		<tbody>
			<?php foreach ($module_secrets as $secret) { ?>
			<tr>
				<td><?= f::escape_html($secret['module_id']) ?></td>
				<td>
					<strong><?= $secret['title'] ?></strong><br>
					<?= $secret['description'] ?>
				</td>
				<td class="text-end">
					<?= $secret['stored'] ? '****************' : '-' ?>
				</td>
				<td class="text-end">
					<a class="btn btn-default btn-sm" href="<?= document::href_ilink('modules/'. $secret['edit_doc'], ['module_id' => $secret['module_id']]) ?>" title="<?= t('title_edit', 'Edit') ?>">
						<?= f::draw_fonticon('edit') ?>
					</a>
				</td>
			</tr>
			<?php } ?>

			<?php if (!$module_secrets) { ?>
			<tr>
				<td colspan="99" class="text-center dimmed"><?= t('text_no_module_secrets', 'No module declares a secret') ?></td>
			</tr>
			<?php } ?>
		</tbody>
	</table>

	<?php if ($unmanaged_modules) { ?>
	<div class="card-body">
		<div class="text-muted">
			<?= t('text_unmanaged_secrets', 'These module records hold encrypted values but their module is not installed, so there is nothing to edit them here:').' '. f::escape_html(implode(', ', $unmanaged_modules)) ?>
		</div>
	</div>
	<?php } ?>
</article>

<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= t('title_setting_secrets', 'Settings Secrets') ?>
		</div>
		<div class="card-body">
			<?= t('description_setting_secrets', 'Settings rows declared with a password() form function. Replaced, never revealed, on the settings screen.') ?>
		</div>
	</header>

	<table class="table data-table">
		<thead>
			<tr>
				<th><?= t('title_key', 'Key') ?></th>
				<th class="text-end"><?= t('title_value', 'Value') ?></th>
				<th class="text-end"><?= t('title_actions', 'Actions') ?></th>
			</tr>
		</thead>

		<tbody>
			<?php foreach ($setting_secrets as $secret) { ?>
			<tr>
				<td><?= f::escape_html($secret['key']) ?></td>
				<td class="text-end"><?= $secret['value'] !== '' ? '****************' : '-' ?></td>
				<td class="text-end">
					<a class="btn btn-default btn-sm" href="<?= document::href_ilink('settings/'. $secret['group_key'], ['action' => 'edit', 'key' => $secret['key']]) ?>" title="<?= t('title_edit', 'Edit') ?>">
						<?= f::draw_fonticon('edit') ?>
					</a>
				</td>
			</tr>
			<?php } ?>

			<?php if (!$setting_secrets) { ?>
			<tr>
				<td colspan="99" class="text-center dimmed"><?= t('text_no_setting_secrets', 'No settings row is flagged as a secret') ?></td>
			</tr>
			<?php } ?>
		</tbody>
	</table>
</article>
