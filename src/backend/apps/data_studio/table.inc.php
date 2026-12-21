<?php

	administrator::require_login();

	if (empty($_GET['page']) || !is_numeric($_GET['page']) || $_GET['page'] < 1) {
		$_GET['page'] = 1;
	}

	$tables = database::query(
		"show table status;"
	)->fetch_all('Name');

	if (empty($_GET['name'])) {
		$_GET['name'] = f::array_first($tables);
	}

	if (!in_array($_GET['name'], $tables)) {
		notices::add('errors', t('error_table_not_found', 'Table not found'));
		return;
	}

	document::$title[] = $_GET['name'];

	breadcrumbs::add(t('title_tables', 'Tables'), document::ilink(__APP__.'/tables'));
	breadcrumbs::add($_GET['name']);

	$columns = database::query(
		"show full columns from `". database::input($_GET['name']) ."`;"
	)->fetch_all(function($column) {
		return [
			'name' => $column['Field'],
			'type' => $column['Type'],
			'length' => preg_match('#\((.*?)\)#', $column['Type'], $matches) ? $matches[1] : '',
			'null' => preg_match('#^yes$#i', $column['Null']) ? true : false,
			'unsigned' => preg_match('#^unsigned$#i', $column['Type']) ? true : false,
			'zerofill' => preg_match('#^zerofill$#i', $column['Type']) ? true : false,
			'primary' => preg_match('#^pri$#i', $column['Key']) ? true : false,
			'key' => $column['Key'],
			'default' => $column['Default'],
			'auto_increment' => preg_match('#auto_increment#i', $column['Extra']) ? true : false,
			'collation' => $column['Collation'],
			'comment' => $column['Comment'],
		];
	});

	$primary_column = null;
	foreach ($columns as $column) {
		if ($column['primary']) {
			$primary_column = $column['name'];
			break;
		}
	}

	if (isset($_POST['delete'])) {

		try {

			if (empty($_POST['rows']) || !is_array($_POST['rows'])) {
				throw new Exception(t('error_must_select_rows', 'You must select rows'));
			}

			foreach ($_POST['rows'] as $pkv) {
				database::query(
					"delete from `". database::input($_GET['name']) ."`
					where `". database::input($primary_column) ."` = '". database::input($pkv) ."'
					limit 1;"
				);
			}

			notices::add('notices', strtr(t('notice_n_rows_deleted', '{n} rows deleted'), ['{n}' => count($_POST['rows'])]));

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (empty($_POST['query'])) {
		$_POST['query'] = "select * from `". database::input($_GET['name']) ."`;";
	}

	// Table Rows
	if (preg_match('#^\s*(SELECT|SHOW|EXPLAIN|DESCRIBE|WITH)\b#i', $_POST['query'])) {
		$rows = database::query($_POST['query'])
			->fetch_page(null, null, $_GET['page'], null, $num_rows, $num_pages);
	} else {
		database::query($_POST['query']);
		$rows = [];
		$num_rows = 0;
		$num_pages = 0;
	}

	$affected_rows = database::affected_rows();
	if (preg_match('#^\s*(INSERT|UPDATE|DELETE|ALTER) #i', $_POST['query'])) {
		notices::add('notices', strtr(t('notice_n_rows_affected', '{n} rows affected'), ['{n}' => $affected_rows]));
	}

	$table_options = f::array_each($tables, fn($table) => [$table, $table]);

/*
	$operator_options = [
		['='], ['!='], ['<'], ['<='], ['>'], ['>='],
		['LIKE'], ['NOT LIKE'], ['IN'], ['NOT IN'], ['FIND_IN_SET'], ['NOT FIND_IN_SET'],
		['IS NULL'], ['IS NOT NULL'], ['REGEXP'], ['NOT REGEXP'],
	];
*/

?>
<style>
.nav-pills .nav-link {
	padding: .25em .5em !important;
}

.card .columns {
	columns: 3;
	column-rule: 1px solid var(--default-border-color);
	column-gap: 2em;
}

.card table td {
	overflow-x: hidden;
	text-overflow: ellipsis;
	max-width: 250px;
}

.card table em {
	opacity: .5;
}

textarea[name="query"] {
	font-family: monospace;
}

.card table tr td:not(:first-child, :last-child) {
	border-inline-start: 1px solid var(--table-border-color);
}
</style>

<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= t('title_table_data', 'Table Data') ?>
		</div>
	</header>

	<div class="card-action">
		<ul class="list-inline">
			<li><a class="btn btn-default" href="<?= document::href_ilink(__APP__.'/edit_table', ['name' => $_GET['name']]) ?>"><?= f::draw_fonticon('edit') ?> <?= t('title_edit_table_structure', 'Edit Table Structure') ?></a></li>
			<li><a class="btn btn-default" href="<?= document::href_ilink(__APP__.'/edit_row', ['table' => $_GET['name']]) ?>"><?= f::draw_fonticon('create') ?> <?= t('title_create_new_row', 'Create New Row') ?></a></li>
		</ul>
	</div>

	<?= f::form_begin('data_form', 'post') ?>

		<div class="card-body">

			<div class="row">
				<div class="col-md-5">

					<label class="form-group">
						<div class="form-label"><?= t('title_select_table', 'Select Table') ?></div>
						<?= f::form_select('table', $table_options, $_GET['name']) ?>
					</label>

					<div style="max-width: 100vw;">

						<label class="form-group">
							<div class="form-label"><?= t('title_query', 'Query') ?></div>
						<?= f::form_textarea('query', true, ['style' => 'min-height: 100px;', 'spellcheck' => 'false']) ?>
						</label>

						<div class="form-group">
							<?= f::form_button('run', t('title_run_query', 'Run Query'), 'submit', ['class' => 'btn btn-success']) ?>
							<?= f::form_button('pretty_print', t('title_pretty_print', 'Pretty Print'), 'button') ?>
						</div>

					</div>

				</div>

				<?php if (!empty($columns)) { ?>
				<div class="col-md-7">
					<fieldset id="toggle-columns">
						<legend><?= t('title_toggle_columns', 'Toggle Columns') ?></legend>
						<div class="columns">
						<?php foreach (array_slice($columns, 0, 10) as $column) echo f::form_checkbox('columns[]', [$column['name'], $column['name']], !empty($_POST['columns']) ? true : $column); ?>
						<?php foreach (array_slice($columns, 10) as $column) echo f::form_checkbox('columns[]', [$column['name'], $column['name']], true); ?>
						</div>
					</fieldset>
				</div>
				<?php } ?>
			</div>

		</div>

		<?php if (!empty($rows)) { ?>
		<div style="overflow-x: auto;">
			<table class="table table-striped table-hover table-sortable data-table">
				<thead>
					<tr>
						<th class="text-center"><?= f::draw_fonticon('icon-square-check', 'data-toggle="checkbox-toggle"') ?></th>
						<?php foreach ($columns as $column) {?>
						<th data-name="<?= f::escape_attr($column['name']) ?>" data-type="<?= f::escape_attr($column['type']) ?>" data-length="<?= f::escape_attr($column['length']) ?>" data-nullable="<?= f::escape_attr($column['null']) ?>" data-unsigned="<?= f::escape_attr($column['unsigned']) ?>" data-zerofill="<?= f::escape_attr($column['zerofill']) ?>" data-default="<?= f::escape_attr($column['default']) ?>"><?= f::escape_html($column['name']) ?></th>
						<?php } ?>
						<th class="main"></th>
					</tr>
				</thead>

				<tbody>
					<?php foreach ($rows as $row) { ?>
					<tr data-pkv="<?= f::escape_attr($row[$primary_column]) ?>">
						<td><?= f::form_checkbox('rows[]', $row[$primary_column]) ?></td>
						<?php foreach ($row as $column => $value) { ?>
						<td data-column-name="<?= f::escape_attr($column) ?>"><?= $value !== null ? addcslashes(f::escape_html($value), "\t\r\n") : '<em>NULL</em>' ?></td>
						<?php } ?>
						<td class="text-end">
							<a class="btn btn-default btn-sm" href="<?= document::href_ilink(__APP__.'/edit_row', ['table' => $_GET['name'], $primary_column => $row[$primary_column]]) ?>" title="<?= t('title_edit', 'Edit') ?>">
								<?= f::draw_fonticon('edit') ?>
							</a>
						</td>
					</tr>
					<?php } ?>
				</tbody>

				<tfoot>
					<td colspan="<?= count($columns) + 2 ?>">
						<?= t('title_rows', 'Rows') ?>: <?= f::format_number($num_rows) ?>
					</td>
				</tfoot>
			</table>
		</div>
		<?php } ?>

		<?php if ($rows && in_array($primary_column, array_column($columns, 'name'))) { ?>
		<div class="card-body">
			<fieldset id="actions">
				<legend><?= t('text_with_selected', 'With selected') ?></legend>

				<ul class="list-inline">
					<li><?= f::form_button_predefined('delete', ['data-toggle' => 'confirm', 'data-confirm' => t('text_are_you_sure', 'Are you sure?')]) ?></li>
				</ul>
			</fieldset>
		</div>
		<?php } ?>

	<?= f::form_end() ?>

	<?php if ($num_pages > 1) { ?>
	<footer class="card-footer">
		<?= f::draw_pagination($num_pages) ?>
	</footer>
	<?php } ?>
</article>

<script>
	$('select[name="table"]').on('change', function() {
		window.location.href = '<?= document::ilink(__APP__.'/table') ?>' + '?name=' + encodeURIComponent(this.value);
	});

	// Textarea auto-resize that respects CSS max-height
	const autosizeTextarea = function(el) {
		el.style.height = 'auto';
		const scrollH = el.scrollHeight;
		const cs = window.getComputedStyle(el);
		const maxH = cs.maxHeight === 'none' ? NaN : parseFloat(cs.maxHeight);
		if (Number.isNaN(maxH)) {
			el.style.height = scrollH + 'px';
			el.style.overflowY = 'hidden';
		} else {
			if (scrollH > maxH) {
				el.style.height = maxH + 'px';
				el.style.overflowY = 'auto';
			} else {
				el.style.height = scrollH + 'px';
				el.style.overflowY = 'hidden';
			}
		}
	};

	$('textarea[name="query"]').each(function() {
		autosizeTextarea(this);
	}).on('input', function(e) {
		autosizeTextarea(this);
	});

	// Toggle columns based on checkboxes in #toggle-columns
	const $toggles = $('#toggle-columns :input[type="checkbox"]');
	$toggles.on('change', function() {
		// Determine checkbox index among toggles
		const idx = $toggles.index(this) + 1; // +1 because first table column is the selection checkbox
		const show = $(this).is(':checked');
		// Header
		$('.data-table thead tr th').eq(idx).toggle(show);
		// Body cells
		$('.data-table tbody tr').each(function(){
			$(this).find('td').eq(idx).toggle(show);
		});
	});

	// Initialize columns: enable as many as fit in the wrapper without causing horizontal scroll
	(function initFitColumns(){
		const $table = $('.data-table');
		if (!$table.length) return;
		const $ths = $table.find('thead tr th');
		const wrapperWidth = $table.parent().width();
		// Always include first (selection) and last (actions) columns
		let total = 0;
		const firstCol = $ths.eq(0).outerWidth(true) || 0;
		const lastCol = $ths.eq($ths.length - 1).outerWidth(true) || 0;
		total += firstCol + lastCol;
		// iterate middle columns (these map to toggles)
		for (let i = 1; i < $ths.length - 1; i++) {
			const colWidth = $ths.eq(i).outerWidth(true) || 0;
			const toggleIndex = i - 1; // toggles correspond to th index-1
			if (total + colWidth <= wrapperWidth) {
				// enable this column
				$toggles.eq(toggleIndex).prop('checked', true).trigger('change');
				total += colWidth;
			} else {
				// disable remaining columns
				$toggles.eq(toggleIndex).prop('checked', false).trigger('change');
			}
		}
	})();

	$('.data-table :checkbox').on('change', function() {
		$('#actions').prop('disabled', !$('.data-table :checked').length);
	}).first().trigger('change'); // Initial state

	$('button[name="pretty_print"]').on('click', function() {
		$.post('<?= document::ilink(__APP__.'/pretty_print') ?>', {
			'csrf_token': '<?= security::csrf_token() ?>',
			'query': $('form[name="query_form"] textarea[name="query"]').val(),
		}).then(function(response){
			$('form[name="query_form"] textarea[name="query"]').val(response);
		});
	});

	// Inline edit on double-click using header data-* metadata for input selection
	$('.data-table').on('dblclick', 'tbody tr td[data-column-name]', function(e) {
		const $td = $(this);
		const $tr = $td.closest('tr');
		const pkv = $tr.attr('data-pkv') || $tr.data('pkv') || $tr.attr('data-pk') || $tr.data('pk');

		if (typeof pkv === 'undefined') return;

		// Prevent multiple editors
		if ($td.find('input, textarea, select').length) return;

		const isNullValue = !!$td.find('em').length && $td.text().trim() === 'NULL';
		const original = isNullValue ? null : $td.text().trim();
		const colIndex = $td.index();
		const $th = $('.data-table thead tr th').eq(colIndex);
		const column = $th.data('name') || $td.data('column-name');
		const type = ($th.data('type') || '').toString().toLowerCase();
		const nullable = !!$th.data('nullable');
		const unsigned = !!$th.data('unsigned');
		const zerofill = !!$th.data('zerofill');
		const length = parseInt($th.data('length')) || 0;

		if (!column) return;

		// Choose input element based on type (switch for clarity)
		let $input;
		switch (true) {
/*
			case /tinyint\(1\)/i.test(type):
				$input = $('<input type="checkbox">').addClass('form-check-input');
				$input.prop('checked', original === '1' || (original && original.toLowerCase() === 'true'));
				break;
*/

			case /int|tinyint|smallint|mediumint|bigint/i.test(type):
				$input = $('<input class="form-input" type="number">');
				if (unsigned) $input.attr('min', 0);
				$input.val(original ? original.replace(/[^0-9\-]/g, '') : '');
				break;

			case /decimal|float|double/i.test(type):
				$input = $('<input class="form-input" type="number">').attr('step', 'any');
				if (unsigned) $input.attr('min', 0);
				$input.val(original ? original.replace(/[^0-9\.\-]/g, '') : '');
				break;

			case /text|blob/i.test(type):
				$input = $('<textarea class="form-input">');
				$input.val(original);
				break;

			case /timestamp/i.test(type):
				$input = $('<input class="form-input" type="datetime-local">');
				if (original && original !== '0') {
					const dt = new Date(original.replace(' ', 'T') + 'Z');
					if (!isNaN(dt.getTime())) {
						// Format as YYYY-MM-DDTHH:mm for datetime-local input
						const local = new Date(dt.getTime() - dt.getTimezoneOffset() * 60000);
						$input.val(local.toISOString().slice(0, 16));
					}
				}
				break;

			default:
				if (length > 200) {
					$input = $('<textarea class="form-input">');
					$input.val(original);
				} else {
					$input = $('<input class="form-input" type="text">');
					$input.val(original);
				}
		}

		const nullRestore = isNullValue ? '<em>NULL</em>' : null;
		let cancelled = false;

		const finalize = function(displayVal, fallback) {
			if (displayVal !== null && displayVal !== undefined) $td.html(displayVal);
			else if (nullRestore) $td.html(nullRestore);
			else $td.text(fallback || '');
		};

		const save = function() {
			if (cancelled) return;
			let sendVal;
			const $nullCheck = $td.find('.null-toggle');
			if ($nullCheck.length && !$nullCheck.prop('checked')) {
				sendVal = '';
			} else if ($input.is(':checkbox')) {
				sendVal = $input.prop('checked') ? '1' : '0';
			} else {
				sendVal = $input.val();
			}

			// Skip POST if value hasn't changed
			if ((original === null && sendVal === '') || (original !== null && sendVal === original)) {
				finalize(null, original);
				return;
			}

			$.post('<?= document::ilink(__APP__.'/edit_cell') ?>', {
				'csrf_token': '<?= security::csrf_token() ?>',
				'table': '<?= f::escape_attr($_GET['name'] ?? '') ?>',
				'primary_column': '<?= f::escape_attr($primary_column) ?>',
				'pkv': pkv,
				'column': column,
				'value': sendVal,
				}).done(function(result) {

				if (result.success) {
					finalize(result.value, original);
				} else {
					alert(result.error || 'Update failed');
					finalize(null, original);
				}

			}).fail(function() {
				alert('Request failed');
				finalize(null, original);
			});
		};

		if (nullable) {
			const $nullCheck = $('<input type="checkbox" class="null-toggle">').attr('title', 'Uncheck to set NULL');
			$nullCheck.prop('checked', !isNullValue);
			if (isNullValue) {
				$input.prop('disabled', true).attr('placeholder', 'NULL').val('');
			}
			$nullCheck.on('change', function() {
				const hasValue = $(this).prop('checked');
				$input.prop('disabled', !hasValue);
				if (hasValue) $input.focus();
			});
			const $wrapper = $('<span class="null-cell-editor">').css({display: 'inline-flex', gap: '4px', alignItems: 'center'});
			$wrapper.on('focusout', function(e) {
				if (!$wrapper[0].contains(e.relatedTarget)) save();
			});
			$td.empty().append($wrapper.append($nullCheck).append($input));
			if (!isNullValue) $input.focus(); else $nullCheck.focus();
			$input.on('keydown', function(e) {
				if (e.key === 'Enter' && !$input.is('textarea')) {
					e.preventDefault();
					// An IME confirms the conversion candidate with Enter, so don't act while composing
					if (e.isComposing || e.keyCode === 229) return;
					$input.blur();
				}
				if (e.key === 'Escape') {
					cancelled = true;
					finalize(null, original);
				}
			});
			$nullCheck.on('keydown', function(e) {
				if (e.key === 'Escape') {
					cancelled = true;
					finalize(null, original);
				}
			});
		} else {
			$td.empty().append($input);
			// focus the input (avoid unsupported ':number' pseudo-selector)
			$input.focus();
			$input.on('blur', save).on('keydown', function(e){
				if (e.key === 'Enter' && $input.is(':text')) {
					e.preventDefault();
					// An IME confirms the conversion candidate with Enter, so don't act while composing
					if (e.isComposing || e.keyCode === 229) return;
					$input.blur();
				}
				if (e.key === 'Escape') {
					$td.text(original);
				}
			});
		}
	});
</script>
