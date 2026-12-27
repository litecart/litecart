<?php

	$currency_options = ['' => '-- '. t('title_select', 'Select') .' --'];
	foreach ($currencies as $currency) {
		$currency_options[$currency['code']] = $currency['name'];
	}

	$language_options = ['' => '-- '. t('title_select', 'Select') .' --',];
	foreach ($languages as $language) {
		$language_options[$language['code']] = $language['name'];
	}
?>

<main id="main" class="container">
	{{notices}}

	<div class="grid">
		<div class="col-md-3">
			<div id="sidebar">
				<?php include stream_app::resolve('app://frontend/partials/box_account_links.inc.php'); ?>
			</div>
		</div>

		<div class="col-md-9">
			<div id="content">

				<article id="box-session-settings" class="card" aria-label="<?= f::escape_attr(t('title_session_settings', 'Session Settings')) ?>">
					<header class="card-header">
						<h1 class="card-title"><?= t('title_session_settings', 'Session Settings') ?></h1>
					</header>

					<div class="card-body">
						<?= f::form_begin('session_form', 'post', document::ilink(), false, ['style' => 'max-width: 640px;', 'aria-label' => f::escape_attr(t('title_session_settings', 'Session Settings'))]) ?>

							<div class="grid">

								<?php if (count($languages) > 1) { ?>
								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_language', 'Language') ?></div>
										<?= f::form_select('language_code', $language_options, language::$selected['code'], ['autocomplete' => 'language']) ?>
									</label>
								</div>
								<?php } ?>

								<?php if (count($currencies) > 1) { ?>
								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_currency', 'Currency') ?></div>
										<?= f::form_select('currency_code', $currency_options, currency::$selected['code']) ?>
									</label>
								</div>
								<?php } ?>
							</div>

							<div class="grid">
								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_country', 'Country') ?></div>
										<?= f::form_select_country('country_code', customer::$data['country_code'], ['autocomplete' => 'country']) ?>
									</label>
								</div>

								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_zone_state_province', 'Zone/State/Province') ?></div>
										<?= f::form_select_zone('zone_code', customer::$data['country_code'], customer::$data['zone_code'], ['autocomplete' => 'address-level1']) ?>
									</label>
								</div>
							</div>

							<div class="grid">
								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_postcode', 'Postal Code') ?></div>
										<?= f::form_input_text('postcode', customer::$data['postcode'] ?? '', ['autocomplete' => 'postal-code']) ?>
									</label>
								</div>

								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_display_prices_including_tax', 'Display Prices Including Tax') ?></div>
										<?= f::form_toggle('display_prices_including_tax', 'y/n', customer::$data['display_prices_including_tax']) ?>
									</label>
								</div>
							</div>

							<div class="grid">
								<div class="col-sm-12">
									<label class="form-group">
										<div class="form-label"><?= t('title_theme', 'Theme') ?></div>
										<?= f::form_toggle('theme', [
											'light' => f::draw_fonticon('icon-sun') .' '. t('title_light_mode', 'Light'),
											'dark' => f::draw_fonticon('icon-moon') .' '. t('title_dark_mode', 'Dark'),
											'system' => f::draw_fonticon('icon-display') .' '. t('title_system_mode', 'System'),
										], $theme) ?>
									</label>
								</div>
							</div>

							<?= f::form_button('save', t('title_save', 'Save')) ?>

						<?= f::form_end() ?>
					</div>
				</article>

			</div>
		</div>
	</div>
</main>

<script>
	$('select[name="country_code"]').on('change', function() {

		$.ajax({
			url: '<?= document::ilink('ajax/zones.json') ?>?country_code=' + $(this).val(),
			type: 'get',
			cache: true,
			async: true,
			dataType: 'json',
			success: function(data) {
				$('select[name="zone_code"]').html('');
				if ($('select[name="zone_code"]').is(':disabled')) $('select[name="zone_code"]').prop('disabled', false);
				if (data) {
					$.each(data, function(i, zone) {
						$('select[name="zone_code"]').append('<option value="'+ zone.code +'">'+ zone.name +'</option>');
					});
				} else {
					$('select[name="zone_code"]').prop('disabled', true);
				}
			}
		});
	});
</script>