<?php

	administrator::require_login();

	try {

		if (!empty($_GET['quantity_unit_id'])) {
			$quantity_unit = new ent_quantity_unit($_GET['quantity_unit_id']);
		} else {
			$quantity_unit = new ent_quantity_unit();
		}

	} catch (Throwable $e) {
		notices::add('errors', $e->getMessage());
		return;
	}

	document::$title[] = !empty($quantity_unit->data['id']) ? t('title_edit_quantity_unit', 'Edit Quantity Unit') : t('title_create_new_quantity_unit', 'Create New Quantity Unit');

	breadcrumbs::add(t('title_catalog', 'Catalog'));
	breadcrumbs::add(t('title_quantity_units', 'Quantity Units'), document::ilink(__APP__.'/quantity_units'));
	breadcrumbs::add(!empty($quantity_unit->data['id']) ? t('title_edit_quantity_unit', 'Edit Quantity Unit') : t('title_create_new_quantity_unit', 'Create New Quantity Unit'), document::ilink());

	if (!$_POST) {
		$_POST = $quantity_unit->data;
	}

	if (isset($_POST['save'])) {

		try {

			if (empty($_POST['name'])) {
				throw new Exception(t('error_must_provide_name', 'You must provide a name'));
			}

			if (empty($_POST['separate'])) $_POST['separate'] = 0;

			foreach ([
				'decimals',
				'separate',
				'priority',
				'name',
				'description',
			] as $field) {
				if (isset($_POST[$field])) {
					$quantity_unit->data[$field] = $_POST[$field];
				}
			}

			$quantity_unit->save();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::ilink(__APP__.'/quantity_units'), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['delete'])) {

		try {

			if (empty($quantity_unit->data['id'])) {
				throw new Exception(t('error_must_provide_quantity_unit', 'You must provide a quantity unit'));
			}

			$quantity_unit->delete();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::ilink(__APP__.'/quantity_units'), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}
?>

<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= !empty($quantity_unit->data['id']) ? t('title_edit_quantity_unit', 'Edit Quantity Unit') : t('title_create_new_quantity_unit', 'Create New Quantity Unit') ?>
		</div>
	</header>

	<div class="card-body">
		<?= f::form_begin('quantity_unit_form', 'post', false, false, ['style' => 'max-width: 720px;']) ?>

			<div class="grid">
				<div class="col-md-8">
					<label class="form-group">
						<div class="form-label"><?= t('title_name', 'Name') ?></div>
						<?php foreach (array_keys(language::$languages) as $language_code) echo f::form_regional_text('name['. $language_code .']', $language_code, true); ?>
					</label>
				</div>

				<div class="col-md-4">
					<label class="form-group">
						<div class="form-label"><?= t('title_priority', 'Priority') ?></div>
						<?= f::form_input_number('priority', true) ?>
					</label>
				</div>
			</div>

			<label class="form-group">
				<div class="form-label"><?= t('title_description', 'Description') ?></div>
				<?php foreach (array_keys(language::$languages) as $language_code) echo f::form_regional_text('description['. $language_code .']', $language_code, true); ?>
			</label>

			<div class="grid">
				<div class="col-md-4">
					<label class="form-group">
						<div class="form-label"><?= t('title_decimals', 'Decimals') ?></div>
						<?= f::form_input_number('decimals', true) ?>
					</label>
				</div>

				<div class="col-md-8">
					<div class="form-group">
						<div class="form-label">&nbsp;</div>
						<?= f::form_checkbox('separate', ['1', t('text_separate_added_cart_items', 'Separate added cart items')], true) ?>
					</div>
				</div>
			</div>

			<div class="card-action">
				<?= f::form_button_predefined('save') ?>
				<?php if (!empty($quantity_unit->data['id'])) echo f::form_button_predefined('delete'); ?>
				<?= f::form_button_predefined('cancel') ?>
			</div>

		<?= f::form_end() ?>
	</div>
</article>
