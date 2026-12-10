<?php

	administrator::require_login();

	try {

		if (!empty($_GET['group_id'])) {
			$customer_group = new ent_customer_group($_GET['group_id']);
		} else {
			$customer_group = new ent_customer_group();
		}

	} catch (Throwable $e) {
		notices::add('errors', $e->getMessage());
		return;
	}

	if (!$_POST) {
		$_POST = $customer_group->data;
	}

	document::$title[] = !empty($customer_group->data['id']) ? t('title_edit_customer_group', 'Edit Customer Group') : t('title_add_new_customer_group', 'Add New Customer Group');

	breadcrumbs::add(!empty($customer_group->data['id']) ? t('title_edit_customer_group', 'Edit Customer Group') : t('title_add_new_customer_group', 'Add New Customer Group'));

	if (isset($_POST['save'])) {

		try {

			foreach ([
				'type',
				'name',
				'description',
			] as $field) {
				if (isset($_POST[$field])) {
					$customer_group->data[$field] = $_POST[$field];
				}
			}

			$customer_group->save();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::link(__APP__.'/customer_groups'), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['delete'])) {
		try {

			$customer_group->delete();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::link(__APP__.'/customer_groups'), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	$type_options = [
		['retail', t('title_retail', 'Retail')],
		['wholesale', t('title_wholesale', 'Wholesale')],
	];

?>
<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= !empty($customer_group->data['id']) ? t('title_edit_customer_group', 'Edit Customer Group') : t('title_create_new_customer_group', 'Create New Customer Group') ?>
		</div>
	</header>

	<div class="card-body">

		<?= f::form_begin('customer_group_form', 'post', null, false, ['style' => 'max-width: 720px;']) ?>

			<div class="grid">
				<div class="col-md-4">
					<label class="form-group">
						<div class="form-label"><?= t('title_type', 'Type') ?></div>
						<?= f::form_select('type', $type_options, true) ?>
					</label>
				</div>

				<div class="col-md-8">
					<label class="form-group">
						<div class="form-label"><?= t('title_name', 'Name') ?></div>
						<?= f::form_input_text('name', true) ?>
					</label>
				</div>
			</div>

			<label class="form-group">
				<div class="form-label"><?= t('title_description', 'Description') ?></div>
				<?= f::form_textarea('description', true) ?>
			</label>

			<div class="card-action">
				<?= f::form_button_predefined('save') ?>
				<?= !empty($customer_group->data['id']) ? f::form_button_predefined('delete') : '' ?>
				<?= f::form_button_predefined('cancel') ?>
			</div>

		<?= f::form_end() ?>

	</div>
</article>
