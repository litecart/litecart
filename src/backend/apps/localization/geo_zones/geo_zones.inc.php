<?php

	administrator::require_login();

	document::$title[] = t('title_geo_zones', 'Geo Zones');

	breadcrumbs::add(t('title_localization', 'Localization'));
	breadcrumbs::add(t('title_geo_zones', 'Geo Zones'), document::ilink());

	if (empty($_GET['page']) || !is_numeric($_GET['page']) || $_GET['page'] < 1) {
		$_GET['page'] = 1;
	}

	if (isset($_POST['clone'])) {

		try {

			if (empty($_POST['geo_zones'])) {
				throw new Exception(t('error_must_select_geo_zones', 'You must select geo zones'));
			}

			foreach ($_POST['geo_zones'] as $geo_zone_id) {
				$original = new ent_geo_zone($geo_zone_id);
				$geo_zone = new ent_geo_zone();

				$geo_zone->data = $original->data;
				$geo_zone->data['id'] = null;
				$geo_zone->data['name'] .= ' (Copy)';

				foreach (array_keys($geo_zone->data['zones']) as $key) {
					$geo_zone->data['zones'][$key]['id'] = null;
				}

				$geo_zone->save();
			}

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	// Table Rows, Total Number of Rows, Total Number of Pages
	$geo_zones = database::prepare(
		"select * from ". DB_PREFIX ."geo_zones
		order by name asc;"
	)->fetch_page(function($geo_zone){

		$geo_zone['num_zones'] = database::query(
			"select id from ". DB_PREFIX ."zones_to_geo_zones
			where geo_zone_id = ". (int)$geo_zone['id']
		)->num_rows;

		return $geo_zone;

	}, null, $_GET['page'], null, $num_rows, $num_pages);

?>
<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= t('title_geo_zones', 'Geo Zones') ?>
		</div>
	</header>

	<div class="card-action">
		<?= f::form_button_link(document::ilink(__APP__.'/geo_zones/edit_geo_zone'), t('title_create_new_geo_zone', 'Create New Geo Zone'), '', 'create') ?>
	</div>

	<?= f::form_begin('geo_zones_form', 'post') ?>

		<table class="table data-table">
			<thead>
				<tr>
					<th class="text-center"><?= f::draw_fonticon('icon-square-check', 'data-toggle="checkbox-toggle"') ?></th>
					<th><?= t('title_id', 'ID') ?></th>
					<th class="main"><?= t('title_name', 'Name') ?></th>
					<th><?= t('title_zones', 'Zones') ?></th>
					<th></th>
				</tr>
			</thead>

			<tbody>
				<?php foreach ($geo_zones as $geo_zone) { ?>
				<tr>
					<td><?= f::form_checkbox('geo_zones[]', $geo_zone['id']) ?></td>
					<td><?= $geo_zone['id'] ?></td>
					<td><a class="link" href="<?= document::href_ilink(__APP__.'/geo_zones/edit_geo_zone', ['geo_zone_id' => $geo_zone['id']]) ?>"><?= $geo_zone['name'] ?></a></td>
					<td class="text-center"><?= $geo_zone['num_zones'] ?></td>
					<td class="text-end"><a class="btn btn-default btn-sm" href="<?= document::href_ilink(__APP__.'/geo_zones/edit_geo_zone', ['geo_zone_id' => $geo_zone['id']]) ?>" title="<?= t('title_edit', 'Edit') ?>"><?= f::draw_fonticon('edit') ?></a></td>
				</tr>
				<?php } ?>
			</tbody>

			<tfoot>
				<tr>
					<td colspan="99">
						<?= t('title_geo_zones', 'Geo Zones') ?>: <?= f::format_number($num_rows) ?>
					</td>
				</tr>
			</tfoot>
		</table>

		<div class="card-body">
			<fieldset id="actions">

				<legend>
					<?= t('text_with_selected', 'With selected') ?>:
				</legend>

				<?= f::form_button('clone', t('title_clone', 'Clone'), 'submit', '', 'icon-copy') ?>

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