<?php

	administrator::require_login();

	document::$title[] = t('title_template', 'Template');

	breadcrumbs::add(t('title_template', 'Template'), document::ilink());

	if (isset($_POST['save'])) {

		try {

			if (!is_dir('app://frontend/templates/' . basename($_POST['template']))) {
				throw new Exception(t('error_invalid_template', 'Not a valid template'));
			}

			if ($_POST['template'] != settings::get('template')) {

				database::query(
					"update ". DB_PREFIX ."settings
					set `value` = '". database::input($_POST['template']) ."',
						updated_at = '". date('Y-m-d H:i:s') ."'
					where `key` = '". database::input('template') ."'
					limit 1;"
				);

				// Load template settings structure
				$template_config = include stream_app::resolve('app://frontend/templates/' . basename($_POST['template']) .'/config.inc.php');

				// Set template default settings
				$settings = [];
				foreach (array_keys($template_config) as $i) {
					$settings[$template_config[$i]['key']] = $template_config[$i]['default_value'];
				}

				database::query(
					"update ". DB_PREFIX ."settings
					set `value` = '". database::input(f::format_json($settings)) ."',
						updated_at = '". date('Y-m-d H:i:s') ."'
					where `key` = '". database::input('template_settings') ."'
					limit 1;"
				);

				if (!empty($settings)) {
					$redirect_to_settings = true;
				}
			}

			cache::clear_cache();

			notices::add('success', t('success_changes_saved', 'Changes saved'));

			if (!empty($redirect_to_settings)) {
				$redirect_url = document::ilink('appearance/template_settings');
			} else {
				$redirect_url = document::link();
			}

			redirect($redirect_url, 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

?>
<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= t('title_template', 'Template') ?>
		</div>
	</header>

	<div class="card-body">
		<?= f::form_begin('template_form', 'post', null, false, ['style' => 'max-width: 320px;']) ?>

			<label class="form-group">
				<div class="form-label"><?= t('title_frontend_template', 'Frontend Template') ?></div>
				<div class="input-group">
					<?= f::form_select_template('template', empty($_POST['template']) ? settings::get('template') : true) ?>
					<a class="btn btn-default" href="<?= document::href_ilink('appearance/template_settings') ?>" title="<?= t('title_settings', 'Settings') ?>"><?= f::draw_fonticon('icon-wrench') ?></a>
				</div>
			</label>

			<div class="card-action">
				<?= f::form_button_predefined('save') ?>
				<?= f::form_button_predefined('cancel') ?>
			</div>

		<?= f::form_end() ?>
	</div>
</article>