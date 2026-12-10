<main id="main" class="container">
	<div class="grid">
		<div class="col-md-3">
			<div id="sidebar">
				<?php include stream_app::resolve('app://frontend/partials/box_account_links.inc.php'); ?>

				<?php if (!empty($credit['limit'])) { ?>
				<article id="box-credit" class="card" aria-label="<?= f::escape_attr(t('title_credit', 'Credit')) ?>">
					<header class="card-header">
						<h2 class="card-title"><?= t('title_credit', 'Credit') ?></h2>
					</header>

					<div class="card-body">
						<p>
							<?= f::escape_html(strtr(t('text_credit_available_of_limit', '{available} available of {limit}'), [
								'{available}' => currency::format($credit['available']),
								'{limit}' => currency::format($credit['limit']),
							])) ?>
						</p>

						<?= f::draw_element('meter', [
							'min' => 0,
							'max' => $credit['max'],
							'low' => $credit['low'],
							'high' => $credit['high'],
							'optimum' => 0,
							'value' => $credit['value'],
						], currency::format($credit['usage'])) ?>

						<p class="text-muted">
							<?= f::escape_html(strtr(t('text_credit_used_of_limit', '{used} used of {limit}'), [
								'{used}' => currency::format($credit['usage']),
								'{limit}' => currency::format($credit['limit']),
							])) ?>
						</p>
					</div>
				</article>
				<?php } ?>
			</div>
		</div>

		<div class="col-md-9">
			<div id="content">
				{{notices}}

				<article id="box-edit-account" class="card" aria-label="<?= f::escape_attr(t('title_sign_in_and_security', 'Sign-In and Security')) ?>">
					<header class="card-header">
						<h1 class="card-title"><?= t('title_sign_in_and_security', 'Sign-In and Security') ?></h1>
					</header>

					<div class="card-body">
						<?= f::form_begin('customer_account_form', 'post', null, false, ['style' => 'max-width: 720px;', 'aria-label' => f::escape_attr(t('title_sign_in_and_security', 'Sign-In and Security'))]) ?>

							<div class="form-grid">

								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_email_address', 'Email Address') ?></div>
										<?= f::form_input_email('email', true, ['required' => true, 'autocomplete' => 'email']) ?>
									</label>
								</div>

								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_password', 'Password') ?></div>
										<?= f::form_input_password('password', '', ['required' => true, 'autocomplete' => 'current-password']) ?>
									</label>
								</div>
							</div>

							<div class="form-grid">
								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_new_password', 'New Password') ?> (<?= t('text_or_leave_blank', 'Or leave blank') ?>)</div>
										<?= f::form_input_password('new_password', '', ['autocomplete' => 'new-password']) ?>
									</label>
								</div>

								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_confirm_new_password', 'Confirm New Password') ?></div>
										<?= f::form_input_password('confirmed_password', '', ['autocomplete' => 'new-password']) ?>
									</label>
								</div>
							</div>

							<p><?= f::form_button('save_account', t('title_save', 'Save')) ?></p>

						<?= f::form_end() ?>
					</div>
				</article>

				<article id="box-totp-authenticator" class="card" aria-label="<?= f::escape_attr(t('title_totp_authenticator', 'TOTP Authenticator')) ?>">
					<header class="card-header">
						<h1 class="card-title"><?= t('title_totp_authenticator', 'TOTP Authenticator') ?></h1>
					</header>
					<div class="card-body" style="max-width: 720px;">
						<?php if (!empty(customer::$data['totp_secret'])) { ?>

							<div class="alert alert-success">
								<?= t('text_totp_enabled', 'TOTP is enabled. You will be prompted for a code on each login.') ?>
							</div>

							<?= f::form_begin('totp_disable_form', 'post', null, false, ['aria-label' => f::escape_attr(t('title_disable_totp', 'Disable TOTP'))]) ?>
								<div class="form-grid" style="align-items: end;">
									<div class="col-sm-6">
										<label class="form-group">
											<div class="form-label"><?= t('title_password', 'Password') ?></div>
											<?= f::form_input_password('totp_disable_password', '', ['autocomplete' => 'off', 'required' => true]) ?>
										</label>
									</div>
									<div class="col-sm-6">
										<?= f::form_button('totp_disable', t('title_disable_totp', 'Disable TOTP'), 'submit', ['class' => 'btn btn-danger']) ?>
									</div>
								</div>
							<?= f::form_end() ?>

						<?php } elseif (!empty(session::$data['totp_pending_secret'])) { ?>

							<?php
								$totp_account = customer::$data['email'] ?: customer::$data['code'];
								$totp_uri = f::totp_build_uri(session::$data['totp_pending_secret'], $totp_account, settings::get('store_name'));
								$totp_svg = f::qr_generate($totp_uri, 200);
							?>

							<div style="text-align: center; margin-bottom: 1em;">
								<?= $totp_svg ?>
							</div>

							<div class="form-group">
								<div class="form-label"><?= t('title_manual_setup_key', 'Manual Setup Key') ?></div>
								<code style="word-break: break-all; user-select: all;"><?= session::$data['totp_pending_secret'] ?></code>
							</div>

							<?= f::form_begin('totp_confirm_form', 'post', null, false, ['aria-label' => f::escape_attr(t('title_confirm', 'Confirm'))]) ?>
								<div class="form-grid" style="align-items: end;">
									<div class="col-sm-6">
										<label class="form-group">
											<div class="form-label"><?= t('title_verification_code', 'Verification Code') ?> (<?= t('label_otp_method_totp', 'TOTP') ?>)</div>
											<?= f::form_input_text('totp_code', '', ['autocomplete' => 'one-time-code', 'inputmode' => 'numeric', 'maxlength' => '6', 'pattern' => '\d{6}', 'required' => true]) ?>
										</label>
									</div>
									<div class="col-sm-6">
										<?= f::form_button('totp_confirm', t('title_confirm', 'Confirm'), 'submit', ['class' => 'btn btn-success']) ?>
									</div>
								</div>
							<?= f::form_end() ?>

						<?php } else { ?>

							<p><?= t('text_totp_intro', 'Set up an authenticator app (such as Google Authenticator, 1Password, or Authy) to require a one-time code on each login.') ?></p>

							<?= f::form_begin('totp_setup_form', 'post', null, false, ['aria-label' => f::escape_attr(t('title_enable_totp', 'Enable TOTP'))]) ?>
								<?= f::form_button('totp_setup', t('title_enable_totp', 'Enable TOTP'), 'submit', ['class' => 'btn btn-default']) ?>
							<?= f::form_end() ?>

						<?php } ?>
					</div>
				</article>

				<article id="box-edit-details" class="card" aria-label="<?= f::escape_attr(t('title_customer_profile', 'Customer Profile')) ?>">
					<header class="card-header">
						<h1 class="card-title"><?= t('title_customer_profile', 'Customer Profile') ?></h1>
					</header>

					<div class="card-body">
						<?= f::form_begin('customer_details_form', 'post', null, false, ['style' => 'max-width: 720px;', 'aria-label' => f::escape_attr(t('title_customer_profile', 'Customer Profile'))]) ?>

							<?php if (settings::get('customer_field_company') || settings::get('customer_field_tax_id')) { ?>
							<div class="grid">
								<div class="col-6">
									<div class="form-group">
										<div class="form-label"><?= t('title_customer_type', 'Customer Type') ?></div>
										<?= f::form_toggle('customer[type]', ['business' => t('title_business', 'Business'), 'individual' => t('title_individual', 'Individual')], true) ?>
									</div>
								</div>
							</div>
							<?php } ?>

							<div id="business-details" class="grid"<?= (isset($_POST['customer']['type']) && $_POST['customer']['type'] == 'individual') ? ' style="display: none;"' : '' ?>>
								<?php if (settings::get('customer_field_company')) { ?>
								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_company_name', 'Company Name') ?></div>
										<?= f::form_input_text('customer[company]', true, ['required' => true, 'autocomplete' => 'organization'] + ((isset($_POST['customer']['type']) && $_POST['customer']['type'] == 'individual') ? ['disabled' => true] : [])) ?>
									</label>
								</div>
								<?php } ?>

								<?php if (settings::get('customer_field_tax_id')) { ?>
								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_tax_id', 'Tax ID') ?></div>
										<?= f::form_input_text('tax_id', true, 'autocomplete="off" ' . ((isset($_POST['customer']['type']) && $_POST['customer']['type'] == 'individual') ? 'disabled' : '')) ?>
									</label>
								</div>
								<?php } ?>
							</div>

							<div class="grid">
								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_firstname', 'First Name') ?></div>
										<?= f::form_input_text('firstname', true, ['required' => true, 'autocomplete' => 'given-name']) ?>
									</label>
								</div>

								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_lastname', 'Last Name') ?></div>
										<?= f::form_input_text('lastname', true, ['required' => true, 'autocomplete' => 'family-name']) ?>
									</label>
								</div>
							</div>

							<div class="grid">
								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_address1', 'Address 1') ?></div>
										<?= f::form_input_text('address1', true, ['autocomplete' => 'address-line1']) ?>
									</label>
								</div>

								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_address2', 'Address 2') ?></div>
										<?= f::form_input_text('address2', true, ['autocomplete' => 'address-line2']) ?>
									</label>
								</div>
							</div>

							<div class="grid">
								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_postcode', 'Postal Code') ?></div>
										<?= f::form_input_text('postcode', true, ['autocomplete' => 'postal-code']) ?>
									</label>
								</div>

								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_city', 'City') ?></div>
										<?= f::form_input_text('city', true, ['autocomplete' => 'address-level2']) ?>
									</label>
								</div>
							</div>

							<div class="grid">
								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_country', 'Country') ?></div>
										<?= f::form_select_country('country_code', true, ['required' => true, 'autocomplete' => 'country']) ?>
									</label>
								</div>

								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_zone_state_province', 'Zone/State/Province') ?></div>
										<?= form_select_zone('zone_code', $_POST['country_code'] ?? null, true, ['required' => true, 'autocomplete' => 'address-level1']) ?>
									</label>
								</div>
							</div>

							<div class="grid">
								<div class="col-sm-6">
									<label class="form-group">
										<div class="form-label"><?= t('title_phone_number', 'Phone Number') ?></div>
										<?= f::form_input_phone('phone', true, ['autocomplete' => 'tel', 'placeholder' => (isset($_POST['country_code']) ? reference::country($_POST['country_code'])->phone_code : '')]) ?>
									</label>
								</div>
							</div>

							<div class="form-group">
								<?= f::form_checkbox('newsletter', ['1', t('consent_newsletter', 'I would like to be notified occasionally via email when there are new products or campaigns.')], true) ?>
							</div>

							<div class="form-group">
								<?= f::form_button('save_details', t('title_save', 'Save')) ?>
							</div>

						<?= f::form_end() ?>
					</div>
				</article>
			</div>
		</div>
	</div>
</main>

<script>
	$('input[name="customer[type]"]').on('change', function() {
		if ($(this).val() == 'business') {
			$('#business-details :input').prop('disabled', false);
			$('#business-details').slideDown('fast');
		} else {
			$('#business-details :input').prop('disabled', true);
			$('#business-details').slideUp('fast');
		}
	});

	// Address lookup is driven by the tax id, the only field a lookup module acts on
	$('form[name="customer_details_form"] :input[name="tax_id"]').on('change', function() {
		if ($(this).val() == '') return;

		$.ajax({
			url: '<?= document::ilink('ajax/get_address.json') ?>?trigger='+$(this).attr('name'),
			type: 'post',
			data: $(this).closest('form').serialize(),
			cache: false,
			async: true,
			dataType: 'json',
			success: function(data) {
				if (data['alert']) {
					alert(data['alert']);
					return;
				}
				$.each(data, function(key, value) {
					console.log(key +' '+ value);
					if ($('input[name="'+key+'"]').length && $('input[name="'+key+'"]').val() == '') $('input[name="'+key+'"]').val(data[key]);
				});
			}
		});
	});

	$('select[name="country_code"]').on('change', function(e) {

		if ($(this).find('option:selected').data('tax-id-format')) {
			$('input[name="tax_id"]').attr('pattern', $(this).find('option:selected').data('tax-id-format'));
		} else {
			$('input[name="tax_id"]').removeAttr('pattern');
		}

		if ($(this).find('option:selected').data('postcode-format')) {
			$('input[name="postcode"]').attr('pattern', $(this).find('option:selected').data('postcode-format'));
		} else {
			$('input[name="postcode"]').removeAttr('pattern');
		}

		if ($(this).find('option:selected').data('phone-code')) {
			$('input[name="phone"]').attr('placeholder', '+' + $(this).find('option:selected').data('phone-code'));
		} else {
			$('input[name="phone"]').removeAttr('placeholder');
		}

		$.ajax({
			url: '<?= document::ilink('ajax/zones.json') ?>?country_code=' + $(this).val(),
			type: 'get',
			cache: true,
			async: true,
			dataType: 'json',
			success: function(data) {
				$("select[name='zone_code']").html('');
				if (data.length) {
					$('select[name="zone_code"]').prop('disabled', false);
					$.each(data, function(i, zone) {
						$('select[name="zone_code"]').append('<option value="'+ zone.code +'">'+ zone.name +'</option>');
					});
				} else {
					$('select[name="zone_code"]').prop('disabled', true);
				}
			}
		});
	});

	if ($('select[name="country_code"] option:selected').data('tax-id-format')) {
		$('input[name="tax_id"]').attr('pattern', $('select[name="country_code"] option:selected').data('tax-id-format'));
	} else {
		$('input[name="tax_id"]').removeAttr('pattern');
	}

	if ($('select[name="country_code"] option:selected').data('postcode-format')) {
		$('input[name="postcode"]').attr('pattern', $('select[name="country_code"] option:selected').data('postcode-format'));
	} else {
		$('input[name="postcode"]').removeAttr('pattern');
	}

	if ($('select[name="country_code"] option:selected').data('phone-code')) {
		$('input[name="phone"]').attr('placeholder', '+' + $('select[name="country_code"] option:selected').data('phone-code'));
	} else {
		$('input[name="phone"]').removeAttr('placeholder');
	}
</script>