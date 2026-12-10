<?php

	administrator::require_login();

	document::$title[] = t('title_most_sold_products', 'Most Sold Products');

	breadcrumbs::add(t('title_reports', 'Reports'));
	breadcrumbs::add(t('title_most_sold_products', 'Most Sold Products'), document::ilink());

	if (empty($_GET['page']) || !is_numeric($_GET['page']) || $_GET['page'] < 1) {
		$_GET['page'] = 1;
	}

	$_GET['date_from'] = !empty($_GET['date_from']) ? date('Y-m-d', strtotime($_GET['date_from'])) : date('Y-01-01 00:00:00');
	$_GET['date_to'] = !empty($_GET['date_to']) ? date('Y-m-d', strtotime($_GET['date_to'])) : date('Y-m-d');

	if ($_GET['date_from'] > $_GET['date_to']) {
		list($_GET['date_from'], $_GET['date_to']) = [$_GET['date_to'], $_GET['date_from']];
	}

	if ($_GET['date_from'] > date('Y-m-d')) {
		$_GET['date_from'] = date('Y-m-d');
	}

	if ($_GET['date_to'] > date('Y-m-d')) {
		$_GET['date_to'] = date('Y-m-d');
	}

	$order_items_query = database::query(
		"select
			oi.product_id,
			oi.code,
			if(JSON_VALUE(p.name, '$.". database::input(language::$selected['code']) ."'), JSON_VALUE(p.name, '$.". database::input(language::$selected['code']) ."'), oi.name) as name,
			sum(oi.quantity) as total_quantity,
			sum(oi.final_price * oi.quantity * o.currency_value) as total_sales,
			sum(oi.sum_tax * o.currency_value) as total_tax
		from ". DB_PREFIX ."orders_items oi
		left join ". DB_PREFIX ."orders o on (o.id = oi.order_id)
		left join ". DB_PREFIX ."products p on (p.id = oi.product_id)
		where o.order_status_id in (
			select id from ". DB_PREFIX ."order_statuses
			where is_sale
		)
		and o.created_at >= '". date('Y-m-d 00:00:00', strtotime($_GET['date_from'])) ."'
		and o.created_at <= '". date('Y-m-d 23:59:59', strtotime($_GET['date_to'])) ."'
		". (!empty($_GET['query']) ? "and (
			oi.product_id = '". database::input($_GET['query']) ."'
			or oi.name like '%". addcslashes(database::input($_GET['query']), '%_') ."%'
			or oi.code like '%". addcslashes(database::input($_GET['query']), '%_') ."%'
			or p.gtin like '%". addcslashes(database::input($_GET['query']), '%_') ."%'
		)" : "") ."
		group by oi.product_id, oi.code
		order by total_quantity desc;"
	);

	if (isset($_GET['download'])) {
		$rows = $order_items_query->fetch_all();

		header('Content-Type: application/csv; charset='. mb_http_output());
		header('Content-Disposition: filename="most_sold_products_'. date('Ymd', strtotime($_GET['date_from'])) .'-'. date('Ymd', strtotime($_GET['date_to'])) .'.csv"');
		echo f::csv_encode($rows);
		exit;

	} else {
		$rows = $order_items_query->fetch_page(null, null, $_GET['page'], settings::get('data_table_rows_per_page'), $num_rows, $num_pages);
	}

?>

<style>
form[name="filter_form"] li {
	vertical-align: middle;
}
</style>

<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= t('title_most_sold_products', 'Most Sold Products') ?>
		</div>
	</header>

	<div class="card-action">
		<?= f::form_begin('filter_form', 'get') ?>
			<ul class="list-inline">
				<li><?= f::form_input_search('query', true, ['placeholder' => f::escape_attr(t('title_item_name_or_sku', 'Item Name or SKU'))]) ?></li>
				<li>
					<div class="input-group" style="max-width: 380px;">
						<?= f::form_input_date('date_from', true) ?>
						<span class="input-group-text"> - </span>
						<?= f::form_input_date('date_to', true) ?>
					</div>
				</li>
				<li><?php //echo f::form_select_brand('brand_id', true, ['style' => 'width: 320px;']); ?></li>
				<li><?= f::form_button('filter', ['true', f::draw_fonticon('icon-funnel') .' '. t('title_filter_now', 'Filter')]) ?></li>
				<li><?= f::form_button('download', ['true', f::draw_fonticon('icon-download') .' '. t('title_download', 'Download')]) ?></li>
			</ul>
		<?= f::form_end() ?>
	</div>

	<table class="table data-table">
		<thead>
			<tr>
				<th class="main"><?= t('title_product', 'Product') ?></th>
				<th class="text-center"><?= t('title_quantity', 'Quantity') ?></th>
				<th class="text-center"><?= t('title_sales', 'Sales') ?></th>
				<th class="text-center"><?= t('title_tax', 'Tax') ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ($rows as $row) { ?>
			<tr>
				<td><?= $row['name'] ?></td>
				<td class="text-center border-start"><?= (float)$row['total_quantity'] ?></td>
				<td class="text-end border-start"><?= currency::format($row['total_sales'], false, settings::get('store_currency_code')) ?></td>
				<td class="text-end border-start"><?= currency::format($row['total_tax'], false, settings::get('store_currency_code')) ?></td>
			</tr>
			<?php } ?>
		</tbody>
	</table>

	<?php if ($num_pages > 1) { ?>
	<footer class="card-footer">
		<?= f::draw_pagination($num_pages) ?>
	</footer>
	<?php } ?>
</article>
