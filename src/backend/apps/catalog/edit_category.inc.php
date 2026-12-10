<?php

	administrator::require_login();

	try {

		if (!empty($_GET['category_id'])) {
			$category = new ent_category($_GET['category_id']);
		} else {
			$category = new ent_category();
		}

	} catch (Throwable $e) {
		notices::add('errors', $e->getMessage());
		return;
	}

	document::$title[] = !empty($category->data['id']) ? t('title_edit_category', 'Edit Category') : t('title_create_new_category', 'Create New Category');

	breadcrumbs::add(t('title_catalog', 'Catalog'));
	breadcrumbs::add(t('title_category_tree', 'Category Tree'), document::ilink(__APP__.'/category_tree'));
	breadcrumbs::add(!empty($category->data['id']) ? t('title_edit_category', 'Edit Category') : t('title_create_new_category', 'Create New Category'), document::ilink());

	if (!$_POST) {
		$_POST = $category->data;

		if (empty($category->data['id']) && !empty($_GET['parent_id'])) {
			$_POST['parent_id'] = $_GET['parent_id'];
		}
	}

	if (isset($_POST['save'])) {

		try {

			if (empty($_POST['name'])) {
				throw new Exception(t('error_must_provide_name', 'You must provide a name'));
			}

			if (!empty($_POST['code'])) {
				if (database::query(
					"select id from ". DB_PREFIX ."categories
					where id != '". (isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0) ."'
					and code = '". database::input($_POST['code']) ."'
					limit 1;"
				)->num_rows) {
					throw new Exception(t('error_code_database_conflict', 'Another entry with the given code already exists in the database'));
				}
			}

			if (isset($_FILES['image']['tmp_name']) && is_uploaded_file($_FILES['image']['tmp_name']) && !empty($_FILES['image']['error'])) {
				throw new Exception(t('error_uploaded_image_rejected', 'An uploaded image was rejected for unknown reason'));
			}

			if (empty($_POST['filters'])) {
				$_POST['filters'] = [];
			}

			foreach ([
				'status',
				'parent_id',
				'code',
				'google_taxonomy_id',
				'list_style',
				'image',
				'name',
				'short_description',
				'description',
				'tags',
				'head_title',
				'h1_title',
				'meta_description',
				'synonyms',
				'filters',
				'priority',
			] as $field) {
				if (isset($_POST[$field])) {
					$category->data[$field] = $_POST[$field];
				}
			}

			if (!empty($_POST['delete_image'])) {
				$category->delete_image();
			}

			if (!empty($_FILES['image']['tmp_name'])) {
				$category->save_image($_FILES['image']['tmp_name']);
			}

			$category->save();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::ilink('catalog/category_tree', ['parent_id' => $category->data['id']]), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['delete'])) {

		try {

			if (empty($category->data['id'])) {
				throw new Exception(t('error_must_provide_category', 'You must provide a category'));
			}

			$parent_id = $category->data['parent_id'];
			$category->delete();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::ilink('catalog/category_tree'), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	$language_codes = array_unique(array_merge(
			[language::$selected['code']],
			[settings::get('store_language_code')],
			array_keys(language::$languages),
		));

	$list_style_options = [
		['columns', t('title_columns', 'Columns')],
		['rows', t('title_rows', 'Rows')],
	];

?>
<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= !empty($category->data['id']) ? t('title_edit_category', 'Edit Category') .': '. $category->data['name'][language::$selected['code']] : t('title_create_new_category', 'Create New Category') ?>
		</div>
	</header>

	<nav class="tabs">
		<a class="tab-item active" data-toggle="tab" href="#tab-general"><?= t('title_general', 'General') ?></a>
		<a class="tab-item" data-toggle="tab" href="#tab-information"><?= t('title_information', 'Information') ?></a>
		<a class="tab-item" data-toggle="tab" href="#tab-filters"><?= t('title_filters', 'Filters') ?></a>
	</nav>

	<div class="card-body">
		<?= f::form_begin('category_form', 'post', false, true) ?>

			<div class="tab-contents">
				<div id="tab-general" class="tab active" style="max-width: 1200px;">

					<div class="grid">
						<div class="col-md-4">
							<label class="form-group">
								<div class="form-label"><?= t('title_status', 'Status') ?></div>
								<?= f::form_toggle('status', 'e/d', true) ?>
							</label>

							<label class="form-group">
								<div class="form-label"><?= t('title_parent_category', 'Parent Category') ?></div>
								<?= f::form_select_category('parent_id', true) ?>
							</label>

							<label class="form-group">
								<div class="form-label"><?= t('title_google_taxonomy_id', 'Google Taxonomy ID') ?> <a href="https://www.google.com/basepages/producttype/taxonomy-with-ids.en-US.txt" target="_blank"><?= f::draw_fonticon('icon-square-out') ?></a></div>
								<?= f::form_input_number('google_taxonomy_id', true) ?>
							</label>

							<?php if (!empty($category->data['id'])) { ?>
							<div class="grid">
								<div class="col-md-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_updated_at', 'Updated At') ?></div>
										<div><?= f::datetime_when($category->data['updated_at']) ?></div>
									</label>
								</div>
								<div class="col-md-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_created_at', 'Created At') ?></div>
										<div><?= f::datetime_when($category->data['created_at']) ?></div>
									</label>
								</div>
							</div>
							<?php } ?>

							<label class="form-group">
								<div class="form-label"><?= t('title_priority', 'Priority') ?></div>
								<?= f::form_input_number('priority', true) ?>
							</label>
						</div>

						<div class="col-md-4">
							<label class="form-group">
								<div class="form-label"><?= t('title_name', 'Name') ?></div>
								<?= f::form_regional_text('name['. settings::get('store_language_code') .']', settings::get('store_language_code'), true, '') ?>
							</label>

							<label class="form-group">
								<div class="form-label"><?= t('title_code', 'Code') ?></div>
								<?= f::form_input_text('code', true) ?>
							</label>

							<label class="form-group">
								<div class="form-label"><?= t('title_list_style', 'List Style') ?></div>
								<?= f::form_select('list_style', $list_style_options, true) ?>
							</label>

							<label class="form-group">
								<div class="form-label"><?= t('title_tags', 'Tags') ?></div>
								<?= f::form_input_tags('tags', true) ?>
							</label>
						</div>

						<div class="col-md-4">
							<div id="image">
								<div style="margin-bottom: 15px;">
									<?= f::draw_thumbnail('storage://images/' . $category->data['image'], 480, 0, 'category') ?>
								</div>

								<label class="form-group">
									<div class="form-label"><?= ((isset($category->data['image']) && $category->data['image'] != '') ? t('title_new_image', 'New Image') : t('title_image', 'Image')) ?></div>
									<?= f::form_input_file('image', '') ?>
									<?php if (!empty($category->data['image'])) { ?><br>
									<div><?= $category->data['image'] ?></div>
									<div><?= f::form_checkbox('delete_image', 'true', true) ?> <?= t('title_delete', 'Delete') ?></div>
									<?php } ?>
								</label>
							</div>
						</div>

					</div>
				</div>

				<section id="tab-information" class="tab-content" style="max-width: 720px;">

					<?php if (count($language_codes) > 1) { ?>
					<nav class="tabs">
						<?php foreach ($language_codes as $language_code) { ?>
						<a class="tab-item<?php if ($language_code == language::$selected['code']) echo ' active'; ?>" data-toggle="tab" href="#<?= $language_code ?>">
							<?= language::$languages[$language_code]['name'] ?>
						</a>
						<?php } ?>
					</nav>
					<?php } ?>

					<div class="tab-contents">

						<?php foreach ($language_codes as $language_code) { ?>
						<section id="<?= $language_code ?>" class="tab-content<?php if ($language_code == language::$selected['code']) echo ' active'; ?>">

							<label class="form-group">
								<div class="form-label"><?= t('title_name', 'Name') ?></div>
								<?= f::form_regional_text('name['. $language_code .']', $language_code, true, '') ?>
							</label>

							<label class="form-group">
								<div class="form-label"><?= t('title_h1_title', 'H1 Title') ?></div>
								<?= f::form_regional_text('h1_title['. $language_code .']', $language_code, true, '') ?>
							</label>

							<label class="form-group">
								<div class="form-label"><?= t('title_short_description', 'Short Description') ?></div>
								<?= f::form_regional_text('short_description['. $language_code .']', $language_code, true) ?>
							</label>

							<div class="form-group">
								<div class="form-label"><?= t('title_description', 'Description') ?></div>
								<?= f::form_regional_wysiwyg('description['. $language_code .']', $language_code, true, ['style' => 'height: 240px;']) ?>
							</div>

							<label class="form-group">
								<div class="form-label"><?= t('title_synonyms', 'Synonyms') ?></div>
								<?= f::form_regional_text('synonyms['. $language_code .']', $language_code, true) ?>
							</label>

							<div class="grid">
								<div class="col-md-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_head_title', 'Head Title') ?></div>
										<?= f::form_regional_text('head_title['. $language_code .']', $language_code, true) ?>
									</label>
								</div>
								<div class="col-md-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_meta_description', 'Meta Description') ?></div>
										<?= f::form_regional_text('meta_description['. $language_code .']', $language_code, true) ?>
									</label>
								</div>
							</div>

						</section>
						<?php } ?>

					</div>
				</section>

				<section id="tab-filters" class="tab-content" style="max-width: 720px;">

					<table class="table data-table" style="margin: 0;">
						<thead>
							<tr>
								<th><?= t('title_attribute_group', 'Attribute Group') ?></th>
								<th><?= t('title_select_multiple', 'Select Multiple') ?></th>
								<th></th>
							</tr>
						</thead>

						<tbody>
							<?php if (!empty($_POST['filters'])) foreach (array_keys($_POST['filters']) as $key) { ?>
							<tr draggable="true">
								<td class="grabbable">
									<?= f::form_input_hidden('filters['.$key.'][id]', true) ?>
									<?= f::form_input_hidden('filters['.$key.'][attribute_group_id]', true) ?>
									<?= f::form_input_hidden('filters['.$key.'][attribute_group_name]', true) ?>
									<?= f::escape_html($_POST['filters'][$key]['attribute_group_name']) ?>
								</td>
								<td class="grabbable"><?= f::form_checkbox('filters['.$key.'][select_multiple]', '1', true) ?></td>
								<td>
									<div class="btn-group">
										<a class="btn btn-default btn-sm move-up" href="#" title="<?= f::escape_html(t('title_move_up', 'Move Up')) ?>"><?= f::draw_fonticon('move-up') ?></a>
										<a class="btn btn-default btn-sm move-down" href="#" title="<?= f::escape_html(t('title_move_down', 'Move Down')) ?>"><?= f::draw_fonticon('move-down') ?></a>
									</div>
								</td>
								<td>
									<a class="btn btn-default btn-sm remove" href="#" title="<?= f::escape_html(t('title_remove', 'Remove')) ?>">
										<?= f::draw_fonticon('remove') ?>
									</a>
								</td>
							</tr>
							<?php } ?>
						</tbody>

						<tfoot>
							<tr>
								<td><?= f::form_select_attribute_group('new_attribute_group', true) ?></td>
								<td><?= f::form_button('add', t('title_add', 'Add'), 'button') ?></td>
								<td></td>
								<td></td>
							</tr>
						</tfoot>
					</table>

				</section>
			</div>

			<div class="card-action">
				<?= f::form_button_predefined('save') ?>
				<?php if (!empty($category->data['id'])) echo f::form_button_predefined('delete'); ?>
				<?= f::form_button_predefined('cancel') ?>
			</div>

		<?= f::form_end() ?>
	</div>
</article>

<script>

	// Init

	<?php if (!empty($category->data['id'])) { ?>
	$('select[name="parent_id"] option[value="<?= $category->data['id'] ?>"]').prop('disabled', true);
	<?php } ?>

	// Cross Referencing

	$('input[name="name[<?= settings::get('store_language_code') ?>]"]').on('input change', function() {
		$('input[name="'+ $(this).attr('name') +'"]').not($(this)).val($(this).val());
	});

	// Image

	$('input[name="image"]').on('change', function(e) {
		if ($(this).val() != '') {
			var oFReader = new FileReader();
			oFReader.readAsDataURL(this.files[0]);
			oFReader.onload = function(e){
				$('#image img').attr('src', e.target.result);
			};
		} else {
			$('#image img').attr('src', '<?= document::rlink(f::image_thumbnail(FS_DIR_STORAGE . $category->data['image'], 480, 0)) ?>');
		}
	});

	// Head Title & H1 Title

	$('input[name^="name"]').on('input', function(e) {
		var language_code = $(this).attr('name').match(/\[(.*)\]$/)[1];
		$('.tabs a[href="#'+language_code+'"]').css('opacity', $(this).val() ? 1 : .5);
		$('input[name="name['+language_code+']"]').not($(this)).val($(this).val());
		$('input[name="head_title['+language_code+']"]').attr('placeholder', $(this).val());
		$('input[name="h1_title['+language_code+']"]').attr('placeholder', $(this).val());
	}).trigger('input');

	// Meta Description

	$('input[name^="short_description"]').on('input', function(e) {
		var language_code = $(this).attr('name').match(/\[(.*)\]$/)[1];
		$('input[name="meta_description['+language_code+']"]').attr('placeholder', $(this).val());
	}).trigger('input');

	// Filters

	$('#tab-filters button[name="add"]').on('click', function() {

		if ($('select[name="new_attribute_group"]').val() == '') {
			alert("<?= f::escape_html(t('error_must_select_attribute_group', 'You must select an attribute group')) ?>");
			return;
		}

		var __index__ = 0;
		while ($('input[name="filters[new_new_'+__index__+']"]').length) __index__++;

		let $output = $([
			'<tr class="grabbable">',
			'	<?= f::escape_js(f::form_input_hidden('filters[__index__][id]', '')) ?>',
			'	<?= f::escape_js(f::form_input_hidden('filters[__index__][attribute_group_id]', 'new_attribute_group_id')) ?>',
			'	<?= f::escape_js(f::form_input_hidden('filters[__index__][attribute_group_name]', 'new_attribute_group_name')) ?>',
			'	<td>new_attribute_group_name</td>',
			'	<td><?= f::form_checkbox('filters[__index__][select_multiple]', '1', true) ?></td>',
			'	<td class="text-end">',
			'		<div class="btn-group">',
			'			<a class="btn btn-default btn-sm move-up" href="#" title="<?= f::escape_html(t('title_move_up', 'Move Up')) ?>"><?= f::draw_fonticon('move-up') ?></a>',
			'			<a class="btn btn-default btn-sm move-down" href="#" title="<?= f::escape_html(t('title_move_down', 'Move Down')) ?>"><?= f::draw_fonticon('move-down') ?></a>',
			'		</div>',
			'	</td>',
			'	<td>',
			'		<a class="btn btn-default btn-sm remove" href="#" title="<?= f::escape_html(t('title_remove', 'Remove')) ?>"><?= f::draw_fonticon('remove') ?></a>',
			'	</td>',
			'</tr>',
		].join('\n')
			.replace(/__index__/g, 'new_' + __index__)
			.replace(/new_attribute_group_id/g, $('select[name="new_attribute_group"] option:selected').val())
			.replace(/new_attribute_group_name/g, $('select[name="new_attribute_group"] option:selected').text())
		);

		$('#tab-filters tbody').append($output);
	});

	$('#tab-filters').on('click', '.move-up, .move-down', function(e) {
		e.preventDefault();
		var $row = $(this).closest('tr');

		if ($(this).is('.move-up') && $row.prevAll().length) {
			$row.insertBefore($row.prev());
		} else if ($(this).is('.move-down') && $row.nextAll().length) {
			$row.insertAfter($row.next());
		}
	});

	$('#tab-filters').on('click', '.remove', function(e) {
		e.preventDefault();
		$(this).closest('tr').remove();
	});
</script>