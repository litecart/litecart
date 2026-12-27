<?php

	administrator::require_login();

	document::$title[] = t('title_edit_styling', 'Edit Styling');

	breadcrumbs::add(t('title_appearance', 'Appearance'), document::ilink(__APP__));
	breadcrumbs::add(t('title_edit_styling', 'Edit Styling'), document::ilink());

	$template = settings::get('template');
	$core_stylesheet = 'app://frontend/templates/'. $template .'/css/variables.css';
	$override_stylesheet = 'storage://templates/'. $template .'/css/variables.css';
	$colors_stylesheet = 'storage://templates/'. $template .'/css/colors.css';

	// The template file is read only, the colours are stored as an override
	$stylesheet = is_file($override_stylesheet) ? $override_stylesheet : $core_stylesheet;

	if (!is_file($stylesheet)) {
		notices::add('errors', t('error_template_missing_variables_stylesheet', 'This template does not have an editable stylesheet with variables (e.g. variables.css)'));
		return;
	}

	// Extract the custom properties of a stylesheet with the selector and the group they are declared in
	$parse_variables = function(string $css): array {

		$variables = [];
		$stack = [];
		$buffer = '';
		$groups = [];
		$length = strlen($css);

		for ($i = 0; $i < $length; $i++) {

			$char = $css[$i];

			// A comment on its own line names the group of the declarations below it
			if ($char === '/' && ($css[$i + 1] ?? '') === '*') {

				$end = strpos($css, '*/', $i + 2);
				$end = $end === false ? $length : $end + 2;

				$line_start = strrpos(substr($css, 0, $i), "\n");
				$before = $line_start === false ? substr($css, 0, $i) : substr($css, $line_start + 1, $i - $line_start - 1);
				$line_end = strpos($css, "\n", $end);
				$after = $line_end === false ? substr($css, $end) : substr($css, $end, $line_end - $end);

				if (trim($before) === '' && trim($after) === '') {
					$groups[implode(' ', $stack)] = trim(preg_replace('~\s+~', ' ', substr($css, $i + 2, $end - $i - 4)));
				}

				$i = $end - 1;
				continue;
			}

			if ($char === '{') {
				$stack[] = trim(preg_replace('~\s+~', ' ', $buffer));
				$buffer = '';
				continue;
			}

			if ($char === '}') {
				array_pop($stack);
				$buffer = '';
				continue;
			}

			if ($char === ';') {
				$declaration = trim($buffer);
				$buffer = '';
				if (preg_match('~^(--[a-zA-Z0-9_-]+)\s*:\s*(.+)$~s', $declaration, $matches)) {
					$context = implode(' ', $stack);
					$variables[] = [
						'context' => $stack,
						'group' => $groups[$context] ?? '',
						'name' => $matches[1],
						'value' => trim($matches[2]),
					];
				}
				continue;
			}

			$buffer .= $char;
		}

		return $variables;
	};

	// The hex colour of a value and the alpha channel it has, used by the colour picker
	$color_value = function(string $value): array {

		$value = trim($value);
		$alpha = null;

		if (preg_match('~^#([0-9a-f]{3,8})$~i', $value, $matches)) {

			$hex = $matches[1];
			$length = strlen($hex);

			if ($length === 3 || $length === 4) {
				$alpha = $length === 4 ? $hex[3].$hex[3] : null;
				$hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
			} elseif ($length === 8) {
				$alpha = $hex[6].$hex[7];
				$hex = substr($hex, 0, 6);
			}

			return ['hex' => '#'. $hex, 'alpha' => $alpha];
		}

		if (preg_match('~^rgba?\(([^)]*)\)$~i', $value, $matches)) {

			$parts = preg_split('~[,\s/]+~', trim($matches[1]));

			$hex = sprintf('%02x%02x%02x',
				(int)round((float)($parts[0] ?? 0)),
				(int)round((float)($parts[1] ?? 0)),
				(int)round((float)($parts[2] ?? 0))
			);

			if (isset($parts[3]) && $parts[3] !== '') {
				$alpha = str_contains($parts[3], '%') ? $parts[3] : round((float)$parts[3] * 100).'%';
			}

			return ['hex' => '#'. $hex, 'alpha' => $alpha];
		}

		if (preg_match('~^hsla?\(([^)]*)\)$~i', $value, $matches)) {

			$parts = preg_split('~[,\s/]+~', trim($matches[1]));

			$hue = fmod((float)rtrim($parts[0] ?? '0', '%'), 360) / 60;
			$saturation = (float)rtrim($parts[1] ?? '0', '%') / 100;
			$lightness = (float)rtrim($parts[2] ?? '0', '%') / 100;

			$chroma = (1 - abs(2 * $lightness - 1)) * $saturation;
			$second = $chroma * (1 - abs(fmod($hue, 2) - 1));
			$match = $lightness - $chroma / 2;

			$channels = match((int)floor($hue)) {
				0 => [$chroma, $second, 0],
				1 => [$second, $chroma, 0],
				2 => [0, $chroma, $second],
				3 => [0, $second, $chroma],
				4 => [$second, 0, $chroma],
				default => [$chroma, 0, $second],
			};

			$hex = sprintf('%02x%02x%02x', ...array_map(function($channel) use ($match) {
				return (int)round(($channel + $match) * 255);
			}, $channels));

			if (isset($parts[3]) && $parts[3] !== '') {
				$alpha = str_contains($parts[3], '%') ? $parts[3] : round((float)$parts[3] * 100).'%';
			}

			return ['hex' => '#'. $hex, 'alpha' => $alpha];
		}

		if (strcasecmp($value, 'transparent') === 0) {
			return ['hex' => '#000000', 'alpha' => null];
		}

		return ['hex' => null, 'alpha' => null];
	};

	// The name of a selector used as the key of the form fields
	$context_key = function(string $context): string {
		return trim(preg_replace('~[^a-z0-9]+~i', '-', strtolower($context)), '-');
	};

	$variables = $parse_variables(file_get_contents($stylesheet));

	// The variables of the stylesheet, grouped by the selector they are declared in
	$fields = [];
	foreach ($variables as $variable) {

		$context = implode("\n", $variable['context']);

		$fields[$context]['context'] = $variable['context'];
		$fields[$context]['variables'][$variable['name']] = $variable;
	}

	if (!$fields) {
		notices::add('errors', t('error_template_missing_variables_stylesheet', 'This template does not have an editable stylesheet with variables (e.g. variables.css)'));
		return;
	}

	// A selector that declares the dark theme
	$is_dark = function(string $selector): bool {
		return str_contains($selector, 'dark-mode') || preg_match('~prefers-color-scheme\s*:\s*dark~i', $selector);
	};

	// The light theme is the root selector, the dark theme is a selector with a dark mode
	$light_context = null;
	$dark_context = null;
	$media_fields = [];
	$other_fields = [];

	foreach ($fields as $context => $field) {

		$selector = implode(', ', $field['context']);

		if ($selector === ':root') {
			$light_context = $context;
			continue;
		}

		// The dark theme is merged into the light theme, additional dark selectors are the same theme
		if ($is_dark($selector)) {
			$dark_context ??= $context;
			continue;
		}

		// A media query variant of the root selector holds responsive values of the general variables
		if (end($field['context']) === ':root') {
			$media_fields[$context] = $field;
			continue;
		}

		$other_fields[$context] = $field;
	}

	// Without a dark theme the responsive variants keep tables of their own
	if ($dark_context === null) {
		$other_fields += $media_fields;
		$media_fields = [];
	}

	// The dark variables by name
	$dark_variables = [];

	if ($dark_context !== null) {
		foreach ($fields[$dark_context]['variables'] as $variable) {
			$dark_variables[$variable['name']] = $variable['value'];
		}
	}

	// The stored colour overrides by selector and variable name
	$stored = [];
	foreach ($parse_variables(is_file($colors_stylesheet) ? file_get_contents($colors_stylesheet) : '') as $override) {
		$stored[implode("\n", $override['context'])][$override['name']] = $override['value'];
	}

	// The variables that can be edited, the selector they belong to and the value of the stylesheet
	$editable = [];

	foreach ($fields as $context => $field) {
		foreach ($field['variables'] as $variable) {
			$editable[$context][$variable['name']] = $variable['value'];
		}
	}

	// A dark variable that is not declared in the stylesheet has no value of its own to reset to
	if ($dark_context !== null && $light_context !== null) {
		foreach ($fields[$light_context]['variables'] as $variable) {
			if (isset($editable[$dark_context][$variable['name']])) continue;
			$editable[$dark_context][$variable['name']] = '';
		}
	}

	if (isset($_POST['save'])) {

		try {

			$posted = $_POST['colors'] ?? [];

			foreach ($editable as $context => $variables) {

				$key = $context_key($context);

				foreach ($variables as $name => $base) {

					// A variable that was not submitted keeps its stored override
					if (!isset($posted[$key][$name])) continue;

					$value = trim($posted[$key][$name]);

					// An empty value or the value of the stylesheet removes the override
					if ($value === '' || $value === trim($base)) {
						unset($stored[$context][$name]);
						continue;
					}

					$stored[$context][$name] = $value;
				}
			}

			$css = [];

			foreach ($stored as $context => $variables) {

				if (!$variables) continue;

				$selectors = explode("\n", $context);
				$media = '';

				if (preg_match('~^(@media\s+.+)$~i', $selectors[0] ?? '', $matches)) {
					$media = $matches[1];
					array_shift($selectors);
				}

				$declarations = [];
				foreach ($variables as $name => $value) {
					$declarations[] = "\t". $name .': '. $value .';';
				}

				if ($media) {
					$css[] = implode("\n", array_merge([
						$media .' {',
						"\t". implode(', ', $selectors) .' {',
					], array_map(function($declaration) {
						return "\t". $declaration;
					}, $declarations), [
						"\t}",
						'}',
					]));
				} else {
					$css[] = implode("\n", array_merge([
						implode(', ', $selectors) .' {',
					], $declarations, [
						'}',
					]));
				}
			}

			if (!$css) {

				if (is_file($colors_stylesheet) && !unlink($colors_stylesheet)) {
					throw new Exception(t('error_unable_to_write_to_file', 'Unable to write to file'));
				}

			} else {

				$content = "/* LiteCart colour overrides */\n\n". implode("\n\n", $css) ."\n";

				if (!is_dir($folder = dirname($colors_stylesheet))) {
					mkdir($folder, 0755, true);
				}

				$written = file_put_contents($colors_stylesheet, $content);

				if ($written === false || $written !== strlen($content)) {
					throw new Exception(t('error_unable_to_write_to_file', 'Unable to write to file'));
				}
			}

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	// A cell with the colour picker and the value of a variable
	$value_cell = function(string $key, string $name, string $value, array $options = []) use ($color_value): string {

		$field_name = 'colors['. $key .']['. $name .']';
		$picker_name = 'picker['. $key .']['. $name .']';

		$color = $color_value($options['color'] ?? $value);

		$html = '<div style="display: flex; gap: .5em; align-items: center;">';

		if ($color['hex']) {
			$html .= f::form_input_color($picker_name, $color['hex'], [
				'data-color-target' => $field_name,
				'data-color-alpha' => $color['alpha'] ?? '',
				'style' => 'width: 46px; flex: 0 0 auto; height: 32px; padding: 2px;',
			]);
		}

		$html .= f::form_input_text($field_name, $value, [
			'data-color-source' => $picker_name,
			'autocomplete' => 'off',
			'placeholder' => $options['placeholder'] ?? '',
			'style' => 'font-family: monospace; flex: 1 1 0; min-width: 0;',
		]);

		return $html .'</div>';
	};

	// The tables of the page, the light and the dark theme in one table
	$tables = [];

	if ($light_context !== null) {

		$light_key = $context_key($light_context);
		$dark_key = $dark_context !== null ? $context_key($dark_context) : '';

		$rows = [];
		$light_names = [];

		foreach ($fields[$light_context]['variables'] as $variable) {

			$name = $variable['name'];
			$light_names[$name] = true;

			$light_value = $stored[$light_context][$name] ?? $variable['value'];
			$dark_value = $dark_context !== null ? ($stored[$dark_context][$name] ?? ($dark_variables[$name] ?? '')) : '';

			$cells = [$value_cell($light_key, $name, $light_value)];

			if ($dark_context !== null) {

				$cells[] = $value_cell($dark_key, $name, $dark_value, [
					// A dark variable that is not declared inherits the value of the light theme
					'placeholder' => $dark_variables[$name] ?? $light_value,
					'color' => $dark_variables[$name] ?? $light_value,
				]);
			}

			$rows[] = [
				'name' => $name,
				'group' => $variable['group'],
				// The filter matches the name of the variable and the values of both themes
				'search' => $name .' '. $light_value .' '. $dark_value,
				'cells' => $cells,
			];
		}

		// A dark variable without a light counterpart is listed after the merged rows
		foreach ($dark_variables as $name => $value) {

			if (isset($light_names[$name])) continue;

			$rows[] = [
				'name' => $name,
				'group' => '',
				'search' => $name .' '. $value,
				'cells' => [
					'',
					$value_cell($dark_key, $name, $stored[$dark_context][$name] ?? $value),
				],
			];
		}

		// Responsive overrides of the :root variables
		foreach ($media_fields as $context => $field) {

			foreach ($field['variables'] as $variable) {

				$name = $variable['name'];
				$value = $stored[$context][$name] ?? $variable['value'];

				$cells = [$value_cell($context_key($context), $name, $value)];

				if ($dark_context !== null) {
					$cells[] = '';
				}

				$rows[] = [
					'name' => $name,
					'group' => $field['context'][0] ?? '',
					'search' => $name .' '. $value,
					'cells' => $cells,
				];
			}
		}

		$tables[] = [
			'title' => $dark_context !== null ? t('title_themes', 'Themes') : t('title_light_theme', 'Light theme'),
			'headers' => $dark_context !== null
				? [t('title_variable', 'Variable'), t('title_light_theme', 'Light theme'), t('title_dark_theme', 'Dark theme')]
				: [t('title_variable', 'Variable'), t('title_value', 'Value')],
			'rows' => $rows,
		];
	}

	// A dark theme without a light theme gets a table of its own
	if ($light_context === null && $dark_context !== null) {
		$other_fields[$dark_context] = $fields[$dark_context];
	}

	// Any other selector keeps a table of its own
	foreach ($other_fields as $context => $field) {

		$key = $context_key($context);

		$rows = [];

		foreach ($field['variables'] as $variable) {

			$name = $variable['name'];
			$value = $stored[$context][$name] ?? $variable['value'];

			$rows[] = [
				'name' => $name,
				'group' => $variable['group'],
				'search' => $name .' '. $value,
				'cells' => [$value_cell($key, $name, $value)],
			];
		}

		$selector = implode(', ', $field['context']);

		$tables[] = [
			'title' => $is_dark($selector) ? t('title_dark_theme', 'Dark theme') : $selector,
			'headers' => [t('title_variable', 'Variable'), t('title_value', 'Value')],
			'rows' => $rows,
		];
	}

?>
<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= t('title_edit_styling', 'Edit Styling') ?>
		</div>
	</header>

	<?= f::form_begin('colors_form', 'post') ?>

		<div class="card-body">

			<div class="notices">
				<div class="notice notice-default"><?= f::draw_fonticon('icon-info') ?> <?= t('notice_colors_stored_in_storage', 'The colours are stored as an override in the storage folder. The stylesheet of the template is not modified.') ?></div>
			</div>

			<label class="form-group">
				<div class="form-label"><?= t('title_filter', 'Filter') ?></div>
				<?= f::form_input_text('colors-filter', '', ['placeholder' => t('text_filter_colors_or_value', 'Filter by variable name or value'), 'autocomplete' => 'off']) ?>
			</label>

			<?php foreach ($tables as $table) { ?>

			<h4><?= f::escape_html($table['title']) ?></h4>

		<table class="table data-table">
			<thead>
				<tr>
					<?php foreach ($table['headers'] as $index => $header) { ?>
					<th<?= $index === 0 ? ' style="width: 40%;"' : '' ?>><?= f::escape_html($header) ?></th>
					<?php } ?>
				</tr>
			</thead>

			<tbody>
			<?php $previous_group = null; ?>
			<?php foreach ($table['rows'] as $row) {

				$group = $row['group'] ?: $table['title'];
			?>
			<?php if ($group !== $previous_group) {

				$previous_group = $group;
			?>
				<?php if ($group !== $table['title']) { ?>
				<tr data-color-group="<?= f::escape_attr($group) ?>">
					<td colspan="<?= count($table['headers']) ?>"><strong><?= f::escape_html($group) ?></strong></td>
				</tr>
				<?php } ?>
			<?php } ?>
				<tr data-color-variable="<?= f::escape_attr($row['name']) ?>" data-color-search="<?= f::escape_attr($row['search']) ?>">
					<td><code><?= f::escape_html($row['name']) ?></code></td>
					<?php foreach ($row['cells'] as $cell) { ?>
					<td><?= $cell ?></td>
					<?php } ?>
				</tr>
			<?php } ?>
			</tbody>
		</table>

		<?php } ?>

		<div class="card-action">
			<?= f::form_button_predefined('save') ?>
			<?= f::form_button_predefined('cancel') ?>
		</div>
	</div>

	<?= f::form_end() ?>
</article>

<script>
	$('input[type="color"][data-color-target]').on('input change', function() {
		var hex = $(this).val();
		var alpha = $(this).attr('data-color-alpha');
		var value = hex;
		if (alpha) {
			var red = parseInt(hex.substring(1, 3), 16);
			var green = parseInt(hex.substring(3, 5), 16);
			var blue = parseInt(hex.substring(5, 7), 16);
			value = 'rgb(' + red + ' ' + green + ' ' + blue + ' / ' + alpha + ')';
		}
		$('[name="' + $(this).attr('data-color-target') + '"]').val(value);
	});

	$('input[data-color-source]').on('input change', function() {
		var value = $(this).val().trim();
		if (/^#[0-9a-f]{6}$/i.test(value)) $('[name="' + $(this).attr('data-color-source') + '"]').val(value);
	});

	// The filter field should not submit the form
	$('input[name="colors-filter"]').on('keydown', function(e) {
		if (e.key === 'Enter') e.preventDefault();
	});

	$('input[name="colors-filter"]').on('input', function() {
		var query = $(this).val().toLowerCase();
		var group = null;
		$('tr[data-color-group], tr[data-color-variable]').each(function() {
			if ($(this).attr('data-color-group') !== undefined) {
				group = $(this);
				group.hide();
			} else {
				var visible = $(this).attr('data-color-search').toLowerCase().indexOf(query) !== -1;
				$(this).toggle(visible);
				if (visible && group) group.show();
			}
		});
	});
</script>
