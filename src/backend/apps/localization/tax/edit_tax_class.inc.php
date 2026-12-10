<?php

	administrator::require_login();

	try {

		if (!empty($_GET['tax_class_id'])) {
			$tax_class = new ent_tax_class($_GET['tax_class_id']);
		} else {
			$tax_class = new ent_tax_class();
		}

	} catch (Throwable $e) {
		notices::add('errors', $e->getMessage());
		return;
	}

	document::$title[] = !empty($tax_class->data['id']) ? t('title_edit_tax_class', 'Edit Tax Class') : t('title_create_new_tax_class', 'Create New Tax Class');

	breadcrumbs::add(t('title_localization', 'Localization'));
	breadcrumbs::add(t('title_tax_classes', 'Tax Classes'), document::ilink(__APP__.'/tax_classes'));
	breadcrumbs::add(!empty($tax_class->data['id']) ? t('title_edit_tax_class', 'Edit Tax Class') : t('title_create_new_tax_class', 'Create New Tax Class'), document::ilink());

	if (!$_POST) {
		$_POST = $tax_class->data;
	}

	if (isset($_POST['save'])) {

		try {

			if (empty($_POST['name'])) {
				throw new Exception(t('error_must_provide_name', 'You must provide a name'));
			}

			foreach ([
				'code',
				'name',
				'description',
			] as $field) {
				if (isset($_POST[$field])) {
					$tax_class->data[$field] = $_POST[$field];
				}
			}

			$tax_class->save();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::ilink(__APP__.'/tax_classes/tax_classes'), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['delete'])) {

		try {

			if (empty($tax_class->data['id'])) {
				throw new Exception(t('error_must_provide_tax_class', 'You must provide a tax class'));
			}

			$tax_class->delete();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::ilink(__APP__.'/tax_classes/tax_classes'), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}
?>
<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= !empty($tax_class->data['id']) ? t('title_edit_tax_class', 'Edit Tax Class') : t('title_create_new_tax_class', 'Create New Tax Class') ?>
		</div>
	</header>

	<div class="card-body">
		<?= f::form_begin('tax_class_form', 'post', false, false, ['style' => 'max-width: 720px;']) ?>

			<div class="grid">
				<div class="col-md-6">
					<label class="form-group">
						<div class="form-label"><?= t('title_code', 'Code') ?></div>
						<?= f::form_input_text('code', true) ?>
					</label>
				</div>

				<div class="col-md-6">
					<label class="form-group">
						<div class="form-label"><?= t('title_name', 'Name') ?></div>
						<?= f::form_input_text('name', true) ?>
					</label>
				</div>
			</div>

			<div class="grid">
				<div class="col-md-12">
					<label class="form-group">
						<div class="form-label"><?= t('title_description', 'Description') ?></div>
						<?= f::form_input_text('description', true) ?>
					</label>
				</div>
			</div>

			<div class="card-action">
				<?= f::form_button_predefined('save') ?>
				<?php if ($tax_class->data['id']) echo f::form_button_predefined('delete'); ?>
				<?= f::form_button_predefined('cancel') ?>
			</div>

		<?= f::form_end() ?>

	</div>
</article>
