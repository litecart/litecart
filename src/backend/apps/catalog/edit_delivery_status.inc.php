<?php

	administrator::require_login();

	try {

		if (!empty($_GET['delivery_status_id'])) {
			$delivery_status = new ent_delivery_status($_GET['delivery_status_id']);
		} else {
			$delivery_status = new ent_delivery_status();
		}

	} catch (Throwable $e) {
		notices::add('errors', $e->getMessage());
		return;
	}

	document::$title[] = !empty($delivery_status->data['id']) ? t('title_edit_delivery_status', 'Edit Delivery Status') : t('title_create_new_delivery_status', 'Create New Delivery Status');

	breadcrumbs::add(t('title_catalog', 'Catalog'));
	breadcrumbs::add(t('title_delivery_statuses', 'Delivery Statuses'), document::ilink(__APP__.'/delivery_statuses'));
	breadcrumbs::add(!empty($delivery_status->data['id']) ? t('title_edit_delivery_status', 'Edit Delivery Status') : t('title_create_new_delivery_status', 'Create New Delivery Status'), document::ilink());

	if (!$_POST) {
		$_POST = $delivery_status->data;
	}

	if (isset($_POST['save'])) {

		try {

			if (empty($_POST['name'])) {
				throw new Exception(t('error_must_provide_name', 'You must provide a name'));
			}

			foreach ([
				'name',
				'description',
			] as $field) {
				if (isset($_POST[$field])) {
					$delivery_status->data[$field] = $_POST[$field];
				}
			}

			$delivery_status->save();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::ilink(__APP__.'/delivery_statuses'), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['delete'])) {

		try {

			if (empty($delivery_status->data['id'])) {
				throw new Exception(t('error_must_provide_delivery_status', 'You must provide a delivery status'));
			}

			$delivery_status->delete();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::ilink(__APP__.'/delivery_statuses'), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}
?>

<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= !empty($delivery_status->data['id']) ? t('title_edit_delivery_status', 'Edit Delivery Status') : t('title_create_new_delivery_status', 'Create New Delivery Status') ?>
		</div>
	</header>

	<div class="card-body">
		<?= f::form_begin('delivery_status_form', 'post', false, false, ['style' => 'max-width: 720px;']) ?>

			<div class="grid">
				<div class="col-md-8">
					<label class="form-group">
						<div class="form-label"><?= t('title_name', 'Name') ?></div>
						<?php foreach (array_keys(language::$languages) as $language_code)  echo f::form_regional_text('name['. $language_code .']', $language_code, true, ''); ?>
					</label>
				</div>
			</div>

			<div class="grid">
				<div class="col-md-8">
					<label class="form-group">
						<div class="form-label"><?= t('title_description', 'Description') ?></div>
						<?php foreach (array_keys(language::$languages) as $language_code) echo f::form_regional_textarea('description['. $language_code .']', $language_code, true, ['style' => 'height: 50px;']); ?>
					</label>
				</div>
			</div>

			<div class="card-action">
				<?= f::form_button_predefined('save') ?>
				<?php if (!empty($delivery_status->data['id'])) echo f::form_button_predefined('delete'); ?>
				<?= f::form_button_predefined('cancel') ?>
			</div>

		<?= f::form_end() ?>
	</div>
</article>
