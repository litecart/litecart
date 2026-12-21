<?php

	administrator::require_login();

	if (empty($_GET['page']) || !is_numeric($_GET['page']) || $_GET['page'] < 1) {
		$_GET['page'] = 1;
	}

	try {

		if (!empty($_GET['customer_id'])) {
			$customer = new ent_customer($_GET['customer_id']);
		} else {
			$customer = new ent_customer();
		}

		document::$title[] = $customer->data['id'] ? t('title_edit_customer', 'Edit Customer') : t('title_create_new_customer', 'Create New Customer');

		breadcrumbs::add(t('title_customers', 'Customers'), document::ilink(__APP__.'/customers'));
		breadcrumbs::add($customer->data['id'] ? t('title_edit_customer', 'Edit Customer') : t('title_create_new_customer', 'Create New Customer'), document::ilink());


		if (!$_POST) {
			$_POST = $customer->data;
		}

	} catch (Throwable $e) {
		notices::add('errors', $e->getMessage());
		return;
	}


	if (isset($_POST['sign_in'])) {

		try {

			customer::load($_GET['customer_id']);

			session::$data['security.customer']['timestamp'] = time();
			session::regenerate_id();

			notices::add('success', strtr(t('success_logged_in_as_user', 'You are now logged in as {firstname} {lastname}.'), [
				'{email}' => customer::$data['email'],
				'{firstname}' => customer::$data['firstname'],
				'{lastname}' => customer::$data['lastname'],
			]));

			redirect(document::ilink('f:'));
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	// TOTP enroll/confirm/disable (admin-side). Mirrors the administrator enrollment flow.
	if (!empty($customer->data['id']) && (!empty($_POST['totp_setup']) || !empty($_POST['totp_confirm']) || !empty($_POST['totp_disable']))) {

		try {

			if (!empty($_POST['totp_setup'])) {
				session::$data['totp_pending_secret'] = f::totp_generate_secret();
				reload();
				exit;
			}

			if (!empty($_POST['totp_confirm'])) {

				if (empty(session::$data['totp_pending_secret'])) {
					throw new Exception(t('error_totp_setup_expired', 'TOTP setup session expired. Please try again.'));
				}

				if (empty($_POST['totp_code']) || !f::totp_verify_code(session::$data['totp_pending_secret'], $_POST['totp_code'])) {
					throw new Exception(t('error_invalid_verification_code', 'Invalid verification code'));
				}

				database::query(
					"update ". DB_PREFIX ."customers
					set totp_secret = '". database::input(session::$data['totp_pending_secret']) ."',
						two_factor_auth = 1
					where id = ". (int)$customer->data['id'] ."
					limit 1;"
				);

				unset(session::$data['totp_pending_secret']);
				notices::add('success', t('success_totp_enabled', 'TOTP has been enabled'));
				reload();
				exit;
			}

			if (!empty($_POST['totp_disable'])) {

				if (empty($_POST['totp_disable_password']) || !password_verify($_POST['totp_disable_password'], administrator::$data['password_hash'])) {
					throw new Exception(t('error_wrong_password', 'Wrong password'));
				}

				database::query(
					"update ". DB_PREFIX ."customers
					set totp_secret = null
					where id = ". (int)$customer->data['id'] ."
					limit 1;"
				);

				unset(session::$data['totp_pending_secret']);
				notices::add('success', t('success_totp_disabled', 'TOTP has been disabled'));
				reload();
				exit;
			}

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['save'])) {

		try {

			if (database::query(
				"select id from ". DB_PREFIX ."customers
				where id != ". (int)$customer->data['id'] ."
				and email like '". database::input($_POST['email']) ."'
				limit 1;"
			)->num_rows) {
				throw new Exception(t('error_email_already_in_use_for_another_account', 'The email address is already in use for another account'));
			}

			if (empty($_POST['newsletter'])) {
				$_POST['newsletter'] = 0;
			}

			if (empty($_POST['company'])) {
				$_POST['company'] = '';
			}

			if (empty($_POST['tax_id'])) {
				$_POST['tax_id'] = '';
			}

			if (!empty($_POST['two_factor_auth']) && empty($_POST['email'])) {
				throw new Exception(t('error_email_required_for_two_factor_authentication', 'An email address is required for two-factor authentication'));
			}

			if (isset($_POST['credit_limit']) && is_scalar($_POST['credit_limit'])) {
				$_POST['credit_limit'] = (float)$_POST['credit_limit'];
			}

			foreach ([
				'code',
				'status',
				'group_id',
				'tags',
				'email',
				'password',
				'two_factor_auth',
				'language_code',
				'tax_id',
				'company',
				'firstname',
				'lastname',
				'address1',
				'address2',
				'postcode',
				'city',
				'country_code',
				'zone_code',
				'phone',
				'newsletter',
				'about',
				'different_shipping_address',
				'credit_limit',
			] as $field) {
				if (isset($_POST[$field])) {
					$customer->data[$field] = $_POST[$field];
				}
			}

			foreach ([
				'company',
				'firstname',
				'lastname',
				'address1',
				'address2',
				'postcode',
				'city',
				'country_code',
				'zone_code',
				'phone',
				'email',
			] as $field) {
				$customer->data['shipping_address'][$field] = $_POST['shipping_address'][$field] ?? '';
			}

			// End the sessions of the customer when a new password is set
			if (!empty($_POST['new_password'])) {
				$customer->data['sessions_expiry'] = date('Y-m-d H:i:s');
			}

			$customer->save();

			if (!empty($_POST['new_password'])) {
				$customer->set_password($_POST['new_password']);

				// Keep the acting administrator signed in as the customer
				if (!empty(session::$data['customer']['id']) && session::$data['customer']['id'] == $customer->data['id']) {
					session::$data['security.customer']['timestamp'] = time();
				}
			}

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::ilink(__APP__.'/customers'), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['delete'])) {

		try {

			if (empty($customer->data['id'])) {
				throw new Exception(t('error_must_provide_customer', 'You must provide a customer'));
			}

			$customer->delete();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::ilink(__APP__.'/customers'), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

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

?>
<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= !empty($customer->data['id']) ? t('title_edit_customer', 'Edit Customer') : t('title_create_new_customer', 'Create New Customer') ?>
		</div>
	</header>

	<div class="card-body">
		<?= f::form_begin('customer_form', 'post', '', false, ['autocomplete' => 'off']) ?>

			<div class="grid">
				<div class="col-md-6">

					<h3><?= t('title_account_details', 'Account Details') ?></h3>

					<?php if (!empty($customer->data['id'])) { ?>
					<label class="form-group">
						<?= f::form_button('sign_in', ['true', t('text_sign_in_as_customer', 'Sign in as customer')], 'submit', ['class' => 'btn btn-default btn-block'], 'icon-key') ?>
					</label>
					<?php } ?>

					<div class="grid">
						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_status', 'Status') ?></div>
								<?= f::form_toggle('status', 'e/d', (file_get_contents('php://input') != '') ? true : '1') ?>
							</label>
						</div>

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_code', 'Code') ?></div>
								<?= f::form_input_text('code', true) ?>
							</label>
						</div>
					</div>

					<label class="form-group">
						<div class="form-label"><?= t('title_customer_group', 'Customer Group') ?></div>
						<?= f::form_select_customer_group('group_id', true) ?>
					</label>

					<div class="grid">
						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_email_address', 'Email Address') ?></div>
								<?= f::form_input_email('email', true) ?>
							</label>
						</div>

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_newsletter', 'Newsletter') ?></div>
								<?= f::form_checkbox('newsletter', ['1', t('title_subscribed', 'Subscribed')], true) ?>
							</label>
						</div>
					</div>

					<?php if (!empty($customer->data['id'])) { ?>
					<div class="grid">
						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_two_factor_authentication', 'Two-Factor Authentication') ?></div>
								<?= f::form_toggle('two_factor_auth', 'e/d', true) ?>
							</label>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<div class="form-label">
									<?= t('title_totp_authenticator', 'TOTP Authenticator') ?>
								</div>

								<?php if (!empty($customer->data['totp_secret'])) { ?>

									<div class="alert alert-success" style="margin-bottom: 1em;">
										<?= t('text_totp_enabled', 'TOTP is enabled. You will be prompted for a code on each login.') ?>
									</div>

									<p class="text-muted">
										<?= t('text_administrator_totp_disable_intro', 'Confirm with your administrator password to disable this customer\'s TOTP.') ?>
									</p>

									<div class="grid">
										<div class="col-md-7">
											<?= f::form_input_password('totp_disable_password', '', ['autocomplete' => 'off', 'placeholder' => t('title_password', 'Password')]) ?>
										</div>
										<div class="col-md-5">
											<?= f::form_button('totp_disable', t('title_disable_totp', 'Disable TOTP'), 'submit', ['class' => 'btn btn-danger']) ?>
										</div>
									</div>

								<?php } elseif (!empty(session::$data['totp_pending_secret'])) { ?>

									<?php
										$totp_account = $customer->data['email'] ?: $customer->data['code'];
										$totp_uri = f::totp_build_uri(session::$data['totp_pending_secret'], $totp_account, settings::get('store_name'));
										$totp_svg = '';
										try {
											$totp_svg = (new type_qr($totp_uri))->render(200);
										} catch (Throwable $totp_qr_error) {
											notices::add('errors', t('error_totp_qr_unavailable', 'The enrolment QR code could not be generated. Use the manual setup key instead.'));
										}
									?>

									<?php if ($totp_svg) { ?>
									<div style="text-align: center; margin-bottom: 1em;">
										<?= $totp_svg ?>
									</div>
									<?php } ?>

									<div class="form-group">
										<div class="form-label"><?= t('title_manual_setup_key', 'Manual Setup Key') ?></div>
										<code style="word-break: break-all; user-select: all;"><?= f::escape_html(session::$data['totp_pending_secret']) ?></code>
									</div>

									<div class="grid">
										<div class="col-md-7">
											<?= f::form_input_text('totp_code', '', ['placeholder' => t('title_verification_code', 'Verification Code').' ('. t('label_otp_method_totp', 'TOTP').')', 'autocomplete' => 'one-time-code', 'inputmode' => 'numeric', 'maxlength' => '6', 'pattern' => '\d{6}']) ?>
										</div>
										<div class="col-md-5">
											<?= f::form_button('totp_confirm', t('title_confirm', 'Confirm'), 'submit', ['class' => 'btn btn-success']) ?>
										</div>
									</div>
								<?php } else { ?>
									<?= f::form_button('totp_setup', t('title_enable_totp', 'Enable TOTP'), 'submit', ['class' => 'btn btn-default']) ?>
								<?php } ?>
							</div>
						</div>
					</div>
					<?php } ?>

					<div class="grid">
						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_language', 'Language') ?></div>
								<?= f::form_select_language('language_code', true) ?>
							</label>
						</div>
					</div>

					<div class="grid">
						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= !empty($customer->data['id']) ? t('title_new_password', 'New Password') : t('title_password', 'Password') ?></div>
								<?= f::form_input_password_unmaskable('new_password', '', ['autocomplete' => 'new-password']) ?>
							</label>
						</div>

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_last_login', 'Last Login') ?></div>
								<div class="form-input" readonly><?= $customer->data['last_login'] ? f::datetime_when($customer->data['last_login']) : '<em>'. t('title_never', 'Never') .'</em>' ?></div>
							</label>
						</div>
					</div>

					<?php if (!empty($customer->data['id'])) { ?>
					<div class="grid">
						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_last_ip_address', 'Last IP Address') ?></div>
								<?= f::form_input_text('last_ip_address', true, ['readonly' => true]) ?>
							</label>
						</div>

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_last_hostname', 'Last Hostname') ?></div>
								<?= f::form_input_text('last_hostname', true, ['readonly' => true]) ?>
							</label>
						</div>
					</div>
					<?php } ?>

					<label class="form-group">
						<div class="form-label"><?= t('title_tags', 'Tags') ?></div>
						<?= f::form_input_tags('tags', true, [], $available_tags) ?>
					</label>

					<h3><?= t('title_credit', 'Credit') ?></h3>

					<div class="grid">
						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_credit_limit', 'Credit Limit') ?></div>
								<?= f::form_input_money('credit_limit', settings::get('store_currency_code'), true, ['min' => 0]) ?>
							</label>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<div class="form-label"><?= t('title_credit_usage', 'Credit Usage') ?></div>
								<?php
									$credit_limit = is_scalar($_POST['credit_limit'] ?? null) ? (float)$_POST['credit_limit'] : (float)($customer->data['credit_limit'] ?? 0);
									$credit_usage = (float)($customer->data['credit_usage'] ?? 0);
									$credit_percent = ($credit_limit > 0 && $credit_usage > 0) ? min(100, round($credit_usage / $credit_limit * 100, 1)) : 0;
								?>
								<?php if ($credit_limit > 0) { ?>
								<div class="form-input" readonly>
									<meter min="0" max="100" low="25" high="75" optimum="0" value="<?= f::escape_attr($credit_percent) ?>" style="width: 100%; height: 2em;">
										<?= f::escape_html(currency::format($credit_usage)) ?>
									</meter>
									<div>
										<small class="text-muted"><?= f::escape_html(strtr(t('text_credit_used_of_limit', '{used} used of {limit}'), [
											'{used}' => currency::format($credit_usage),
											'{limit}' => currency::format($credit_limit),
										])) ?></small>
									</div>
								</div>
								<?php } else { ?>
								<div class="form-input" readonly>
									<?= f::escape_html(currency::format($credit_usage)) ?>
								</div>
								<?php } ?>
							</div>
						</div>
					</div>

				</div>

				<div class="col-md-6">

					<h3><?= t('title_customer_details', 'Customer Details') ?></h3>

					<div class="grid">
						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_company', 'Company') ?></div>
								<?= f::form_input_text('company', true) ?>
							</label>
						</div>

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_tax_id', 'Tax ID / VATIN') ?></div>
								<?= f::form_input_text('tax_id', true) ?>
							</label>
						</div>
					</div>

					<div class="grid">
						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_firstname', 'First Name') ?></div>
								<?= f::form_input_text('firstname', true) ?>
							</label>
						</div>
						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_lastname', 'Last Name') ?></div>
								<?= f::form_input_text('lastname', true) ?>
							</label>
						</div>
					</div>

					<div class="grid">
						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_address1', 'Address 1') ?></div>
								<?= f::form_input_text('address1', true) ?>
							</label>
						</div>

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_address2', 'Address 2') ?></div>
								<?= f::form_input_text('address2', true) ?>
							</label>
						</div>
					</div>

					<div class="grid">
						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_postcode', 'Postal Code') ?></div>
								<?= f::form_input_text('postcode', true) ?>
							</label>
						</div>

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_city', 'City') ?></div>
								<?= f::form_input_text('city', true) ?>
							</label>
						</div>
					</div>

					<div class="grid">
						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_country', 'Country') ?></div>
								<?= f::form_select_country('country_code', true) ?>
							</label>
						</div>

						<div class="col-md-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_zone', 'Zone') ?></div>
								<?= f::form_select_zone('zone_code', $_POST['country_code'] ?? '', true) ?>
							</label>
						</div>
					</div>

					<div class="grid">
						<div class="col-sm-6">
							<label class="form-group">
								<div class="form-label"><?= t('title_phone', 'Phone') ?></div>
								<?= f::form_input_phone('phone', true) ?>
							</label>
						</div>

					</div>

					<h3><?= f::form_checkbox('different_shipping_address', ['1', t('title_different_shipping_address', 'Different Shipping Address')], !empty($_POST['different_shipping_address']) ? '1' : '', ['style' => 'margin: 0px;']) ?></h3>

					<fieldset class="shipping-address"<?= (empty($_POST['different_shipping_address'])) ? ' style="display: none;" disabled' : '' ?>>

						<div class="grid">
							<div class="col-sm-6">
								<label class="form-group">
									<div class="form-label"><?= t('title_company', 'Company') ?></div>
									<?= f::form_input_text('shipping_address[company]', true) ?>
								</label>
							</div>
						</div>

						<div class="grid">
							<div class="col-sm-6">
								<label class="form-group">
									<div class="form-label"><?= t('title_firstname', 'First Name') ?></div>
									<?= f::form_input_text('shipping_address[firstname]', true) ?>
								</label>
							</div>

							<div class="col-sm-6">
								<label class="form-group">
									<div class="form-label"><?= t('title_lastname', 'Last Name') ?></div>
									<?= f::form_input_text('shipping_address[lastname]', true) ?>
								</label>
							</div>
						</div>

						<div class="grid">
							<div class="col-sm-6">
								<label class="form-group">
									<div class="form-label"><?= t('title_address1', 'Address 1') ?></div>
									<?= f::form_input_text('shipping_address[address1]', true) ?>
								</label>
							</div>

							<div class="col-sm-6">
								<label class="form-group">
									<div class="form-label"><?= t('title_address2', 'Address 2') ?></div>
									<?= f::form_input_text('shipping_address[address2]', true) ?>
								</label>
							</div>
						</div>

						<div class="grid">
							<div class="col-sm-6">
								<label class="form-group">
									<div class="form-label"><?= t('title_postcode', 'Postal Code') ?></div>
									<?= f::form_input_text('shipping_address[postcode]', true) ?>
								</label>
							</div>

							<div class="col-sm-6">
								<label class="form-group">
									<div class="form-label"><?= t('title_city', 'City') ?></div>
									<?= f::form_input_text('shipping_address[city]', true) ?>
								</label>
							</div>
						</div>

						<div class="grid">
							<div class="col-sm-6">
								<label class="form-group">
									<div class="form-label"><?= t('title_country', 'Country') ?></div>
									<?= f::form_select_country('shipping_address[country_code]', true) ?>
								</label>
							</div>

							<div class="col-sm-6">
								<label class="form-group">
									<div class="form-label"><?= t('title_zone_state_province', 'Zone/State/Province') ?></div>
									<?= f::form_select_zone($_POST['shipping_address']['country_code'] ?? $_POST['country_code'], 'shipping_address[zone_code]', true) ?>
								</label>
							</div>
						</div>

						<div class="grid">
							<div class="col-sm-6">
								<label class="form-group">
									<div class="form-label"><?= t('title_phone', 'Phone') ?></div>
									<?= f::form_input_phone('shipping_address[phone]', true) ?>
								</label>
							</div>

							<div class="col-sm-6">
								<label class="form-group">
									<div class="form-label"><?= t('title_email', 'Email') ?></div>
									<?= f::form_input_email('shipping_address[email]', true) ?>
								</label>
							</div>
						</div>

					</fieldset>
				</div>
			</div>

			<div class="form-label">
				<label><?= t('title_about', 'About') ?></label>
				<?= f::form_textarea('about', true, ['style' => 'height: 250px;']) ?>
			</div>

			<div class="card-action">
				<?= f::form_button_predefined('save') ?>
				<?= !empty($customer->data['id']) ? f::form_button_predefined('delete') : '' ?>
				<?= f::form_button_predefined('cancel') ?>
			</div>

		<?= f::form_end() ?>
	</div>
</article>

<script>

	// Init

	$('input[name="type"]').on('change', function(){
		if ($('input[name="type"]:checked').val() == 'business') {
			$('.company-details :input').prop('disabled', false);
			$('.company-details').slideDown('fast');
		} else {
			$('.company-details :input').prop('disabled', true);
			$('.company-details').slideUp('fast');
		}
	}).first().trigger('change');

	if ($('select[name="country_code"] option:selected').data('tax-id-format') != '') {
		$('input[name="tax_id"]').attr('pattern', $('select[name="country_code"]').find('option:selected').data('tax-id-format'));
	} else {
		$('input[name="tax_id"]').removeAttr('pattern');
	}

	if ($('select[name="country_code"] option:selected').data('postcode-format') != '') {
		var postcode_format = $('select[name="country_code"]').find('option:selected').data('postcode-format');
		$('input[name="postcode"]').attr('pattern', postcode_format);
	} else {
		$('input[name="postcode"]').removeAttr('pattern');
	}

	if ($('select[name="country_code"] option:selected').data('phone-code') != '') {
		$('input[name="phone"]').attr('placeholder', '+' + $('select[name="country_code"]').find('option:selected').data('phone-code'));
	} else {
		$('input[name="phone"]').removeAttr('placeholder');
	}

	if (!$('select[name="zone_code"] option').length) {
		$('select[name="zone_code"]').closest('td').css('opacity', 0.15);
	}

	// Init (Shipping address)

	$('input[name="different_shipping_address"]').on('change', function(e) {
		if ($(this).is(':checked')) {
			$('fieldset.shipping-address').prop('disabled', false).slideDown('fast');
		} else {
			$('fieldset.shipping-address').prop('disabled', true).slideUp('fast');
		}
	}).trigger('change');

	if ($('select[name="shipping_address[country_code]"] option:selected').data('tax-id-format') != '') {
		$('input[name="tax_id"]').attr('pattern', $('select[name="shipping_address[country_code]"]').find('option:selected').data('tax-id-format'));
	} else {
		$('input[name="tax_id"]').removeAttr('pattern');
	}

	if ($('select[name="shipping_address[country_code]"] option:selected').data('postcode-format') != '') {
		$('input[name="shipping_address[postcode]"]').attr('pattern', $('select[name="shipping_address[country_code]"]').find('option:selected').data('postcode-format'));
		$('input[name="shipping_address[postcode]"]').prop('required', true);
		$('input[name="shipping_address[postcode]"]').closest('td').find('.required').show();
	} else {
		$('input[name="shipping_address[postcode]"]').removeAttr('pattern');
		$('input[name="shipping_address[postcode]"]').prop('required', false);
		$('input[name="shipping_address[postcode]"]').closest('td').find('.required').hide();
	}

	if ($('select[name="shipping_address[country_code]"] option:selected').data('phone-code') != '') {
		$('input[name="shipping_address[phone]"]').attr('placeholder', '+' + $('select[name="shipping_address[country_code]"]').find('option:selected').data('phone-code'));
	} else {
		$('input[name="shipping_address[phone]"]').removeAttr('placeholder');
	}

	if (!$('select[name="shipping_address[zone_code]"] option').length) {
		$('select[name="shipping_address[zone_code]"]').closest('td').css('opacity', 0.15);
	}

	// Get Address

	$('form[name="customer_form"]').on('change', ':input', function() {
		if ($(this).val() == '') return;

		$.ajax({
			url: '<?= document::ilink('customers/get_address.json') ?>?customer_id=<?= (int)$customer->data['id'] ?>&trigger='+$(this).attr('name'),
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
					if ($('input[name="'+key+'"]').length && $('input[name="'+key+'"]').val() == '') {
						$('input[name="'+key+'"]').val(data[key]);
					}
				});
			}
		});
	});

	// Get Address (Shipping address)

	$('form[name="customer_form"]').on('change', ':input', function() {

		if ($(this).val() == '') return;

		$.ajax({
			url: '<?= document::ilink('customers/get_address.json') ?>?customer_id=<?= (int)$customer->data['id'] ?>&trigger='+$(this).attr('name'),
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
					if ($('input[name="shipping_address['+key+']"]').length && $('input[name="shipping_address['+key+']"]').val() == '') {
						$('input[name="shipping_address['+key+']"]').val(data[key]);
					}
				});
			}
		});
	});

	// On change country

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
			url: '<?= document::ilink('countries/zones.json') ?>?country_code=' + $(this).val(),
			type: 'get',
			cache: true,
			async: true,
			dataType: 'json',
			success: function(data) {
				$('select[name="zone_code"]').html('');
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

	// On change country (Shipping address)

	$('select[name="shipping_address[country_code]"]').on('change', function(e) {

		if ($(this).find('option:selected').data('postcode-format')) {
			$('input[name="shipping_address[postcode]"]').attr('pattern', $(this).find('option:selected').data('postcode-format'));
		} else {
			$('input[name="shipping_address[postcode]"]').removeAttr('pattern');
		}

		if ($(this).find('option:selected').data('phone-code')) {
			$('input[name="shipping_address[phone]"]').attr('placeholder', '+' + $(this).find('option:selected').data('phone-code'));
		} else {
			$('input[name="shipping_address[phone]"]').removeAttr('placeholder');
		}

		$.ajax({
			url: '<?= document::ilink('ajax/zones.json') ?>?country_code=' + $(this).val(),
			type: 'get',
			cache: true,
			async: true,
			dataType: 'json',
			success: function(data) {
				$('select[name="shipping_address[zone_code]"]').html('');
				if (data.length) {
					$('select[name="shipping_address[zone_code]"]').prop('disabled', false);
					$.each(data, function(i, zone) {
						$('select[name="shipping_address[zone_code]"]').append('<option value="'+ zone.code +'">'+ zone.name +'</option>');
					});
				} else {
					$('select[name="shipping_address[zone_code]"]').prop('disabled', true);
				}
			}
		});
	});

	$('input[name="different_shipping_address"]').on('change', function(e) {
		if ($(this).is(':checked')) {
			$('#shipping-address').slideDown('fast');
		} else {
			$('#shipping-address').slideUp('fast');
		}
	});
</script>
