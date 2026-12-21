<?php

	administrator::require_login();

	try {

		if (empty($_GET['customer_id'])) {
			throw new Exception('No customer ID provided.');
		}

		$customer = new ent_customer($_GET['customer_id']);

	} catch (Exception $e) {
		notices::add('errors', $e->getMessage());
		return;
	}

	document::$title[] = t('title_customer', 'Customer') .' #'. (int)$customer->data['id'];

	breadcrumbs::add(t('title_customers', 'Customers'), document::ilink(__APP__.'/customers'));
	breadcrumbs::add(t('title_customer', 'Customer') .' #'. (int)$customer->data['id'], document::ilink());

	if (empty($_GET['page']) || !is_numeric($_GET['page']) || $_GET['page'] < 1) {
		$_GET['page'] = 1;
	}

	// Orders summary

	$orders_stats = database::query(
		"select count(o.id) as total_count,
			sum(o.total) as total_sales,
			max(o.created_at) as last_order_at
		from ". DB_PREFIX ."orders o
		where o.order_status_id in (
			select id from ". DB_PREFIX ."order_statuses
			where is_sale
		)
		and (o.customer_id = ". (int)$customer->data['id'] ."
			or o.customer_email = '". database::input($customer->data['email']) ."');"
	)->fetch();

	$orders_stats['total_count'] = (int)($orders_stats['total_count'] ?? 0);
	$orders_stats['total_sales'] = (float)($orders_stats['total_sales'] ?? 0);
	$orders_stats['aov'] = $orders_stats['total_count'] > 0 ? $orders_stats['total_sales'] / $orders_stats['total_count'] : 0;
	$orders_stats['is_repeat'] = $orders_stats['total_count'] > 1;

	// Journal: add / list notes

	if (isset($_POST['add_note'])) {

		try {

			$text = trim((string)($_POST['note_text'] ?? ''));

			if ($text === '') {
				throw new Exception(t('error_note_empty', 'Note cannot be empty'));
			}

			$author_id = !empty(administrator::$data['id']) ? (int)administrator::$data['id'] : null;

			database::insert('customer_notes', [
				'customer_id' => (int)$customer->data['id'],
				'author_id' => $author_id,
				'author' => 'staff',
				'text' => $text,
				'hidden' => 0,
				'created_at' => date('Y-m-d H:i:s'),
			]);

			customer::log([
				'customer_id' => (int)$customer->data['id'],
				'type' => 'customer_note',
				'description' => 'Added customer note',
				'data' => ['note_length' => strlen($text)],
			]);

			notices::add('success', t('success_note_added', 'Note added'));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['delete_note'])) {

		try {

			database::query(
				"delete from ". DB_PREFIX ."customer_notes
				where id = ". (int)$_POST['note_id'] ."
				and customer_id = ". (int)$customer->data['id'] ."
				limit 1;"
			);

			notices::add('success', t('success_note_deleted', 'Note deleted'));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	$notes = database::query(
		"select n.*, a.username as author_username
		from ". DB_PREFIX ."customer_notes n
		left join ". DB_PREFIX ."administrators a on (a.id = n.author_id)
		where n.customer_id = ". (int)$customer->data['id'] ."
		order by n.created_at desc, n.id desc
		limit 100;"
	)->fetch_all();

	// Activity feed (emails, orders, order comments, event logs)

	include stream_app::resolve('app://backend/apps/customers/_activity_feed.inc.php');

	$available_tags = [];

	database::query(
		"select tags from ". DB_PREFIX ."customers
		where tags != '' and tags is not null;"
	)->each(function($row) use (&$available_tags) {
		foreach (f::string_split($row['tags']) as $tag) {
			if (!in_array($tag, $available_tags)) {
				$available_tags[] = $tag;
			}
		}
	});

	if (isset($_POST['save_tags'])) {

		try {

			$submitted = array_values(array_unique(array_filter(array_map('trim', preg_split('#\s*,\s*#u', (string)($_POST['tags'] ?? ''))))));

			database::query(
				"update ". DB_PREFIX ."customers
				set tags = '". database::input(implode(',', $submitted)) ."'
				where id = ". (int)$customer->data['id'] ."
				limit 1;"
			);

			customer::log([
				'customer_id' => (int)$customer->data['id'],
				'type' => 'customer_tags_updated',
				'description' => 'Updated customer tags',
				'data' => ['tags' => $submitted],
			]);

			notices::add('success', t('success_tags_saved', 'Tags saved'));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	// Wishlist / favorites

	$favorites = database::query(
		"select f.product_id, f.created_at as added_at, p.name, p.code
		from ". DB_PREFIX ."favorites f
		left join ". DB_PREFIX ."products p on (p.id = f.product_id)
		where f.customer_id = ". (int)$customer->data['id'] ."
		order by f.created_at desc;"
	)->fetch_all();

	// Group label

	$group_name = '';
	if (!empty($customer->data['group_id'])) {
		$group_name = database::query(
			"select name from ". DB_PREFIX ."customer_groups
			where id = ". (int)$customer->data['group_id'] ."
			limit 1;"
		)->fetch('name');
	}

	// Display name + initials for header

	$_display_name = trim(($customer->data['company'] ?: trim($customer->data['firstname'] .' '. $customer->data['lastname']))) ?: t('title_unknown_customer', 'Unknown customer');
	$_initials = mb_strtoupper(mb_substr((string)$customer->data['firstname'] ?: $customer->data['company'] ?: '?', 0, 1)) . mb_strtoupper(mb_substr((string)$customer->data['lastname'] ?: '?', 0, 1));
	if (empty($customer->data['firstname']) && empty($customer->data['company'])) {
		$_initials = mb_strtoupper(mb_substr((string)$customer->data['email'] ?: '?', 0, 1));
	}

	// Shared page parts

	$customer_id = (int)$customer->data['id'];
	$tab = 'overview';
	$activity_count = count($feed);

	include stream_app::resolve('app://backend/apps/customers/_styles.inc.php');

?>
<div id="customer-dashboard">

	<?php include stream_app::resolve('app://backend/apps/customers/_tab_navigation.inc.php'); ?>

	<article class="card unified-panel">

		<div class="panel-box profile-box">

			<div class="grid" style="display: grid; grid-template-columns: 72px 1fr auto; gap: 1.5em; align-items: center;">
				<div class="avatar"><?= f::draw_fonticon('icon-user') ?></div>
				<div>
					<h1 class="name"><?= f::escape_html($_display_name) ?></h1>
					<p class="email"><?= f::escape_html($customer->data['email']) ?></p>
					<div class="meta-line">
						<?= t('title_customer_id', 'Customer ID') ?>: #<?= (int)$customer->data['id'] ?>
						<?php if ($group_name) { ?> · <?= f::escape_html($group_name) ?><?php } ?>
						<?php if (!empty($customer->data['status'])) { ?>
							<span style="margin-inline-start: 0.5em; padding: 0.15em 0.6em; border-radius: 999px; background: rgba(33, 162, 97, 0.15); color: #21a261; font-size: 0.75em; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">
								<?= f::draw_fonticon('icon-check') ?> <?= t('title_active', 'Active') ?>
							</span>
						<?php } else { ?>
							<span style="margin-inline-start: 0.5em; padding: 0.15em 0.6em; border-radius: 999px; background: rgba(151, 163, 181, 0.15); color: #97a3b5; font-size: 0.75em; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">
								<?= f::draw_fonticon('icon-pause') ?> <?= t('title_disabled', 'Disabled') ?>
							</span>
						<?php } ?>
					</div>
				</div>
				<div class="actions">
					<?= f::form_begin('sign_in_as_customer', 'post', document::href_ilink(__APP__.'/edit_customer', ['customer_id' => (int)$customer->data['id']]), false, ['style' => 'display: inline-block; margin: 0;']) ?>
					<?= f::form_button('sign_in', ['true', t('text_sign_in_as_customer', 'Sign in as customer')], 'submit', ['class' => 'btn btn-default'], 'icon-key') ?>
					<?= f::form_end() ?>
					<a class="btn btn-default" href="<?= document::href_ilink(__APP__.'/edit_customer', ['customer_id' => (int)$customer->data['id']]) ?>">
						<?= f::draw_fonticon('edit') ?> <?= t('title_edit_profile', 'Edit Profile') ?>
					</a>
				</div>
			</div>

			<div class="tags-row">
				<?php foreach (f::string_split((string)$customer->data['tags']) as $tag) { ?>
				<span class="tag-chip">
					<?= f::draw_fonticon('icon-tag') ?> <?= f::escape_html($tag) ?>
				</span>
				<?php } ?>

				<?php if (empty($customer->data['tags'])) { ?>
				<span style="opacity: 0.55; font-size: 0.85em;"><?= t('text_no_tags', 'No tags') ?></span>
				<?php } ?>

				<details>
					<summary><?= f::draw_fonticon('icon-plus') ?> <?= t('title_add_tags', 'Add tags') ?></summary>
					<?= f::form_begin('tags_form', 'post', '', false, ['class' => 'tag-form']) ?>
						<div style="flex: 1; min-width: 200px;">
							<?= f::form_input_tags('tags', $customer->data['tags'], [], $available_tags) ?>
						</div>
						<?= f::form_button('save_tags', t('title_save', 'Save'), 'submit', ['class' => 'btn btn-primary']) ?>
					<?= f::form_end() ?>
				</details>
			</div>

		</div>

		<div class="stat-strip">

			<div class="stat-card">
				<span class="stat-icon"><?= f::draw_fonticon('icon-orders') ?></span>
				<span class="label"><?= t('title_orders', 'Orders') ?></span>
				<span class="value"><?= (int)$orders_stats['total_count'] ?></span>
				<?php if ($orders_stats['is_repeat']) { ?>
					<span class="badge-repeat"><?= f::draw_fonticon('icon-check') ?> <?= t('text_repeat_customer', 'Repeat') ?></span>
				<?php } else { ?>
					<span class="badge-repeat" style="background: rgba(151, 163, 181, 0.15); color: #97a3b5;"><?= t('text_one_shot_customer', 'One-shot') ?></span>
				<?php } ?>
			</div>

			<div class="stat-card">
				<span class="stat-icon"><?= f::draw_fonticon('icon-money-bill') ?></span>
				<span class="label"><?= t('title_total_sales', 'Total Sales') ?></span>
				<span class="value"><?= currency::format($orders_stats['total_sales'], false, settings::get('store_currency_code')) ?></span>
			</div>

			<div class="stat-card">
				<span class="stat-icon"><?= f::draw_fonticon('icon-chart-bar') ?></span>
				<span class="label"><?= t('title_average_order_value', 'Average Order Value') ?></span>
				<span class="value"><?= currency::format($orders_stats['aov'], false, settings::get('store_currency_code')) ?></span>
			</div>

			<div class="stat-card">
				<span class="stat-icon"><?= f::draw_fonticon('icon-clock') ?></span>
				<span class="label"><?= t('title_last_order', 'Last Order') ?></span>
				<span class="value" style="font-size: 1em;">
					<?= $orders_stats['last_order_at'] ? f::datetime_when($orders_stats['last_order_at']) : '<em>'. t('title_never', 'Never') .'</em>' ?>
				</span>
			</div>

		</div>

		<div class="panel-grid">

			<div class="panel-box">
				<div class="box-title"><span><?= t('title_details', 'Details') ?></span></div>
				<dl>
					<dt><?= t('title_customer_group', 'Customer Group') ?></dt>
					<dd><?= f::escape_html($group_name) ?: '—' ?></dd>

					<dt><?= t('title_language', 'Language') ?></dt>
					<dd><?= f::escape_html($customer->data['language_code'] ?: '—') ?></dd>

					<dt><?= t('title_newsletter', 'Newsletter') ?></dt>
					<dd>
						<?php if (!empty($customer->data['newsletter'])) { ?>
							<span style="color: #21a261;"><?= f::draw_fonticon('icon-check') ?> <?= t('title_subscribed', 'Subscribed') ?></span>
						<?php } else { ?>
							<span style="opacity: 0.6;"><?= t('title_not_subscribed', 'Not subscribed') ?></span>
						<?php } ?>
					</dd>

					<dt><?= t('title_two_factor_authentication', '2FA') ?></dt>
					<dd>
						<?php if (!empty($customer->data['two_factor_auth'])) { ?>
							<span style="color: #21a261;"><?= f::draw_fonticon('icon-lock') ?> <?= t('title_enabled', 'Enabled') ?></span>
						<?php } else { ?>
							<span style="opacity: 0.6;"><?= t('title_disabled', 'Disabled') ?></span>
						<?php } ?>
					</dd>

					<dt><?= t('title_last_login', 'Last Login') ?></dt>
					<dd>
						<?php if (!empty($customer->data['last_login'])) { ?>
							<?= f::datetime_when($customer->data['last_login']) ?>
							<?php if (!empty($customer->data['last_ip_address'])) { ?>
								<div style="font-size: 0.85em; opacity: 0.7;"><tt><?= f::escape_html($customer->data['last_ip_address']) ?></tt> <?= f::escape_html($customer->data['last_hostname']) ?></div>
							<?php } ?>
						<?php } else { ?>
							<em><?= t('title_never', 'Never') ?></em>
						<?php } ?>
					</dd>

					<dt><?= t('title_total_logins', 'Total Logins') ?></dt>
					<dd><?= (int)($customer->data['total_logins'] ?? 0) ?></dd>

					<dt><?= t('title_known_ips', 'Known IPs') ?></dt>
					<dd style="font-size: 0.85em; word-break: break-word;"><?= f::escape_html($customer->data['known_ips'] ?: '—') ?></dd>

					<dt><?= t('title_registered', 'Registered') ?></dt>
					<dd><?= f::datetime_when($customer->data['created_at']) ?></dd>

					<dt><?= t('title_updated', 'Updated') ?></dt>
					<dd><?= !empty($customer->data['updated_at']) ? f::datetime_when($customer->data['updated_at']) : '—' ?></dd>
				</dl>
			</div>

			<div class="panel-box note-composer">
				<div class="box-title"><span><?= t('title_quick_note', 'Quick Note') ?></span></div>

				<div class="notes">
					<?php if (empty($notes)) { ?>
						<div class="note-journal-empty"><?= t('text_no_notes_yet', 'No notes yet. Add the first one below.') ?></div>
					<?php } else { ?>
						<?php foreach ($notes as $note) {
							$_author = match($note['author'] ?? 'staff') {
								'system' => t('title_system', 'System'),
								'customer' => t('title_customer', 'Customer'),
								default => $note['author_username'],
							};
						?>
						<div class="note-entry">
							<div class="note-entry-avatar"><?= f::draw_fonticon('icon-sticky-note') ?></div>
							<div class="note-entry-body">
								<div class="note-entry-meta">
									<span class="note-entry-author"><?= f::escape_html($_author) ?></span>
									<span class="note-entry-time"><?= f::datetime_when($note['created_at']) ?></span>
								</div>
								<div class="note-entry-text"><?= f::escape_html($note['text']) ?></div>
							</div>
							<?= f::form_begin('delete_note_form_'. (int)$note['id'], 'post', '', false, ['class' => 'note-entry-delete']) ?>
								<?= f::form_input_hidden('note_id', (int)$note['id']) ?>
								<?= f::form_button('delete_note', f::draw_fonticon('icon-trash'), 'submit', ['class' => 'btn btn-default btn-sm', 'title' => t('title_delete', 'Delete'), 'data-toggle' => 'confirm', 'data-confirm' => t('text_confirm_delete_note', 'Delete this note?')]) ?>
							<?= f::form_end() ?>
						</div>
						<?php } ?>
					<?php } ?>
				</div>

				<?= f::form_begin('note_form', 'post', '', false) ?>
					<label class="form-group">
						<?= f::form_textarea('note_text', false, ['rows' => 3, 'placeholder' => f::escape_html(t('text_enter_note', 'Enter a note about this customer'))]) ?>
					</label>
					<div class="text-end">
						<?= f::form_button('add_note', t('title_add_note', 'Add Note'), 'submit', ['class' => 'btn btn-primary']) ?>
					</div>
				<?= f::form_end() ?>
			</div>

			<div class="panel-box">
				<div class="box-title">
					<span>
						<?= t('title_favourites', 'Favourites') ?>
						<?php if (count($favorites)) { ?>
						<small style="opacity: 0.6; font-weight: 400;">(<?= count($favorites) ?>)</small>
						<?php } ?>
					</span>
				</div>

				<?php if (empty($favorites)) { ?>
					<div class="empty-state">
						<?= f::draw_fonticon('icon-heart') ?>
						<div><?= t('text_no_favorites', 'No favourites yet.') ?></div>
					</div>
				<?php } else { ?>
					<?php foreach (array_slice($favorites, 0, 5) as $fav) { ?>
						<div style="display: flex; justify-content: space-between; padding: 0.5em 0; border-bottom: 1px solid var(--default-border-color);">
							<a class="link" href="<?= document::href_ilink('catalog/edit_product', ['product_id' => (int)$fav['product_id']]) ?>">
								<?= f::escape_html(is_array($fav['name']) ? implode(' / ', array_filter((array)$fav['name'])) : $fav['name']) ?>
							</a>
							<small style="opacity: 0.55;"><?= f::datetime_when($fav['added_at']) ?></small>
						</div>
					<?php } ?>
					<?php if (count($favorites) > 5) { ?>
						<details style="margin-top: 0.5em;">
							<summary style="cursor: pointer; font-size: 0.85em; opacity: 0.7;"><?= t('title_show_all', 'Show all') .' ('. count($favorites) .')' ?></summary>
							<div style="margin-top: 0.5em;">
								<?php foreach (array_slice($favorites, 5) as $fav) { ?>
									<div style="display: flex; justify-content: space-between; padding: 0.5em 0; border-bottom: 1px solid var(--default-border-color);">
										<a class="link" href="<?= document::href_ilink('catalog/edit_product', ['product_id' => (int)$fav['product_id']]) ?>">
											<?= f::escape_html(is_array($fav['name']) ? implode(' / ', array_filter((array)$fav['name'])) : $fav['name']) ?>
										</a>
										<small style="opacity: 0.55;"><?= f::datetime_when($fav['added_at']) ?></small>
									</div>
								<?php } ?>
							</div>
						</details>
					<?php } ?>
				<?php } ?>
			</div>

			<div class="panel-box">
				<div class="box-title">
					<span><?= t('title_recent_orders', 'Recent Orders') ?></span>
					<?php if (count($orders) > 10) { ?>
						<a class="btn btn-default btn-sm" href="<?= document::href_ilink('orders/orders', ['query' => $customer->data['email']]) ?>"><?= t('title_see_all', 'See all') ?></a>
					<?php } ?>
				</div>

				<?php if (empty($orders)) { ?>
					<div class="empty-state">
						<?= f::draw_fonticon('icon-orders') ?>
						<div><?= t('text_no_orders_yet', 'No orders yet.') ?></div>
					</div>
				<?php } else { ?>
					<table class="table data-table">
						<thead>
							<tr>
								<th class="main"><?= t('title_order_no', 'Order No') ?></th>
								<th><?= t('title_status', 'Status') ?></th>
								<th class="text-end"><?= t('title_total', 'Total') ?></th>
								<th class="text-end"><?= t('title_created', 'Created') ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach (array_slice($orders, 0, 10) as $order) { ?>
							<tr>
								<td>
									<a class="link" href="<?= document::href_ilink('orders/order', ['order_id' => (int)$order['id']]) ?>">
										#<?= (int)$order['no'] ?>
									</a>
								</td>
								<td><?= !empty($order['order_status_id']) ? f::escape_html(reference::order_status((int)$order['order_status_id'])->name ?? '') : '-' ?></td>
								<td class="text-end"><?= currency::format($order['total'], false, $order['currency_code'] ?? settings::get('store_currency_code')) ?></td>
								<td class="text-end"><?= f::datetime_when($order['created_at']) ?></td>
							</tr>
							<?php } ?>
						</tbody>
					</table>
				<?php } ?>
			</div>

		</div>

	</article>

</div>
