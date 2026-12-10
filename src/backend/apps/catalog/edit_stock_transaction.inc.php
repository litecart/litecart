<?php

	administrator::require_login();

	try {

		if (!empty($_GET['transaction_id'])) {
			$stock_transaction = new ent_stock_transaction($_GET['transaction_id']);
		} else {
			$stock_transaction = new ent_stock_transaction();
		}

	} catch (Throwable $e) {
		notices::add('errors', $e->getMessage());
		return;
	}

	document::$title[] = !empty($stock_transaction->data['id']) ? t('title_edit_stock_transaction', 'Edit Stock Transaction') : t('title_create_new_transaction', 'Create New Transaction');

	breadcrumbs::add(t('title_catalog', 'Catalog'));
	breadcrumbs::add(t('title_stock_transactions', 'Stock Transactions'), document::ilink(__APP__.'/stock_transactions'));
	breadcrumbs::add(!empty($stock_transaction->data['id']) ? t('title_edit_stock_transaction', 'Edit Stock Transaction') : t('title_create_new_transaction', 'Create New Transaction'), document::ilink());

	if (!$_POST) {
		$_POST = $stock_transaction->data;
	}

	if (isset($_POST['save'])) {

		try {

			if (empty($_POST['contents'])) {
				$_POST['contents'] = [];
			}

			foreach (array_keys($_POST['contents']) as $key) {
				if (empty($_POST['contents'][$key]['quantity_adjustment'])) {
					throw new Exception(t('error_quantity_cannot_be_empty', 'Quantity cannot be empty'));
				}
			}

			foreach ([
				'name',
				'description',
				'contents',
			] as $field) {
				if (isset($_POST[$field])) {
					$stock_transaction->data[$field] = $_POST[$field];
				}
			}

			$stock_transaction->save();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::ilink(__APP__.'/stock_transactions'), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['delete']) && !empty($stock_transaction->data['id'])) {

		try {

			$stock_transaction->delete();

			notices::add('success', t('success_post_deleted', 'Post deleted'));
			redirect(document::ilink(__APP__.'/stock_transactions'), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	$available_stock_items = database::query(
		"select si.id, si.sku, si.quantity, si.backordered, json_value(si.name, '$.".database::input(language::$selected['code'])."') as name
		from ". DB_PREFIX ."stock_items si
		order by si.sku, si.name;"
	)->fetch_all();

?>

<article class="card">
	<header class="card-header">
		<div class="card-title">
			<div class="card-title">
				<?= $app_icon ?> <?= !empty($stock_transaction->data['id']) ? t('title_edit_stock_transaction', 'Edit Stock Transaction') : t('title_create_new_stock_transaction', 'Create New Stock Transaction') ?>
			</div>
		</div>
	</header>

	<div class="card-body">
		<?= f::form_begin('form_stock_transaction', 'post') ?>

			<div style="max-width: 800px;">
				<div class="grid">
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
							<?= f::form_textarea('description', true, ['style' => 'height: 60px;']) ?>
						</label>
					</div>
				</div>

				<?php if (!empty($stock_transaction->data['id'])) { ?>
				<div class="grid">
					<div class="col-md-6">
						<label class="form-group">
							<div class="form-label"><?= t('title_updated', 'Updated') ?></div>
							<div class="form-input" readonly><?= date(language::$selected['raw_datetime'], strtotime($stock_transaction->data['updated_at'])) ?></div>
						</label>
					</div>

					<div class="col-md-6">
						<label class="form-group">
							<div class="form-label"><?= t('title_created', 'Created') ?></div>
							<div class="form-input" readonly><?= date(language::$selected['raw_datetime'], strtotime($stock_transaction->data['created_at'])) ?></div>
						</label>
					</div>
				</div>
				<?php } ?>
			</div>

			<h2><?= t('title_contents', 'Contents') ?></h2>
		</div>

		<table id="transaction-contents" class="table data-table">
			<thead>
				<tr>
					<th style="min-width: 225px;"><?= t('title_sku', 'SKU') ?></th>
					<th class="main"><?= t('title_item', 'Item') ?></th>
					<th class="text-end" style="min-width: 150px;"><?= t('title_in_stock', 'In Stock') ?></th>
					<th class="text-end" style="min-width: 150px;"><?= t('title_quantity_adjustment', 'Quantity Adjustment') ?></th>
					<th class="text-end" style="min-width: 175px;"><?= t('title_backordered', 'Backordered') ?></th>
					<th></th>
				</tr>
			</thead>

			<tbody>
				<?php if (!empty($_POST['contents'])) foreach (array_keys($_POST['contents']) as $key) { ?>
				<tr class="item">
					<td>
						<?= f::form_input_hidden('contents['.$key.'][id]', true) ?>
						<?= f::form_input_hidden('contents['.$key.'][stock_item_id]', true) ?>
						<?= f::form_input_hidden('contents['. $key .'][sku]', true) ?>
						<?= f::form_input_hidden('contents['. $key .'][name]', true) ?>
						<?= f::escape_html($_POST['contents'][$key]['sku']) ?>
					</td>
					<td><?= f::escape_html($_POST['contents'][$key]['name']) ?></td>
					<td><?= f::form_input_decimal('contents['. $key .'][quantity]', true, 2, ['readonly' => true]) ?></td>
					<td class="text-center">
						<div class="input-group">
							<span class="input-group-text">&plusmn;</span>
							<?= f::form_input_decimal('contents['. $key .'][quantity_adjustment]', true, 2) ?>
						</div>
					</td>
					<td class="text-center">
						<div class="input-group">
							<?= f::form_button('transfer', f::draw_fonticon('icon-arrow-left'), 'button') ?>
							<?= f::form_input_decimal('contents['. $key .'][backordered]', true, 2) ?>
						</div>
					</td>
					<td class="text-center"><?= f::form_button_predefined('remove-sm') ?></td>
				</tr>
				<?php } ?>
			</tbody>

			<tfoot>
				<tr>
					<td><?= f::form_input_text('new[sku]', true, ['list' => 'available-stock-items']) ?></td>
					<td><?= f::form_input_text('new[name]', true, ['tabindex' => '-1']) ?></td>
					<td><?= f::form_input_decimal('new[quantity]', true, 2, ['tabindex' => '-1', 'readonly' => true]) ?></td>
					<td>
						<div class="input-group">
							<span class="input-group-text">&plusmn;</span>
							<?= f::form_input_decimal('new[quantity_adjustment]', true, 2) ?>
						</div>
					</td>
					<td class="text-center">
						<div class="input-group">
							<?= f::form_button('transfer', f::draw_fonticon('icon-arrow-left'), 'button', ['tabindex' => '-1']) ?>
							<?= f::form_input_decimal('new[backordered]', true, 2) ?>
						</div>
					</td>
					<td><?= f::form_button('add', t('title_add', 'Add'), 'button') ?></td>
				</tr>
			</tfoot>
		</table>

		<div class="card-action">
			<?= f::form_button_predefined('save') ?>
			<?php if (!empty($stock_transaction->data['id'])) echo f::form_button_predefined('delete'); ?>
			<?= f::form_button_predefined('cancel') ?>
		</div>

	</article>
	<?= f::form_end() ?>

<datalist id="available-stock-items">
	<?php foreach ($available_stock_items as $stock_item) { ?>
	<option value="<?= f::escape_html($stock_item['sku']) ?>" data-sku="<?= f::escape_html($stock_item['sku']) ?>" data-name="<?= f::escape_html($stock_item['name']) ?>" data-quantity="<?= (float)$stock_item['quantity'] ?>" data-backordered="<?= (float)$stock_item['backordered'] ?>">
		<?= f::escape_html($stock_item['name']) ?> &ndash; (<?= t('title_in_stock', 'In Stock') ?>: <?= (float)$stock_item['quantity'] ?>)
	</option>
	<?php } ?>
</datalist>

<script>
	$('input[name="new[sku]"]').on('input', function(e) {
		let $row = $(this).closest('tr');

		if ($('datalist#available-stock-items option[value="'+ $(this).val() +'"]').length) {
			$('input[name="new[name]"]', $row).val($('datalist#available-stock-items option[value="'+ $(this).val() +'"]:first').data('name')).prop('readonly', true);
			$('input[name="new[quantity]"]', $row).val($('datalist#available-stock-items option[value="'+ $(this).val() +'"]:first').data('quantity') || 0);
			$('input[name="new[backordered]"]', $row).val($('datalist#available-stock-items option[value="'+ $(this).val() +'"]:first').data('backordered') || '');
		} else {
			$('input[name="new[name]"]', $row).prop('readonly', false);
		}
	});

	$('body').on('click', 'button[name="transfer"]', function() {
		let $quantity_field = $(this).closest('tr').find('input[name$="[quantity_adjustment]"]'),
			$backordered_field = $(this).closest('tr').find('input[name$="[backordered]"]');

		$quantity_field.val(Number($quantity_field.val()) + Number($backordered_field.val()));
		$backordered_field.val(0);
	});

	$('table tfoot').keypress(function(e) {
		if (e.which == 13) {
			e.preventDefault();
			$('table tfoot button[name="add"]').trigger('click');
		}
	});

	$('body').on('click', '#transaction-contents button[name="remove"]', function(e) {
		e.preventDefault();
		$(this).closest('tr').remove();
	});

	$('table tfoot button[name="add"]').on('click', function(e) {
		e.preventDefault();

		let __index__ = 0;
		while ($(':input[name^="contents[new_'+__index__+']"]').length) __index__++;

		let $row = $(this).closest('tr');

		if (!$('datalist#available-stock-items option[value="'+ $('input[name="new[sku]"]').val() +'"]').length) {
			alert('Unknown stock item');
			return;
		}

		let $option = $('datalist#available-stock-items option[value="'+ $('input[name="new[sku]"]').val() +'"]:first');

		let $output = $([
			'  <tr class="item">',
			'    <td>',
			'       <?= f::escape_js(f::form_input_hidden('contents[__index__][id]', '')) ?>',
			'       <?= f::escape_js(f::form_input_hidden('contents[__index__][stock_item_id]', '')) ?>',
			'       <?= f::escape_js(f::form_input_hidden('contents[__index__][sku]', '')) ?>',
			'       ' + $option.attr('value'),
			'    </td>',
			'    <td><?= f::escape_js(f::form_input_hidden('contents[__index__][name]', '')) ?>'+ $option.data('name') +'</td>',
			'    <td><?= f::escape_js(f::form_input_decimal('contents[__index__][quantity]', '', 2, ['readonly' => true])) ?></td>',
			'    <td>',
			'      <div class="input-group">',
			'        <span class="input-group-text">&plusmn;</span>',
			'        <?= f::form_input_decimal('contents[__index__][quantity_adjustment]', true, 2, !empty($_POST['options_stock']) ? 'readonly' : '') ?>',
			'      </div>',
			'    </td>',
			'    <td class="text-center">',
			'      <div class="input-group">',
			'        <?= f::escape_js(f::form_button('transfer', f::draw_fonticon('icon-arrow-left'), 'button')) ?>',
			'        <?= f::escape_js(f::form_input_decimal('contents[new_item_index][backordered]', true, 2)) ?>',
			'      </div>',
			'    </td>',
			'    <td class="text-center"><a class="btn btn-default btn-sm remove" href="#" title="<?= f::escape_html(t('title_remove', 'Remove')) ?>"><?= f::escape_js(f::draw_fonticon('remove')) ?></a></td>',
			'  </tr>'
		].join('\n')
			.replace(/__index__/g, 'new_' + __index__)
		);

		// Insert values
		$('[name$="[item_id]"]', $output).val($('input[name="new[id]"]').data('id') || '');
		$('[name$="[sku]"]', $output).val($('input[name="new[sku]"]').data('sku') || '');
		$('[name$="[name]"]', $output).val($('input[name="new[name]"]').val() || '');
		$('[name$="[quantity]"]', $output).val($('input[name="new[quantity]"]').val() || 0);
		$('[name$="[quantity_adjustment]"]', $output).val($('input[name="new[quantity_adjustment]"]').val() || '');
		$('[name$="[backordered]"]', $output).val($('input[name="new[backordered]"]').val() || '');

		$('#transaction-contents tbody').append($output);

		$('input[name="new[sku]"]').val('');
		$('input[name="new[name]"]').val('');
		$('input[name="new[quantity]"]').val('');
		$('input[name="new[quantity_adjustment]"]').val('');
		$('input[name="new[sku]"]').trigger('focus');
	});

	$('button[name="save"]').on('click', function() {
		if ($('input[name="new[sku]"]').val() != '' && $('input[name="new[quantity_adjustment]"]').val() != '') {
			$('button[name="add"]').trigger('click');
		}
	});
</script>