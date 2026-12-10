<?php

	administrator::require_login();

	document::$title[] = t('title_orders', 'Orders');

	breadcrumbs::add(t('title_orders', 'Orders'), document::ilink());

	if (empty($_GET['page']) || !is_numeric($_GET['page']) || $_GET['page'] < 1) {
		$_GET['page'] = 1;
	}

	if (!isset($_GET['order_status_id'])) {
		$_GET['order_status_id'] = '';
	}

	if (!empty($_GET['date_from'])) {
		$_GET['date_from'] = date('Y-m-d', strtotime($_GET['date_from']));
	}

	if (!empty($_GET['date_to'])) {
		$_GET['date_to'] = date('Y-m-d', strtotime($_GET['date_to']));
	}

	if (empty($_GET['sort'])) {
		$_GET['sort'] = 'created_at';
	}

	if (isset($_POST['star']) || isset($_POST['unstar'])) {
		database::query(
			"update ". DB_PREFIX ."orders
			set starred = ". (isset($_POST['star']) ? 1 : 0) ."
			where id = ". (int)$_POST['order_id'] ."
			limit 1;"
		);
		exit;
	}

	if (!empty($_POST['action'])) {

		try {

			if (empty($_POST['orders'])) {
				throw new Exception(t('error_must_select_orders', 'You must select orders to perform the operation'));
			}

			sort($_POST['orders']);
			$_POST['orders'] = array_unique($_POST['orders']);
			$_POST['orders'] = array_reverse($_POST['orders']);

			switch ($_POST['action']) {

				// Set Order Status
				case 'set_order_status':

					if (empty($_POST['order_status_id'])) {
						throw new Exception(t('error_must_select_order_status', 'You must select an order status'));
					}

					foreach ($_POST['orders'] as $order_id) {
						$order = new ent_order($order_id);
						$order->data['order_status_id'] = $_POST['order_status_id'];
						$order->save();
					}

					break;

				case 'book_shipping':

					foreach ($_POST['orders'] as $order_id) {

						try {

							$order = new ent_order($order_id);

							if (!$module_id = preg_replace('#^(.*)?:.*$#', '$1', $order->data['shipping_option']['id'])) {
								throw new Exception('Unknown shipping module for order '. $order->data['id']);
							}

							if (!class_exists($module_id)) {
								throw new Exception('Could not instantiate shipping module '. $module_id);
							}

							$module = new $module_id;

							if (!method_exists($module, 'book')) {
								throw new Exception('Method book() not found in shipping module '. $module_id);
							}

							$result = call_user_func([$module, 'book'], $order);

							if (!empty($result['error'])) {
								throw new Exception($result['error']);
							}

							notices::add('success', t('success_changes_saved', 'Changes saved'));

						} catch (Exception $e) {
							notices::add('errors', $e->getMessage());
						}
					}

					break;

				case 'cancel_payment':

					foreach ($_POST['orders'] as $order_id) {

						try {

							$order = new ent_order($order_id);

							if (!$module_id = preg_replace('#^(.*)?:.*$#', '$1', $order->data['payment_option']['id'])) {
								throw new Exception('Unknown payment module for order '. $order->data['id']);
							}

							if (!class_exists($module_id)) {
								throw new Exception('Could not instantiate payment module '. $module_id);
							}

							$module = new $module_id;

							if (!method_exists($module, 'cancel')) {
								throw new Exception('Method cancel() not found in payment module '. $module_id);
							}

							$result = call_user_func([$module, 'cancel'], $order);

							if (!empty($result['error'])) {
								throw new Exception($result['error']);
							}

							notices::add('success', t('success_changes_saved', 'Changes saved'));

						} catch (Exception $e) {
							notices::add('errors', $e->getMessage());
						}
					}

					break;

				// Perform Action from Order Module
				default:

					list($module_id, $action_id) = explode(':', $_POST['action']);

					$mod_order = new mod_order();
					$actions = $mod_order->actions();

					if (!method_exists($mod_order->modules[$module_id], $actions[$module_id]['actions'][$action_id]['function'])) {
						throw new Exception(t('error_method_doesnt_exist', 'The method doesn\'t exist'));
					}

					sort($_POST['orders']);

					if ($result = call_user_func([$mod_order->modules[$module_id], $actions[$module_id]['actions'][$action_id]['function']], $_POST['orders'])) {
						echo $result;
						return;
					}

					break;
			}

			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	// Table Rows
	$orders = [];

	if (!empty($_GET['query'])) {
		$sql_where = [
			"o.id = '". database::input($_GET['query']) ."'",
			"o.no like '%". database::input($_GET['query']) ."%'",
			"o.reference like '%". database::input($_GET['query']) ."%'",
			"o.customer_email like '%". database::input($_GET['query']) ."%'",
			"o.customer_tax_id like '%". database::input($_GET['query']) ."%'",
			"o.shipping_tax_id like '%". database::input($_GET['query']) ."%'",
			"concat(o.customer_company, '\\n', o.customer_firstname, ' ', o.customer_lastname, '\\n', o.customer_address1, '\\n', o.customer_address2, '\\n', o.customer_postcode, '\\n', o.customer_city) like '%". database::input($_GET['query']) ."%'",
			"concat(o.shipping_company, '\\n', o.shipping_firstname, ' ', o.shipping_lastname, '\\n', o.shipping_address1, '\\n', o.shipping_address2, '\\n', o.shipping_postcode, '\\n', o.shipping_city) like '%". database::input($_GET['query']) ."%'",
			"o.payment_option_id like '%". database::input($_GET['query']) ."%'",
			"o.payment_option_name like '%". database::input($_GET['query']) ."%'",
			"o.payment_transaction_id like '". database::input($_GET['query']) ."'",
			"o.shipping_option_id like '%". database::input($_GET['query']) ."%'",
			"o.shipping_option_name like '%". database::input($_GET['query']) ."%'",
			"o.shipping_tracking_id like '". database::input($_GET['query']) ."'",
			"o.id in (
				select order_id from ". DB_PREFIX ."orders_items
				where name like '%". database::input($_GET['query']) ."%'
			)",
			"o.id in (
				select order_id from ". DB_PREFIX ."orders_items
				where name like '%". database::input($_GET['query']) ."%'
			)",
		];
	}

	$sql_sort = match($_GET['sort']) {
		'id' => "o.starred desc, o.id desc",
		'country' => "o.starred desc, o.customer_country_code",
		'customer' => "o.starred desc, if(o.customer_company, o.customer_company, concat(o.customer_firstname, ' ', o.customer_lastname)) asc",
		'order_status' => "o.starred desc, field(os.state, 'created', 'on_hold', 'ready', 'delayed', 'processing', 'dispatched', 'in_transit', 'completed', 'delivered', 'returning', 'returned', 'cancelled'), name",
		'payment_method' => "o.starred desc, o.payment_option_name asc",
		default => "if(o.starred, 1, 0) desc, o.created_at desc, o.id desc",
	};

	$sql_where_order_status = match($_GET['order_status_id']) {
		'' => "and (os.is_archived is null or os.is_archived = 0 or unread = 1)",
		'archived' => "and (os.is_archived = 1)",
		'all' => "",
		default => "and o.order_status_id = ". (!empty($_GET['order_status_id']) ? (int)$_GET['order_status_id'] : ''),
	};

	// Table Rows, Total Number of Rows, Total Number of Pages
	$orders = database::query(
		"select o.*,
			os.color as order_status_color,
			os.icon as order_status_icon,
			json_value(os.name, '$.". database::input(language::$selected['code']) ."') as order_status_name,
			if (o.notes, 1, 0) as has_notes
		from ". DB_PREFIX ."orders o
		left join ". DB_PREFIX ."order_statuses os on (os.id = o.order_status_id)
		where o.id
		". (!empty($sql_where) ? "and (". implode(" or ", $sql_where) .")" : "") ."
		". ($sql_where_order_status ?? '') ."
		". (!empty($_GET['date_from']) ? "and o.created_at >= '". date('Y-m-d 00:00:00', strtotime($_GET['date_from'])) ."'" : '') ."
		". (!empty($_GET['date_to']) ? "and o.created_at <= '". date('Y-m-d 23:59:59', strtotime($_GET['date_to'])) ."'" : '') ."
		order by $sql_sort;"
	)->fetch_page(null, null, $_GET['page'], null, $num_rows, $num_pages);

	foreach ($orders as $i => $order) {

		// Order Status Icon and Color
		if (empty($order['order_status_id'])) {
			$order['order_status_icon'] = 'icon-minus';
			$order['order_status_color'] = '#ccc';
		}

		if (empty($order['order_status_icon'])) {
			$order['order_status_icon'] = 'icon-circle-o';
		}

		if (empty($order['order_status_color'])) {
			$order['order_status_color'] = '#ccc';
		}

		// CSS Classes
		$order['css_classes'] = [];

		if (empty($order['order_status_id'])) {
			$order['css_classes'][]= 'semi-transparent';
		}

		if (!empty($order['unread'])) {
			$order['css_classes'][]= 'bold';
		}

		// Tags
		$order['tags'] = [];

		if ($order['customer_country_code'] != settings::get('store_country_code')) {
			$order['tags']['country_code'] = $order['customer_country_code'];
		}

		if (!empty($order['shipping_country_code']) && $order['shipping_country_code'] != $order['customer_country_code']) {
			$order['tags']['shipping_country_code'] = $order['shipping_country_code'];
		}

		if (!database::query(
			"select 1 from ". DB_PREFIX ."orders
			where ". (!empty($order['customer_id'])
				? "(customer_id = '". database::input($order['customer_id']) ."' or customer_email = '". database::input($order['customer_email']) ."')"
				: "customer_email = '". database::input($order['customer_email']) ."'"
			) ."
			and id != ". (int)$order['id'] ."
			limit 1;"
		)->num_rows) {
			$order['tags']['new_customer'] = t('title_new_customer', 'New Customer');
		}

		// Order Items
		$order['items'] = database::query(
			"select * from ". DB_PREFIX ."orders_items oi
			where order_id = ". (int)$order['id'] .";"
		)->fetch_all(function(&$item){

			$item['stock_items'] = database::query(
				"select osi.*, si.quantity as stock_quantity
				from ". DB_PREFIX ."orders_stock_items osi
				left join ". DB_PREFIX ."stock_items si on (si.id = osi.stock_item_id)
				where osi.order_id = ". (int)$item['order_id'] ."
				and osi.item_id = ". (int)$item['id'] .";"
			)->fetch_all(function(&$item){
				if ($item['stock_quantity'] !== null) {
					$item['sufficient_stock'] = null;
				} else if ($item['quantity'] <= $item['stock_quantity']) {
					$item['sufficient_stock'] = true;
				} else {
					$item['sufficient_stock'] = false;
				}
			});
		});

		if (in_array(false, array_column($order['items'], 'sufficient_stock'), true)) {
			$order['sufficient_stock'] = false;
			$order['sufficient_stock_icon'] = f::draw_fonticon('true');

		} else if (array_unique(array_column($order['items'], 'sufficient_stock'), true) == [true]) {
			$order['sufficient_stock'] = true;
			$order['sufficient_stock_icon'] = f::draw_fonticon('false');
		} else {
			$order['sufficient_stock'] = null;
			$order['sufficient_stock_icon'] = '';
		}

		$orders[$i] = $order;
	}

	// Redirect if only one result with an exact match on order ID or order number
	if (!empty($_GET['query']) && count($orders) == 1 && ($orders[0]['id'] == $_GET['query'] || $orders[0]['no'] == $_GET['query'])) {
		redirect(document::href_ilink(__APP__.'/order', ['order_id' => $orders[0]['id'], 'redirect_url' => $_SERVER['REQUEST_URI']]));
		exit;
	}

	// Order Statuses
	$order_status_options = [
		[
			'label' => t('title_collections', 'Collections'),
			'options' => [
				'' => t('title_current', 'Current Orders'),
				'archived' => t('title_archived_orders', 'Archived Orders'),
				'all' => t('title_all_orders', 'All Orders'),
			],
		],
		[
			'label' => t('title_order_statuses', 'Order Statuses'),
			'options' => [],
		],
	];

	database::query(
		"select os.*, o.num_orders,
			json_value(os.name, '$.". database::input(language::$selected['code']) ."') as name
		from ". DB_PREFIX ."order_statuses os
		left join (
			select order_status_id, count(id) as num_orders
			from ". DB_PREFIX ."orders
			group by order_status_id
		) o on (o.order_status_id = os.id)
		order by field(state, 'created', 'on_hold', 'ready', 'delayed', 'processing', 'dispatched', 'in_transit', 'delivered', 'returning', 'returned', 'cancelled', ''), name asc;"
	)->each(function($order_status) use (&$order_status_options) {
		$order_status_options[1]['options'][$order_status['id']] = $order_status['name'] .' ('. f::format_number($order_status['num_orders']) .')';
	});

	// Actions
	$actions = (new mod_order)->actions();

?>
<style>
table tr.bold {
	font-weight: bold;
}

table .icon-star:hover,
table .icon-star-o:hover {
	transform: scale(1.5);
}

table .tag {
	font-family: monospace;
	font-size: 0.8em;
	opacity: 0.75;
	border: 1px solid #b9bfc6;
	padding: .25em .5em;
	border-radius: 8px;
	margin: 0 .25em;
	font-family: monospace;
}

#order-actions li {
	vertical-align: middle;
}
</style>

<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= t('title_orders', 'Orders') ?>
		</div>
	</header>

	<div class="card-action">
		<?= f::form_button_link(document::ilink(__APP__.'/edit_order', ['redirect_url' => $_SERVER['REQUEST_URI']]), t('title_create_new_order', 'Create New Order'), [], 'create') ?>
	</div>

	<?= f::form_begin('search_form', 'get') ?>
		<div class="card-filter">
			<?= f::form_select_optgroup('order_status_id', $order_status_options, true, ['style' => 'width: auto;']) ?>
			<div class="expandable"><?= f::form_input_search('query', true, ['placeholder' => t('text_search_phrase_or_keyword', 'Search phrase or keyword')]) ?></div>
			<div class="input-group" style="max-width: 380px;">
				<?= f::form_input_date('date_from', true) ?>
				<span class="input-group-text"> - </span>
				<?= f::form_input_date('date_to', true) ?>
			</div>
			<?= f::form_button('filter', t('title_search', 'Search'), 'submit') ?>
		</div>
	<?= f::form_end() ?>

	<?= f::form_begin('orders_form', 'post') ?>

		<table class="table data-table">
			<thead>
				<tr>
					<th class="text-center"><?= f::draw_fonticon('icon-square-check', 'data-toggle="checkbox-toggle"') ?></th>
					<th></th>
					<th class="text-end"><?= t('title_id', 'ID') ?></th>
					<th data-sort="id" class="text-end"><?= t('title_order_no', 'Order No') ?></th>
					<th></th>
					<th></th>
					<th class="text-center" data-sort="order_status"><?= t('title_order_status', 'Order Status') ?></th>
					<th data-sort="customer" class="main"><?= t('title_customer', 'Customer') ?></th>
					<th><?= t('title_in_stock', 'In Stock') ?></th>
					<th data-sort="payment_method"><?= t('title_payment_method', 'Payment Method') ?></th>
					<th class="text-center"><?= t('title_amount', 'Amount') ?></th>
					<th class="text-center"><?= t('title_tax', 'Tax') ?></th>
					<th class="text-end" data-sort="created_at"><?= t('title_created_at', 'Created At') ?></th>
					<th></th>
					<th></th>
				</tr>
			</thead>

			<tbody>
				<?php foreach ($orders as $order) { ?>
				<tr class="<?= implode(' ', $order['css_classes']) ?>" data-id="<?= $order['id'] ?>">
					<td><?= f::form_checkbox('orders[]', $order['id'], true) ?></td>
					<td><?= !empty($order['starred']) ? f::draw_fonticon('icon-star', 'style="color: #f2b01e;"') : f::draw_fonticon('icon-star-o', 'style="color: #ccc;"') ?></td>
					<td class="text-end"><?= (int)$order['id'] ?></td>
					<td class="text-center"><?= $order['no'] ?></td>
					<td></td>
					<td><?= f::draw_fonticon($order['order_status_icon'], 'style="color: '. $order['order_status_color'] .';"') ?></td>
					<td class="text-center"><?= $order['order_status_id'] ? $order['order_status_name'] : t('title_uncompleted', 'Uncompleted') ?></td>
					<td>
						<a class="link" href="<?= document::href_ilink(__APP__.'/order', ['order_id' => $order['id'], 'redirect_url' => $_SERVER['REQUEST_URI']]) ?>">
							<?= f::draw_fonticon($order['customer_company'] ? 'icon-building' : 'icon-user', 'style="opacity: .5;"') ?>
							<?= $order['customer_company'] ?: $order['customer_firstname'] .' '. $order['customer_lastname'] ?><?php if (!$order['customer_id']) echo ' <em>('. t('title_guest', 'Guest') .')</em>'; ?>
						</a>

						<?php foreach ($order['tags'] as $type => $value) { ?>
						<?= f::draw_element('code', ['class' => 'tag', 'data-type' => $type, 'data-id' => $value], f::escape_html($value)) ?>
						<?php } ?>

						<?php if ($order['has_notes']) { ?>
						<?= f::draw_fonticon('icon-sticky-note', 'title="'. t('title_notes', 'Notes') .'" style="color: #f2b01e; margin-left: .5em;"') ?>
						<?php } ?>
					</td>
					<td class="text-center"><?= $order['sufficient_stock_icon'] ?: '-' ?></td>
					<td><?= $order['payment_option_name'] ?></td>
					<td class="text-end"><?= currency::format($order['total'], false, $order['currency_code'], $order['currency_value']) ?></td>
					<td class="text-end"><?= ($order['total_tax'] != 0) ? currency::format($order['total_tax'], false, $order['currency_code'], $order['currency_value']) : '-' ?></td>
					<td class="text-end"><?= f::datetime_when($order['created_at']) ?></td>
					<td>
						<div class="dropdown dropdown-end">
							<div class="btn btn-default btn-sm dropdown-toggle"  data-toggle="dropdown">
								<?= f::draw_fonticon('icon-print') ?>
							</div>
							<nav class="dropdown-menu">
								<a class="dropdown-item" href="<?= document::href_ilink('f:printable_packing_slip', ['order_id' => $order['id'], 'public_key' => $order['public_key']]) ?>" target="_blank">
									<?= f::escape_html(t('title_packing_slip', 'Packing Slip')) ?>
								</a>
								<a class="dropdown-item" href="<?= document::href_ilink('f:printable_order_copy', ['order_id' => $order['id'], 'public_key' => $order['public_key']]) ?>" target="_blank" title="">
									<?= f::escape_html(t('title_order_copy', 'Order Copy')) ?>
								</a>
							</nav>
						</div>
					</td>
					<td>
						<a class="btn btn-default btn-sm" href="<?= document::href_ilink(__APP__.'/edit_order', ['order_id' => $order['id'], 'redirect_url' => $_SERVER['REQUEST_URI']]) ?>" title="<?= t('title_edit', 'Edit') ?>"><?= f::draw_fonticon('edit') ?></a>
					</td>
				</tr>
				<?php } ?>
			</tbody>

			<tfoot>
				<tr>
					<td colspan="99">
						<?= t('title_orders', 'Orders') ?>: <?= f::format_number($num_rows) ?>
					</td>
				</tr>
			</tfoot>
		</table>

		<div class="card-body">
			<ul id="actions" class="list-inline">

				<li>
					<fieldset>
						<legend><?= t('title_set_order_status', 'Set Order Status') ?></legend>
						<div class="form-group">
							<div class="input-group">
								<?= f::form_select_order_status('order_status_id', true) ?>
								<button class="btn btn-default" name="action" value="set_order_status" type="submit" formtarget="_self">
									<?= t('title_set', 'Set') ?>
								</button>
							</div>
						</div>
					</fieldset>
				</li>

				<li>
					<fieldset>
						<legend><?= t('title_shipping', 'Shipping') ?></legend>

						<div>
							<?= f::form_button('action', ['book_shipping', t('title_book_shipping', 'Book Shipping')]) ?>
						</div>

					</fieldset>
				</li>

				<li>
					<fieldset>
						<legend><?= t('title_payment', 'Payment') ?></legend>

						<div>
							<?= f::form_button('action', ['cancel_payment', t('title_cancel_payment', 'Cancel Payment')]) ?>
						</div>
					</fieldset>
				</li>

				<?php foreach ($actions as $module) { ?>
				<li>
					<fieldset title="<?= f::escape_html($module['description']) ?>">
						<legend><?= $module['name'] ?></legend>
						<div class="btn-group">
							<?php foreach ($module['actions'] as $action) echo f::form_button('action', [$module['id'].':'.$action['id'], $action['title']], 'submit', ['formtarget' => f::escape_attr($action['target']), 'title' => f::escape_attr($action['description'])]); ?>
						</div>
					</fieldset>
				</li>
				<?php } ?>

			</ul>
		</div>

	<?= f::form_end() ?>

	<?php if ($num_pages > 1) { ?>
	<footer class="card-footer">
		<?= f::draw_pagination($num_pages) ?>
	</footer>
	<?php } ?>
</article>

<script>
	$('input[name="query"]').keypress(function(e) {
		if (e.which == 13) {
			e.preventDefault();
			$(this).closest('form').submit();
		}
	});

	$('form[name="search_form"] select').on('change', function() {
		$(this).closest('form').submit();
	});

	$('.data-table :checkbox').on('change', function() {
		$('#actions fieldset').prop('disabled', !$('.data-table :checked').length);
	}).first().trigger('change');

	$('table').on('click', '.icon-star-o', function(e) {
		e.stopPropagation();
		let $star = $(this);
		$.post('', 'star&order_id='+$star.closest('tr').data('id'), function(data) {
			$star.replaceWith('<?= f::draw_fonticon('icon-star', 'style="color: #f2b01e;"') ?>');
		});
		return false;
	});

	$('table').on('click', '.icon-star', function(e) {
		e.stopPropagation();
		let $star = $(this);
		$.post('', 'unstar&order_id='+$star.closest('tr').data('id'), function(data) {
			$star.replaceWith('<?= f::draw_fonticon('icon-star-o', 'style="color: #ccc;"') ?>');
		});
		return false;
	});

	$('#actions button').on('click', function(e) {
		if (!confirm('<?= t('text_are_you_sure', 'Are you sure?') ?>')) {
			e.preventDefault();
			return false;
		}
	});
</script>