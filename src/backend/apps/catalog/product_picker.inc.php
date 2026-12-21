<?php

	administrator::require_login();

	document::$layout = 'ajax';

	// The configuration of the picked product keeps the context of the picker
	$configure_params = [];

	foreach (['language_code', 'currency_code'] as $param) {
		if (!empty($_GET[$param])) {
			$configure_params[$param] = $_GET[$param];
		}
	}

	$product_picker_configure_url = document::ilink(__APP__ . '/product_picker_configure', $configure_params, ['collect', 'customer']);
?>
<style>
#modal-product-picker tbody tr {
	cursor: pointer;
}
</style>

<div id="modal-product-picker" class="modal fade" style="max-width: 980px; display: none;">

	<h2><?= t('title_products', 'Products') ?></h2>

	<div class="modal-body">
		<label class="form-group">
			<div class="form-label"><?= t('title_search', 'Search') ?></div>
			<?= f::form_input_text('query', true, ['placeholder' => f::escape_attr(t('title_search', 'Search')) , 'autocomplete' => 'off']) ?>
		</label>

		<table class="table data-table">
			<thead>
				<tr>
					<th><?= t('title_id', 'ID') ?></th>
					<th class="main"><?= t('title_name', 'Name') ?></th>
					<th><?= t('title_stock_options', 'Stock Options') ?></th>
					<th><?= t('title_price', 'Price') ?></th>
					<th><?= t('title_in_stock', 'In Stock') ?></th>
					<th><?= t('title_reserved', 'Reserved') ?></th>
					<th><?= t('title_created_at', 'Created At') ?></th>
				</tr>
			</thead>
			<tbody></tbody>
		</table>
	</div>

</div>

<script>
	$('#modal-product-picker input[name="query"]').trigger('focus');

	var xhr_product_picker = null;
	$('#modal-product-picker input[name="query"]').on('input', function() {

		let $modal = $('#modal-product-picker');

		if ($(this).val() == '') {
			$('tbody', $modal).html('');
			xhr_product_picker = null;
			return;
		}

		xhr_product_picker = $.ajax({
			type: 'get',
			async: true,
			cache: false,
			url: '<?= document::ilink('catalog/products.json') ?>?query=' + $(this).val(),
			dataType: 'json',
			beforeSend: function(jqXHR) {
				jqXHR.overrideMimeType('text/html;charset=' + $('html meta[charset]').attr('charset'));
			},
			success: function(result) {

				$('tbody', $modal).html('');

				if (!result.length) {

					var $output = $([
						'<tr>',
						'  <td colspan="99">',
						'    <em><?= f::escape_js(t('text_no_results', 'No results')) ?></em>',
						'  </td>',
						'</tr>'
					].join('\n'));

					$('tbody', $modal).html($output);
					return;
				}

				$.each(result, function(i, product) {

					const price = parseFloat(product.final_price) || 0;

					let $row = $([
						'<tr>',
						'  <td>' + product.id + '</td>',
						'  <td>' + product.name + '</td>',
						'  <td class="text-center">' + (product.num_stock_options || '-') + '</td>',
						'  <td class="text-end">' + (typeof price.toMoney === 'function' ? price.toMoney() : price.toFixed(2)) + '</td>',
						'  <td class="text-end">' + product.quantity + '</td>',
						'  <td class="text-end">' + product.reserved + '</td>',
						'  <td>' + product.created_at + '</td>',
						'</tr>'
					].join('\n'));

					$row.data(product);

					$('tbody', $modal).append($row);
				});

			},
		});
	}).trigger('input').trigger('focus');

	$('#modal-product-picker tbody').on('click', 'td', function() {

		let $row = $(this).closest('tr'),
			$target = $.litebox.current().$currentTarget,
			callback_name = $target.data('callback'),
			expand = <?= (isset($_GET['collect']) && array_intersect(['price', 'stock_option'], $_GET['collect'])) ? 'true' : 'false' ?>,
			product = $row.data();

		if (expand || $row.data('stock_option')) {

			// The configuration opens a litebox of its own, so the picker closes first
			let url = '<?= $product_picker_configure_url ?>&callback=' + encodeURIComponent(callback_name || '') + '&product_id=' + product.id;

			$.litebox.close();
			$.litebox(url);
			return;
		}

		if (callback_name) {

			window[callback_name](product);

		} else if ($target.closest('.input-group').length) {
			let $field = $target.closest('.input-group');
			$(':input', $field).val(product.id).trigger('change');
			$('.id', $field).text(product.id);
			$('.name', $field).text(product.name);
		}

		if ($.litebox.opened) {
			$.litebox.close();
		}
	});
</script>