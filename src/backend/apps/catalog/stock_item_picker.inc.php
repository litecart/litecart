<?php

	administrator::require_login();

	document::$layout = 'ajax';

?>
<style>
#stock-item-picker tbody tr {
	cursor: pointer;
}
</style>

<article id="stock-item-picker" class="card">

	<header class="card-header">
		<h2 class="card-title">
			<?= t('title_stock_items', 'Stock Items') ?>
		</h2>
	</header>

	<div class="card-action">
		<?= f::form_button_link(document::ilink(__APP__.'/edit_stock_item', [], ['js_callback']), t('title_create_new_stock_item', 'Create New Stock Item'), ['class' => 'btn btn-default', 'data-toggle' => 'lightbox', 'data-seamless' => 'true', 'data-width' => '980px'], 'add') ?>
	</div>

	<div class="card-body">
		<label class="form-group">
			<div class="form-label"><?= t('title_search', 'Search') ?></div>
			<?= f::form_input_text('query', true, ['placeholder' => f::escape_attr(t('title_search', 'Search')) , 'autocomplete' => 'off']) ?>
		</label>
	</div>

	<div class="results">
		<table class="table data-table">
			<thead>
				<tr>
					<th><?= t('title_id', 'ID') ?></th>
					<th class="main"><?= t('title_name', 'Name') ?></th>
					<th><?= t('title_sku', 'SKU') ?></th>
					<th><?= t('title_gtin', 'GTIN') ?></th>
					<th><?= t('title_mpn', 'MPN') ?></th>
					<th><?= t('title_quantity', 'Quantity') ?></th>
					<th><?= t('title_created_at', 'Created At') ?></th>
				</tr>
			</thead>
			<tbody>
			</tbody>
		</table>
	</div>

	<div class="card-body">
	</div>

</article>

<script>
	var xhr_stock_item_picker = null;
	$('#stock-item-picker input[name="query"]').on('input', function() {

		/*
		if ($(this).val() == '') {
			$('#stock-item-picker tbody').html('');
			xhr_stock_item_picker = null;
			return;
		}
		*/

		xhr_stock_item_picker = $.ajax({
			type: 'get',
			async: true,
			cache: false,
			url: '<?= document::ilink(__APP__.'/stock_items.json') ?>?query=' + $(this).val(),
			dataType: 'json',
			beforeSend: function(jqXHR) {
				jqXHR.overrideMimeType('text/html;charset=' + $('html meta[charset]').attr('charset'));
			},
			success: function(result) {
				$('#stock-item-picker tbody').html('');
				$.each(result, function(i, item) {

					$row = $([
						'<tr>',
						'  <td class="id">' + item.id + '</td>',
						'  <td class="name">' + item.name + '</td>',
						'  <td class="sku">' + item.sku + '</td>',
						'  <td class="gtin">' + item.gtin + '</td>',
						'  <td class="mpn">' + item.mpn + '</td>',
						'  <td class="quantity text-end">' + item.quantity + '</td>',
						'  <td class="date-created">' + item.created_at + '</td>',
						'</tr>',
					].join('\n'));

					$.each(Object.keys(item), function(j, key) {  // Iterate Object.keys() because jQuery.each() doesn't support a property named length
						$row.data(key, item[key]);
					});

					$row.appendTo('#stock-item-picker tbody');
				});

				if ($('#stock-item-picker tbody').html() == '') {
					$('#stock-item-picker tbody').html([
						'<tr>',
						'  <td colspan="99">',
						'    <em><?= f::escape_js(t('text_no_results', 'No results')) ?></em>',
						'</td>',
						'</tr>',
					].join('\n'));
				}
			}
		});
	}).trigger('input').trigger('focus');

	$('#stock-item-picker tbody').on('click', 'td', function() {

		let $row = $(this).closest('tr'),
			callback = '<?= !empty($_GET['js_callback']) ? f::escape_js($_GET['js_callback']) : '' ?>',
			stock_item = $row.data();

		if (callback) {

			window[callback](stock_item);

		} else if ($.litebox.current().$currentTarget.data('callback')) {

			if (typeof callback == 'function') {
				callback(stock_item);
			} else {
				window[callback](stock_item);
			}

		} else if ($.litebox.current().$currentTarget.closest('.input-group').length) {
			let $field = $.litebox.current().$currentTarget.closest('.input-group');
			$(':input', $field).val(stock_item.id).trigger('change');
			$('.id', $field).text(stock_item.id);
			$('.name', $field).text(stock_item.name);
		}

		if ($.litebox.opened) {
			$.litebox.close();
		}
	});
</script>