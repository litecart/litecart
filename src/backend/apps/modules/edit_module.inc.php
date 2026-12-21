<?php

	administrator::require_login();

	if (empty($_GET['module_id'])) {
		notices::add('errors', t('error_must_provide_module', 'You must provide a module'));
		redirect(document::ilink(__APP__ . '/modules'), 303);
		exit;
	}

	$module_id = basename($_GET['module_id']);

	list($type, $return_doc) = match(true) {
		str_starts_with($module_id, 'am_') => ['authentication', 'authentication'],
		str_starts_with($module_id, 'chk_') => ['checkout', 'checkout'],
		str_starts_with($module_id, 'cm_') => ['customer', 'customer'],
		str_starts_with($module_id, 'job_') => ['job', 'jobs'],
		str_starts_with($module_id, 'om_') => ['order', 'order'],
		str_starts_with($module_id, 'pm_') => ['payment', 'payment'],
		str_starts_with($module_id, 'sm_') => ['shipping', 'shipping'],
		str_starts_with($module_id, 'tm_') => ['translation', 'translation'],
		default => throw new Error('Unknown module type'),
	};

	$module = new ent_module($module_id);
	$object = new $module_id();

	document::$title[] = !empty($module->data['id']) ? t('title_edit_module', 'Edit Module') : t('title_install_module', 'Install Module');

	breadcrumbs::add(t('title_modules', 'Modules'));
	breadcrumbs::add(!empty($module->data['id']) ? t('title_edit_module', 'Edit Module') : t('title_install_module', 'Install Module'), document::ilink());

	if (!$_POST) {
		$_POST['settings'] = $module->data['settings'];
	}

	// A stored secret is only ever replaced, never rendered back
	$secret_keys = [];

	foreach ($object->settings() as $setting) {

		$key = rtrim($setting['key'], '[]');

		if (empty($setting['function']) || !preg_match('#^password#', $setting['function'])) continue;

		$secret_keys[] = $key;

		// The stored value is blanked, but a value typed in this request is kept
		if (!isset($_POST['save'])) $_POST['settings'][$key] = '';
	}

	if (isset($_POST['save'])) {

		try {

			foreach (array_keys($module->data['settings']) as $key) {
				if (in_array($key, ['id', 'updated_at', 'created_at'])) continue;

				// A secret that is not typed in keeps the stored value
				if (in_array($key, $secret_keys) && ($_POST['settings'][$key] ?? '') === '') continue;

				$module->data['settings'][$key] = $_POST['settings'][$key] ?? '';
			}

			$module->save();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::ilink(__APP__.'/'.$return_doc), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['uninstall'])) {

		try {
			$module->delete();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::ilink(__APP__.'/'.$return_doc), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (!$_POST && !empty($module->data['id'])) {
		notices::add('notices', t('text_make_changes_necessary_to_install', 'Make any changes necessary to continue installation'));
	}

?>
<style>
#box-last-log pre {
	max-height: 800px;
	overflow-y: auto;
}
</style>

<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= !empty($module->data['id']) ? t('title_edit_module', 'Edit Module') : t('title_install_module', 'Install Module') ?>
		</div>
	</header>

	<div class="card-body">
		<h2><?= $object->name ?></h2>

		<?= !empty($object->author) ? '<p><strong>'. t('title_developed_by', 'Developed by') .'</strong> <a href="'. $object->website .'" target="_blank">'. $object->author .'</a></p>' : false ?>

		<?= !empty($object->description) ? '<p style="max-width: 960px;">'. $object->description .'</p>' : '' ?>

		<?= f::form_begin('module_form', 'post', false, false, ['autocomplete' => 'off', 'style' => 'max-width: 960px;']) ?>

			<table class="table">
				<tbody>
					<?php foreach ($object->settings() as $setting) { ?>
					<tr>
						<td style="width: 50%">
							<strong><?= $setting['title'] ?></strong>
							<?= !empty($setting['description']) ? '<div>'. $setting['description'] .'</div>' : '' ?>
						</td>
						<td style="width: 50%">
							<?php
								if (!empty($setting['multiple'])) {
									echo f::form_function('settings['.$setting['key'].'][]', $setting['function'], true, !empty($setting['placeholder']) ? ' placeholder="'. f::escape_attr($setting['placeholder']) .'"' : '');
								} else {
									echo f::form_function('settings['.$setting['key'].']', $setting['function'], true, !empty($setting['placeholder']) ? ' placeholder="'. f::escape_attr($setting['placeholder']) .'"' : '');
								}
							?>
						</td>
					</tr>
					<?php } ?>
					<tr>
						<td>
							<label><?= t('title_translations', 'Translations') ?></label>
						</td>
						<td>
							<a href="<?= document::href_ilink('translations/search', ['query' => $module_id . ':', 'modules' => 'true']) ?>"><?= t('title_edit_translations', 'Edit Translations') ?></a>
						</td>
					</tr>
				</tbody>
			</table>

			<div class="card-action">
				<?= f::form_button_predefined('save') ?>
				<?php if (!empty($module->data['id'])) echo f::form_button('uninstall', t('title_uninstall', 'Uninstall'), 'submit', ['class' => 'btn btn-danger', 'data-toggle' => 'confirm', 'data-confirm' => t('text_are_you_sure', 'Are you sure?')]); ?>
				<?= f::form_button_predefined('cancel') ?>
			</div>

		<?= f::form_end() ?>

		<?php if (!empty($module->data['last_log'])) { ?>
		<div id="box-last-log">
			<h2><?= t('title_last_log', 'Last Log') ?></h2>
			<pre class="form-input"><?= $module->data['last_log'] ?></pre>
		</div>
		<?php } ?>
	</div>
</article>
