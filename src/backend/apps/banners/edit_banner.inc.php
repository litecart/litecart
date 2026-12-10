<?php

	administrator::require_login();

	try {

		if (!empty($_GET['banner_id'])) {
			$banner = new ent_banner($_GET['banner_id']);
		} else {
			$banner = new ent_banner();
		}

	} catch (Throwable $e) {
		notices::add('errors', $e->getMessage());
		return;
	}

	if (!$_POST) {
		$_POST = $banner->data;
	}

	document::$title[] = !empty($banner->data['id']) ? t('title_edit_banner', 'Edit Banner') : t('title_create_new_banner', 'Create New Banner');

	breadcrumbs::add(t('title_banners', 'Banners'), document::ilink(__APP__.'/banners'));
	breadcrumbs::add(!empty($banner->data['id']) ? t('title_edit_banner', 'Edit Banner') : t('title_create_new_banner', 'Create New Banner'), document::ilink());

	if (isset($_POST['save'])) {

		try {

			if (empty($_POST['name'])) {
				throw new Exception(t('error_must_provide_name', 'You must provide a name'));
			}

			if (empty($banner->data['id'])) {

				if (empty($_POST['html']) && empty($_FILES['image'])) {
					throw new Exception(t('error_must_upload_image_or_html', 'You must upload an image or provide HTML'));
				}

				if (!empty($_POST['image']) && empty($_POST['link'])) {
					throw new Exception(t('error_must_provide_link', 'You must provide a target link'));
				}
			}

			if (empty($_POST['languages'])) {
				$_POST['languages'] = [];
			}

			foreach ([
				'status',
				'name',
				'languages',
				'link',
				'html',
				'tags',
				'valid_from',
				'valid_to',
			] as $field) {
				if (isset($_POST[$field])) {
					$banner->data[$field] = $_POST[$field];
				}
			}

			if (is_uploaded_file($_FILES['image']['tmp_name'])) {
				$banner->save_image($_FILES['image']['tmp_name']);
			}

			$banner->save();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::ilink(__APP__.'/banners'), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['delete'])) {

		try {

			$banner->delete();

			notices::add('success', t('success_changes_saved', 'Changes were successfully saved.'));
			redirect(document::ilink(__APP__.'/banners'), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

?>
<style>
table th {
	min-width: 250px;
}

table th:last-child {
	min-width: auto;
}
</style>

<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= !empty($banner->data['id']) ? t('title_edit_banner', 'Edit Banner') : t('title_create_new_banner', 'Create New Banner') ?>
		</div>
	</header>

	<div class="card-body">
		<?= f::form_begin('banner_form', 'post', '', true, ['style' => 'max-width: 640px;']) ?>

			<div class="grid">
				<div class="col-md-6">
					<label class="form-group">
						<div class="form-label"><?= t('title_status', 'Status') ?></div>
						<?= f::form_toggle('status', 'e/d', true) ?>
					</label>
				</div>

				<div class="col-md-6">
					<label class="form-group">
						<div class="form-label"><?= t('title_name', 'Name') ?></div>
						<?= f::form_input_text('name', true) ?>
					</label>
				</div>
			</div>

			<label class="form-group">
				<div class="form-label"><?= t('title_languages', 'Languages') ?> <em>(<?= t('text_leave_blank_for_all', 'Leave blank for all') ?>)</em></div>
				<div><?= f::form_select_language('languages[]', true) ?></div>
			</label>

			<label class="form-group">
				<div class="form-label"><?= t('title_image', 'Image') ?></div>
				<?= f::form_input_file('image', ['accept' => 'image/*']) ?>
				<?php if (!empty($banner->data['image'])) echo '<div>' . $banner->data['image'] .'</div>'; ?>
			</label>

			<label class="form-group">
				<div class="form-label"><?= t('title_link', 'Link') ?></div>
				<?= f::form_input_url('link', true) ?>
			</label>

			<label class="form-group">
				<div class="form-label"><?= t('title_html', 'HTML') ?></div>
				<div class="form-input" style="padding: 0;">
					<?= f::form_input_code('html', true, ['placeholder' => f::escape_attr('<a href="$target_url"><img class="responsive" src="$image_url"></a>') , 'style' => 'height: 150px;']) ?>
					<div style="padding: 0.5em; background: var(--input-addon-background);">
						<?= t('title_aliases', 'Aliases') ?>: <em>$uid, $key, $language_code, $image_url, $target_url</em>
					</div>
				</div>
			</label>

			<label class="form-group">
				<div class="form-label"><?= t('title_tags', 'Tags') ?></div>
				<?= f::form_input_tags('tags', true) ?>
			</label>

			<div class="grid">
				<div class="col-md-6">
					<label class="form-group">
						<div class="form-label"><?= t('title_valid_from', 'Date Valid From') ?></div>
						<?= f::form_input_datetime('valid_from', true) ?>
					</label>
				</div>

				<div class="col-md-6">
					<label class="form-group">
						<div class="form-label"><?= t('title_valid_to', 'Date Valid To') ?></div>
						<?= f::form_input_datetime('valid_to', true) ?>
					</label>
				</div>
			</div>

			<div class="card-action">
				<?= f::form_button_predefined('save') ?>
				<?php if (!empty($banner->data['id'])) echo f::form_button_predefined('delete'); ?>
				<?= f::form_button_predefined('cancel') ?>
			</div>

		<?= f::form_end() ?>
	</div>
</article>

<script>
	$('.data-table').on('input', ':input[name^="keys"]', function() {

		let key = $(this).val();
		let $row = $(this).closest('tr');

		$(this).attr('name', $(this).attr('name').replace(/^keys\[([^\]]+)?\]/, 'keys['+ key +']'));

		$.each($row.find(':input[name^="values["]'), function(i, $field) {
			let matches = $field.attr('name').match(/^values\[(.*?)\]\[(.*?)\]$/);
			$field.attr('name', 'values['+ matches[1] +']['+ key +']');
		});
	});

	$('.data-table .add').on('click', function(e) {
		e.preventDefault();

		let __index__ = 0;
		while ($(':input[name^="keys[new_'+__index__+']"]').length) __index__++;

		let $output = $([
			'<tr>',
			'  <td><?= f::form_input_text('keys[__index__]', '__index__', ['required' => true, 'pattern' => '[0-9A-Za-z_-]+', 'placeholder' => 'keyname']) ?></td>',
			<?php foreach (language::$languages as $language) { ?>
			'  <td><?= f::form_input_text('values['. $language['code'] .'][__index__]', true) ?></td>',
			<?php } ?>
			'  <td><a class="btn btn-default btn-sm remove" href="#" title="<?= f::escape_html(t('title_remove', 'Remove')) ?>"><?= f::draw_fonticon('remove') ?></a></td>',
			'</tr>'
		].join('\n')
			.replace(/__index__/g, 'new_' + __index__)
		);

		$('.data-table tbody').append($output);
	});

	$('.data-table').on('click', '.remove', function(e) {
		e.preventDefault();
		$(this).closest('tr').remove();
	});

	$('a.tracker-wrapper-help').on('click', function(e) {
		e.preventDefault();
		alert([
			"Encapsulates the code with a div wrapper and makes it trackable.",
			"",
			"When disabled use the following parameters on an element for tracking:",
			"id=\"banner-$uid\" class=\"banner ...\""
		].join('\n'));
	});
</script>