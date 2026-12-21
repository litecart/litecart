<?php

	administrator::require_login();

	document::$title[] = t('title_translations', 'Translations');

	breadcrumbs::add(t('title_localization', 'Localization'));
	breadcrumbs::add(t('title_translations', 'Translations'), document::ilink());

	try {

		if (empty($_GET['page']) || !is_numeric($_GET['page']) || $_GET['page'] < 1) {
			$_GET['page'] = 1;
		}

		if (empty($_GET['languages'])) {
			$all_languages = array_column(language::$languages, 'code');
			$defined_languages = [settings::get('store_language_code'), language::$selected['code'], settings::get('default_language_code')];
			$_GET['languages'] = array_slice(array_unique(array_merge($defined_languages, $all_languages)), 0, 2);
		}

		// A single language code may arrive as a scalar, the rest of the page expects a list
		if (!is_array($_GET['languages'])) {
			$_GET['languages'] = [$_GET['languages']];
		}

		// A single collection code may arrive as a scalar, the rest of the page expects a list
		if (!empty($_GET['collections']) && !is_array($_GET['collections'])) {
			$_GET['collections'] = [$_GET['collections']];
		}

		// Validate requested language codes before they are used in SQL identifier contexts.
		$allowed_language_codes = array_keys(language::$languages);

		foreach ($_GET['languages'] as $_lang_code) {
			if (!is_string($_lang_code)) {
				throw new Exception('Invalid language code provided');
			}
			try {
				database::identifier($_lang_code, $allowed_language_codes);
			} catch (InvalidArgumentException $e) {
				throw new Exception('Invalid language code provided');
			}
		}

		$collections = include stream_app::resolve('app://backend/apps/localization/translations/collections.inc.php');

	} catch (Exception $e) {
		notices::add('errors', $e->getMessage());
		return;
	}

	// Map each entity to its collection, ignoring collections without translatable columns
	$collections_by_entity = [];
	foreach ($collections as $collection) {
		if (empty($collection['translatable'])) continue;
		$collections_by_entity[$collection['entity']] ??= $collection;
	}

	if (isset($_POST['save'])) {
		try {

			if (empty($_POST['translations'])) {
				throw new Exception('No translations to save');
			}

			foreach ($_POST['translations'] as $translation) {

				$entity = $translation['entity'] ?? '';

				if (empty($collections_by_entity[$entity])) {
					throw new Exception('Unsupported entity ('. $entity .')');
				}

				$collection = $collections_by_entity[$entity];

				if ($entity == 'translation') {
					foreach ($_GET['languages'] as $language_code) {
						database::query(
							"update ". DB_PREFIX ."translations
							set `text` = json_set(coalesce(`text`, '{}'), '$.". database::input($language_code) ."', '". database::input($translation['text_'.$language_code], !empty($translation['html'])) ."')
							where code = '". database::input($translation['code']) ."'
							limit 1;"
						);
					}

					database::query(
						"update ". DB_PREFIX ."translations
						set html = ". (!empty($translation['html']) ? 1 : 0) ."
						where code = '". database::input($translation['code']) ."'
						limit 1;"
					);

				} else {

					if (!preg_match('#^\[([a-z_]+):(\d+)\](.*)$#', $translation['code'] ?? '', $matches)) {
						throw new Exception('Could not decode entity, id, and column from code');
					}

					$id = $matches[2];
					$column = $matches[3];

					try {
						$column = database::identifier($column, $collection['translatable']);
					} catch (InvalidArgumentException $e) {
						throw new Exception('Unsupported column ('. $column .')');
					}

					foreach ($_GET['languages'] as $language_code) {
						database::query(
							"update `". DB_PREFIX . database::input($collection['id']) ."`
							set `". $column ."` = json_set(`". $column ."`, '$.". database::input($language_code) ."', '". database::input($translation['text_'.$language_code], !empty($translation['html'])) ."')
							where id = '". database::input($id) ."'
							limit 1;"
						);
					}
				}
			}

			notices::add('success', t('title_changes_saved', 'Changes saved'));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['delete'])) {
		try {

			if (empty($_POST['translations'])) {
				throw new Exception('No translations to delete');
			}

			foreach ($_POST['translations'] as $translation) {

				if (empty($translation['checked'])) continue;

				if ($translation['entity'] != 'translation') {
					throw new Exception('Cannot delete entity information');
				}

				database::query(
					"delete from ". DB_PREFIX ."translations
					where code = '". database::input($translation['code']) ."'
					limit 1;"
				);
			}

			notices::add('success', t('title_changes_saved', 'Changes saved'));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	// Union select tables

	$sql_union = [];

	if (empty($_GET['collections']) || in_array('modules', $_GET['collections'])) {
		$sql_union[] = (
			"select 'translation' as entity, frontend, backend, code, updated_at, html,
				". implode(", ", f::array_each($_GET['languages'], fn($language_code) => "json_unquote(coalesce(json_value(`text`, '$.". database::input($language_code) ."'), '')) as `text_". database::identifier($language_code) ."`")) ."
			from ". DB_PREFIX ."translations
			where code regexp '^(cm|job|om|ot|pm|sm)_'"
		);
	}

	if (empty($_GET['collections']) || in_array('translations', $_GET['collections'])) {
		$sql_union[] = (
			"select 'translation' as entity, frontend, backend, code, updated_at, html,
				". implode(", ", f::array_each($_GET['languages'], fn($language_code) => "json_unquote(coalesce(json_value(`text`, '$.". database::input($language_code) ."'), '')) as `text_". database::identifier($language_code) ."`")) ."
			from ". DB_PREFIX ."translations
			where code not regexp '^(settings_group:|settings_key:|cm|job|om|ot|pm|sm)_'"
		);
	}

	if (empty($_GET['collections']) || in_array('settings_groups', $_GET['collections'])) {
		$sql_union[] = (
			"select 'translation' as entity, frontend, backend, code, updated_at, html,
				". implode(", ", f::array_each($_GET['languages'], fn($language_code) => "json_unquote(coalesce(json_value(`text`, '$.". database::input($language_code) ."'), '')) as `text_". database::identifier($language_code) ."`")) ."
			from ". DB_PREFIX ."translations
			where code regexp '^settings_group:'"
		);
	}

	if (empty($_GET['collections']) || in_array('settings', $_GET['collections'])) {
		$sql_union[] = (
			"select 'translation' as entity, frontend, backend, code, updated_at, html,
				". implode(", ", f::array_each($_GET['languages'], fn($language_code) => "json_unquote(coalesce(json_value(`text`, '$.". database::input($language_code) ."'), '')) as `text_". database::identifier($language_code) ."`")) ."
			from ". DB_PREFIX ."translations
			where code regexp '^settings_key:'"
		);
	}

	$union_select = function($id, $entity, $column) {
		return (
			"select '$entity' as entity, '1' as frontend, '1' as backend, concat('[". database::input($entity) ."', ':', id, ']". database::input($column) ."') as code, '' as updated_at,
				coalesce(". implode(', ', f::array_each($_GET['languages'], fn($language_code) => "if(json_value(`". database::input($column) ."`, '$.". database::input($language_code) ."') regexp '<', 1, null)")) .", 0) as html,
				". implode(', ', f::array_each($_GET['languages'], fn($language_code) => "json_value(`". $column ."`, '$.". database::input($language_code) ."') as `text_". database::identifier($language_code) ."`")) ."
			from ". DB_PREFIX . database::input($id)
		);
	};

	foreach ($collections as $collection) {
		if (empty($collection['translatable'])) continue;
		if ($collection['id'] == 'translations') continue; // Listed by code in its own branch above
		if (empty($_GET['collections']) || in_array($collection['id'], $_GET['collections'])) {
			foreach ($collection['translatable'] as $column) {
				$sql_union[] = $union_select($collection['id'], $collection['entity'], $column);
			}
		}
	}

	// Table Rows

	$translations = database::prepare(
		"select * from (
			". implode(PHP_EOL . PHP_EOL . "union ", $sql_union) ."
		) x
		where x.code != ''
		". ((!empty($_GET['endpoint']) && $_GET['endpoint'] == 'frontend') ? "and frontend = 1" : "") ."
		". ((!empty($_GET['endpoint']) && $_GET['endpoint'] == 'backend') ? "and backend = 1" : "") ."
		". (!empty($_GET['untranslated']) ? "and (". implode(" or ", f::array_each($_GET['languages'], fn($language_code) => "coalesce(json_unquote(json_value(`text`, '$.". database::input($language_code) ."')), '') = ''")) .")" : "") ."
		". (!empty($_GET['query']) ? "and (code like '%". addcslashes(database::input($_GET['query']), '%_') ."%' or ". implode(' or ', f::array_each($_GET['languages'], fn($language_code) => "`text_". database::identifier($language_code) ."` like '%". addcslashes(database::input($_GET['query']), '%_') ."%'")) .")" : "") ."
		order by x.updated_at desc;"
	)->fetch_page(null, null, $_GET['page'], settings::get('data_table_rows_per_page'), $num_rows, $num_pages);

	// Reinsert post data
	if (!$_POST) {
		$_POST['translations'] = $translations;
	}

	$language_options = array_column(language::$languages, 'name', 'code');

	$collection_options = array_column($collections, 'name', 'id');

	$endpoint_options = [
		['frontend', t('title_frontend', 'Frontend')],
		['backend', t('title_backend', 'Backend')],
	];

?>
<style>
#tokens .token {
	padding: .5em 1em;
	border-radius: var(--border-radius);
}
#tokens .token[data-name^="endpoint"] {
	background: #d6d4b4;
}
#tokens .token[data-name^="collections"] {
	background: #bcd6bc;
}
#tokens .token[data-name^="languages"] {
	background: #c2d3e3;
}
#tokens .token[data-name^="untranslated"] {
	background: #ddd;
}
#tokens .token + .token {
	margin-left: .5em;
}
#tokens .token .remove {
	margin-left: 1em;
	color: inherit;
}
</style>

<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= t('title_translations', 'Translations') ?>
		</div>
	</header>

	<?= f::form_begin('filter_form', 'get') ?>

		<div class="card-filter">

			<?= f::form_dropdown('collections[]', $collection_options, true) ?>

			<div class="expandable">
				<?= f::form_input_search('query', true, ['placeholder' => t('text_search_phrase_or_keyword', 'Search phrase or keyword')]) ?>
			</div>

			<?= f::form_dropdown('languages[]', $language_options, true) ?>

			<?= f::form_dropdown('endpoint[]', $endpoint_options, true) ?>

			<div class="dropdown" data-placeholder="-- <?= t('title_filters', 'Filters') ?> --">

				<div class="form-select" data-toggle="dropdown">
					-- <?= t('title_filters', 'Filters') ?> --
				</div>

				<ul class="dropdown-menu">
					<li class="dropdown-item">
						<label>
							<?= f::form_checkbox('untranslated', '1', true) ?>
							<?= t('text_untranslated_only', 'Untranslated only') ?>
						</label>
					</li>
				</ul>
			</div>

			<div>
				<?= f::form_button('filter', t('title_search', 'Search'), 'submit') ?>
			</div>
		</div>

	<?= f::form_end() ?>

	<div class="card-body">
		<div id="tokens"></div>
	</div>

	<?= f::form_begin('translations_form', 'post') ?>

		<table class="table data-table">
			<thead>
				<tr>
					<th class="text-center" style="width: 50px;"><?= f::draw_fonticon('icon-square-check', 'data-toggle="checkbox-toggle"') ?></th>
					<th data-sort="id"><?= t('title_code', 'code') ?></th>
					<?php foreach ($_GET['languages'] as $language_code) { ?><th><?= language::$languages[$language_code]['name'] ?></th><?php } ?>
				</tr>
			</thead>

			<tbody>
				<?php foreach ($translations as $key => $translation) { ?>
				<tr>
					<td>
						<?= f::form_checkbox('translations['.$key.'][checked]', $translation['code'], true, preg_match('#^\[#', $translation['code']) ? 'disabled' : '') ?>
						<?= f::form_input_hidden('translations['.$key.'][entity]', true) ?>
						<?= f::form_input_hidden('translations['.$key.'][code]', true) ?>
					</td>
					<td>
						<pre><?= f::escape_html($translation['code']) ?></pre>
						<small style="color: #999;"><?= f::form_checkbox('translations['.$key.'][html]', ['1', t('text_html_enabled', 'HTML enabled')], true) ?></small>
					</td>
					<?php foreach ($_GET['languages'] as $language_code) { ?>
					<td><?= f::form_textarea('translations['.$key.'][text_'. $language_code .']', true) ?></td>
					<?php } ?>
				</tr>
				<?php } ?>
			</tbody>

			<tfoot>
				<tr>
					<td colspan="99">
						<?= t('title_translations', 'Translations') ?>: <?= $num_rows ?>
					</td>
				</tr>
			</tfoot>
		</table>

		<div class="card-body">
			<fieldset id="actions" disabled>

				<legend>
					<?= t('text_with_selected', 'With selected') ?>:
				</legend>

				<?= f::form_button_predefined('delete') ?>

			</fieldset>
		</div>

		<div class="card-action">
			<?= f::form_button('translate', f::draw_fonticon('icon-language') .' '. t('title_translate_missing', 'Translate Missing'), 'button') ?>
			<?= f::form_button('translator_tool', t('title_translator_tool', 'Translator Tool'), 'button', ['class' => 'btn btn-default translator-tool', 'data-toggle' => 'lightbox', 'data-target' => '#translator-tool', 'data-width' => '980px']) ?>
			<?= f::form_button_predefined('save') ?>
		</div>

	<?= f::form_end() ?>

	<?php if ($num_pages > 1) { ?>
	<footer class="card-footer">
		<?= f::draw_pagination($num_pages) ?>
	</footer>
	<?php } ?>
</article>

<div id="translator-tool" style="display: none;">
	<h2><?= t('title_translator_tool', 'Translator Tool') ?></h2>

	<div class="grid">
		<div class="col-md-6">
			<label class="form-group">
				<div class="form-label"><?= t('title_from_language', 'From Language') ?></div>
				<?= f::form_select('from_language_code', $language_options, $_GET['languages'][0]) ?>
			</label>

			<label class="form-group">
				<div class="form-label"><?= t('title_to_language', 'To Language') ?></div>
				<?= f::form_select('to_language_code', $language_options) ?>
			</label>

			<label class="form-group">
				<div class="form-label"><?= t('text_copy_below_to_translation_service', 'Copy below to translation service') ?></div>
				<textarea class="form-input" name="source" style="height: 320px;" readonly></textarea>
			</label>

			<div class="btn-group btn-block">

				<a class="btn btn-default" href="https://translate.google.com" target="_blank">
					<?= f::draw_fonticon('icon-square-out') ?> Google Translate
				</a>

				<a class="btn btn-default" href="https://www.bing.com/translator" target="_blank">
					<?= f::draw_fonticon('icon-square-out') ?> Bing Translate
				</a>

			</div>
		</div>

		<div class="col-md-6">
			<label class="form-group">
				<div class="form-label"><?= t('text_paste_your_translated_result_below', 'Paste your translated result below') ?></div>
				<textarea class="form-input" name="result" style="height: 455px;"></textarea>
			</label>

			<div>
				<button type="button" class="btn btn-primary" name="prefill_fields"><?= t('title_prefill_fields', 'Prefill Fields') ?></button>
			</div>
		</div>
	</div>
</div>

<script>
	$('form[name="filter_form"]').on('input', ':input', function() {
		$('#tokens').html('');

		$.each($('form[name="filter_form"] input[type="checkbox"]:checked, form[name="filter_form"] input[type="radio"]:checked'), function(i, $el) {
			$el = $(this);
			if (!$el.val()) return;

			var $token = $('<span class="token"></span>');

			$token.attr('data-name', $el.attr('name'))
				.attr('data-value', $el.val())
				.text($el.next('.title').text())
				.append('<a href="#" class="remove">×</a></span>');

			$('#tokens').append($token);
		});
	});

	$('form[name="filter_form"]').on('change', ':input', function() {
		$('form[name="filter_form"]').submit();
	});

	$('form[name="filter_form"] :input').first().trigger('input');

	$('#tokens').on('click', '.remove', function(e) {

		e.preventDefault();
		var $token = $(this).closest('.token');

		switch ($(':input[name="'+ $token.data('name') +'"]').attr('type')) {

			case 'radio':
			case 'checkbox':
				$(':input[name="'+ $token.data('name') +'"][value="'+ $token.data('value') +'"]').prop('checked', false).trigger('input');
				break;

			case 'text':
			case 'search':
				$(':input[name="'+ $token.data('name') +'"]').val('').trigger('input');
				break;
		}

		$('form[name="filter_form"]').submit();
	});

	$('textarea[name^="translations"]').on('input', function() {
		$(this).height('auto').height($(this).prop('scrollHeight') + 'px');
	}).trigger('input');

	$('button[name="translate"]').on('click', function(e){
		e.preventDefault();

		if (!$('textarea[name$="[en]"]').length) {
			alert('Need english source for translating');
			return;
		}

		var translationsQueue = [];

		$('textarea[name~="translations\[\d+\]\[text_[a-z]{2}\]"]').each(function(){
			if ($(this).val() == '') {

				let $textarea = $(this),
					language_code = $textarea.attr('name').match(/text_([a-z]{2})/)[1];
					text = $textarea.closest('tr').find('textarea[name$="[en]"]').val();

				if (translationsQueue[language_code] === undefined) {
					translationsQueue[language_code] = [];
				}

				translationsQueue[language_code].push(text);
			}
		});

		if (translationsQueue.length == 0) {
			alert('Nothing to translate');
			return;
		}

		$.each(translationsQueue, function(language_code, texts){
			$.ajax({
				url: '<?= document::href_ilink(__APP__.'translate.json') ?>',
				type: 'post',
				dataType: 'json',
				data: {
					from: 'en',
					to: language_code,
					text: texts,
				},
				beforeSend: function(){
					$('textarea[name^="translations\[\d+\]\[text_' + language_code + '\]"]').css('border', '1px dashed #f00');
				},
				success: function(result){

					if (result.error) {
						console.log(result.error);
						return;
					}

					$('textarea[name^="translations\[\d+\]\[text_' + language_code + '\]"]').each(function(i){
						$(this).val(data[i]).trigger('input').css('border', '1px solid #f00;');
					});
				},
				error: function(jqXHR, textStatus, errorThrown){
					console.log(textStatus, errorThrown);
				},
			});
		});
	});

	// Translator Tool

	$('.data-table :checkbox').on('change', function() {
		$('#actions').prop('disabled', !$('.data-table :checked').length);
	}).first().trigger('change');

	$('#translator-tool select').on('change', function(e) {

		var $modal = $(this).closest('.litebox'),
			from_language_code = $modal.find('select[name="from_language_code"]').val(),
			to_language_code = $modal.find('select[name="to_language_code"]').val(),
			translations = [];

		if (!from_language_code || !to_language_code) return;

		$.each($(':input[name^="translations"][name$="[text_'+ from_language_code +']"]'), function(i) {
			var source = $(this).val(),
				translation = $(this).closest('tr').find(':input[name^="translations"][name$="[text_'+ to_language_code +']"]').val();

			if (source && !translation) {
				translations.push('['+ i +'] = ' + source);
			}
		});

		translations = translations.join('\n');

		$modal.find(':input[name="source"]').val(translations).select();
	});

	$('#translator-tool :input[name="source"]').on('focus', function(e) {
		$(this).select();
	});

	$('#translator-tool button[name="prefill_fields"]').on('click', function() {
		var $modal = $(this).closest('.litebox'),
			translated = $modal.find(':input[name="result"]').val().trim();

		translated = translated.split(/\n(?=\[\d+\])/);

		if ($modal.find('select[name="to_language_code"]').val() == '') {
			alert('You must specify which language you are translating');
			return false;
		}

		$.each(translated, function(i) {

			var matches = translated[i].trim().match(/^\[(\d+)\] = (.*)$/),
				index = matches[1],
				translation = matches[2].trim();

			$(':input[name$="[text_'+ $modal.find('select[name="to_language_code"]').val() +']"]:eq('+ index +')').val(translation).css('border', '1px solid #f00');
		});

		$.litebox.close();
	});
</script>