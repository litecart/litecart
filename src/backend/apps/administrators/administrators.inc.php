<?php

	administrator::require_login();

	if (empty($_GET['page']) || !is_numeric($_GET['page']) || $_GET['page'] < 1) {
		$_GET['page'] = 1;
	}

	document::$title[] = t('title_administrators', 'Administrators');

	breadcrumbs::add(t('title_administrators', 'Administrators'), document::ilink());

	if (isset($_POST['enable']) || isset($_POST['disable'])) {

		try {

			if (empty($_POST['administrators'])) {
				throw new Exception(t('error_must_select_administrators', 'You must select administrators'));
			}

			foreach ($_POST['administrators'] as $administrator_id) {

				$administrator = new ent_administrator($administrator_id);
				$administrator->data['status'] = !empty($_POST['enable']) ? 1 : 0;
				$administrator->save();
			}

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	// Table Rows, Total Number of Rows, Total Number of Pages
	$administrators = database::query(
		"select *, concat(firstname, ' ', lastname) as name
		from ". DB_PREFIX ."administrators
		order by username;"
	)->fetch_page(function($administrator){

		$administrator['permissions'] = $administrator['permissions'] ? json_decode($administrator['permissions'], true) : [];

		try {

			if ($administrator['valid_from'] && $administrator['valid_from'] > date('Y-m-d H:i:s')) {
				throw new Exception(strtr(t('text_acount_cannot_be_used_until_x', 'The account cannot be used until {datetime}'), [
					'{datetime}' => f::datetime_format('datetime', $administrator['valid_from'])
				]));
			}

			if ($administrator['valid_to'] && $administrator['valid_to'] < date('Y-m-d H:i:s')) {
				throw new Exception(strtr(t('text_account_expired_at_x', 'The account expired at {datetime} and can no longer be used'), [
					'{datetime}' => f::datetime_format('datetime', $administrator['valid_to'])
				]));
			}

			$administrator['warning'] = null;

		} catch (Exception $e) {
			$administrator['warning'] = $e->getMessage();
		}

		return $administrator;

	}, null, $_GET['page'], null, $num_rows, $num_pages);

?>
<style>
.warning {
	color: #f00;
}
</style>

<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= t('title_administrators', 'Administrators') ?>
		</div>
	</header>

	<div class="card-action">
		<?= f::form_button_link(document::ilink(__APP__.'/edit_administrator'), t('title_create_new_administrator', 'Create New Administrator'), '', 'create') ?>
	</div>

	<?= f::form_begin('administrators_form', 'post') ?>

		<table class="table data-table">
			<thead>
				<tr>
					<th class="text-center"><?= f::draw_fonticon('icon-square-check', 'data-toggle="checkbox-toggle"') ?></th>
					<th></th>
					<th></th>
					<th><?= t('title_username', 'Username') ?></th>
					<th><?= t('title_person_name', 'Name') ?></th>
					<th class="main"><?= t('title_email', 'Email') ?></th>
					<th><?= t('title_restrictions', 'Restrictions') ?></th>
					<th class="text-end" style="min-width: 200px;"><?= t('title_valid_from', 'Valid From') ?></th>
					<th class="text-end" style="min-width: 200px;"><?= t('title_valid_to', 'Valid To') ?></th>
					<th class="text-end"><?= t('title_last_login', 'Last Login') ?></th>
					<th></th>
				</tr>
			</thead>

			<tbody>
				<?php foreach ($administrators as $administrator) { ?>
				<tr class="<?= empty($administrator['status']) ? 'semi-transparent' : '' ?>">
					<td><?= f::form_checkbox('administrators[]', $administrator['id']) ?></td>
					<td><?= f::draw_fonticon($administrator['status'] ? 'on' : 'off') ?></td>
					<td class="warning"><?= !empty($administrator['warning']) ? f::draw_fonticon('icon-exclamation-triangle', 'title="'. f::escape_html($administrator['warning']) .'"') : '' ?></td>
					<td><a class="link" href="<?= document::href_ilink(__APP__.'/edit_administrator', ['administrator_id' => $administrator['id']]) ?>"><?= $administrator['username'] ?></a></td>
					<td><?= $administrator['name'] ?></td>
					<td><?= $administrator['email'] ?></td>
					<td><?= $administrator['permissions'] ? t('title_restricted', 'Restricted') : '-' ?></td>
					<td class="text-end"><?= $administrator['valid_from'] ? f::datetime_format('datetime', $administrator['valid_from']) : '-' ?></td>
					<td class="text-end"><?= $administrator['valid_to'] ? f::datetime_format('datetime', $administrator['valid_to']) : '-' ?></td>
					<td class="text-end"><?= $administrator['last_login'] ? f::datetime_format('datetime', $administrator['last_login']) : '-' ?></td>
					<td class="text-end"><a class="btn btn-default btn-sm" href="<?= document::href_ilink(__APP__.'/edit_administrator', ['administrator_id' => $administrator['id']]) ?>" title="<?= t('title_edit', 'Edit') ?>"><?= f::draw_fonticon('edit') ?></a></td>
				</tr>
				<?php } ?>
			</tbody>

			<tfoot>
				<tr>
					<td colspan="99">
						<?= t('title_administrators', 'Administrators') ?>: <?= f::format_number($num_rows) ?>
					</td>
				</tr>
			</tfoot>
		</table>

		<div class="card-body">
			<fieldset id="actions">

				<legend>
					<?= t('text_with_selected', 'With selected') ?>:
				</legend>

				<div class="btn-group">
					<?= f::form_button_predefined('enable') ?>
					<?= f::form_button_predefined('disable') ?>
				</div>

			</fieldset>
		</div>

	<?= f::form_end() ?>

	<?php if ($num_pages > 1) { ?>
	<footer class="card-footer">
		<?= f::draw_pagination($num_pages) ?>
	</footer>
	<?php } ?>
</article>

<script>
	$('.data-table :checkbox').on('change', function() {
		$('#actions').prop('disabled', !$('.data-table :checked').length);
	}).first().trigger('change');
</script>