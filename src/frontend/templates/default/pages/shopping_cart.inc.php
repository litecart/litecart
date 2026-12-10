<main id="main" class="container">
	{{notices}}

	<div id="content">
		<div class="grid">

			<div class="col-md-8">

				<article id="box-shopping-cart" class="card" aria-label="<?= f::escape_attr(t('title_shopping_cart', 'Shopping Cart')) ?>">

					<header class="card-header">
						<h2 class="card-title"><?= t('title_shopping_cart', 'Shopping Cart') ?></h2>
					</header>

					<div class="card-body">

						<?= f::form_begin('shopping_cart_form', 'post', false, false, ['aria-label' => f::escape_attr(t('title_shopping_cart', 'Shopping Cart'))]) ?>

							<ul class="items list-unstyled" aria-label="<?= f::escape_attr(t('title_cart_items', 'Cart Items')) ?>">
								<?php foreach ($items as $key => $item) { ?>
								<li class="item" data-id="<?= $item['product_id'] ?>" data-sku="<?= $item['sku'] ?>" data-name="<?= f::escape_html($item['name']) ?>" data-regular-price="<?= currency::format_raw($item['regular_price']['value']) ?>" data-final-price="<?= currency::format_raw($item['final_price']['value']) ?>" data-tax="<?= currency::format_raw($item['final_price']['tax']) ?>" data-quantity="<?= currency::format_raw($item['quantity']) ?>">
									<div class="grid" style="align-items: center;">
										<div class="col-11">

											<div class="grid" style="align-items: center;">
												<div class="col-3 col-md-2">
													<a href="<?= f::escape_html($item['link']) ?>" class="float-start" style="max-width: 96px; margin-inline-end: 1em;" aria-label="<?= f::escape_attr($item['name']) ?>">
														<?= f::draw_thumbnail($item['image']['original'], 96, 0, 'product', 'alt="'. f::escape_attr($item['name']) .'"') ?>
													</a>
												</div>

												<div class="col-9 col-md-10">
													<div class="grid">
														<div class="col-md-6">
															<div><strong><a href="<?= f::escape_html($item['link']) ?>" style="color: inherit;" aria-label="<?= f::escape_attr($item['name']) ?>"><?= f::escape_html($item['name']) ?></a></strong></div>
															<?php if (!empty($item['sku'])) echo '<div class="sku">'. f::escape_html($item['sku']) .'</div>'; ?>
															<?php if (!empty($item['error'])) echo '<div class="error" role="alert">'. f::escape_html($item['error']) .'</div>'; ?>
															<?= f::draw_price_tag($item['regular_price']['value'], $item['final_price']['value']) ?>
														</div>

														<div class="col-md-6 text-center">
															<div style="display: inline-flex;">
																<?php if (!empty($item['quantity_unit']->name)) { ?>
																<div class="input-group" style="max-width: 150px;">
																	<?= !empty($item['quantity_unit']->decimals) ? f::form_input_decimal('item['.$key.'][quantity]', $item['quantity'], $item['quantity_unit']->decimals, 'autocomplete="off" min="0" max="'. ($item['quantity_max'] ?: '') .'" step="'. ($item['quantity_step'] ?: '') .'" aria-label="'. f::escape_attr(t('title_quantity', 'Quantity') .' - '. $item['name']) .'"') : f::form_input_number('item['.$key.'][quantity]', $item['quantity'], 'autocomplete="off" min="0" max="'. ($item['quantity_max'] ?: '') .'" step="'. ($item['quantity_step'] ?: '') .'" aria-label="'. f::escape_attr(t('title_quantity', 'Quantity') .' - '. $item['name']) .'"') ?>
																	<?= f::escape_html($item['quantity_unit_name']) ?>
																</div>
																<?php } else { ?>
																<?= !empty($item['quantity_unit']->decimals) ? f::form_input_decimal('item['.$key.'][quantity]', $item['quantity'], $item['quantity_unit']->decimals, 'autocomplete="off" min="0" aria-label="'. f::escape_attr(t('title_quantity', 'Quantity') .' - '. $item['name']) .'"') : f::form_input_number('item['.$key.'][quantity]', $item['quantity'], 'autocomplete="off" min="0" style="width: 125px;" aria-label="'. f::escape_attr(t('title_quantity', 'Quantity') .' - '. $item['name']) .'"') ?>
																<?php } ?>
																<?= f::form_button('update_cart_item', [$key, f::draw_fonticon('icon-sync', 'aria-hidden="true"')], 'submit', 'title="'. f::escape_attr(t('title_update', 'Update')) .'" aria-label="'. f::escape_attr(t('title_update', 'Update') .': '. $item['name']) .'" formnovalidate style="margin-inline-start: 0.5em;"') ?>
															</div>
														</div>
													</div>
												</div>
											</div>

										</div>

										<div class="col-1 text-end">
											<?= f::form_button('remove_cart_item', [$key, f::draw_fonticon('icon-trash', 'aria-hidden="true"')], 'submit', 'class="btn btn-danger" title="'. f::escape_attr(t('title_remove', 'Remove')) .'" aria-label="'. f::escape_attr(t('title_remove', 'Remove') .': '. $item['name']) .'" formnovalidate') ?>
										</div>
									</div>
								</li>
								<?php } ?>
							</ul>

							<div class="subtotal text-lg text-end" aria-label="<?= f::escape_attr(t('title_subtotal', 'Subtotal')) ?>">
								<div><?= t('title_subtotal', 'Subtotal') ?>: <strong class="formatted-value"><?= !empty(customer::$data['display_prices_including_tax']) ?  currency::format($subtotal['value'] + $subtotal['tax']) : currency::format($subtotal['value']) ?></strong></div>
								<?php if ($subtotal['tax'] != 0) { ?>
								<div><?= t('title_tax', 'Tax') ?>: <span class="formatted-value"><?= currency::format($subtotal['tax']) ?></span></div>
								<?php } ?>
							</div>

							<?php /*if (!empty($cheapest_shipping)) { ?>
							<div class="subtotal text-lg text-end">
								<?= t('title_cheapest_shipping', 'Cheapest Shipping') ?>: <strong class="formatted-value"><?= !empty(customer::$data['display_prices_including_tax']) ? currency::format((float)$cheapest_shipping['fee'] + (float)$cheapest_shipping['tax']) : currency::format((float)$cheapest_shipping['fee']) ?></strong>
							</div>
							<?php }*/ ?>

						<?= f::form_end() ?>
					</div>

				</article>

				<?php include stream_app::resolve('app://frontend/partials/box_favorites.inc.php'); ?>

				<?php include stream_app::resolve('app://frontend/partials/box_also_purchased_products.inc.php'); ?>

			</div>

			<div class="col-md-4">

				<article id="box-checkout-summary" class="card" aria-label="<?= f::escape_attr(t('title_checkout', 'Checkout')) ?>">

					<header class="card-header">
						<h2 class="card-title"><?= t('title_checkout', 'Checkout') ?></h2>
					</header>

					<div class="card-body">

						<?= f::form_begin('shopping_cart_summary_form', 'post', false, false, ['aria-label' => f::escape_attr(t('title_checkout', 'Checkout'))]) ?>

							<div class="flex">

								<div class="form-group flex-grow">
									<div class="form-label"><?= t('title_language', 'Language') ?></div>
									<div style="line-height: 2;"><?= f::escape_html(language::$selected['name']) ?></div>
								</div>

								<div class="form-group flex-grow">
									<div class="form-label"><?= t('title_currency', 'Currency') ?></div>
									<div style="line-height: 2;"><?= f::escape_html(currency::$selected['name']) ?> (<?= f::escape_html(currency::$selected['code']) ?>)</div>
								</div>

								<div>
									<a class="btn btn-default change" href="<?= document::href_ilink('regional_settings', ['redirect_url' => document::link()]) ?>#box-regional-settings" data-toggle="lightbox" data-seamless="true">
										<?= t('title_change', 'Change') ?>
									</a>
								</div>
							</div>

							<div class="grid">
								<div class="col-8">
									<div class="form-group">
										<div class="form-label"><?= t('title_country', 'Country') ?></div>
										<div style="line-height: 2;"><?= f::form_select_country('country_code', true, ['autocomplete' => 'country']) ?></div>
									</div>
								</div>

								<div class="col-4">
									<div class="form-group">
										<div class="form-label"><?= t('title_postcode', 'Postal Code') ?></div>
										<div style="line-height: 2;"><?= f::form_input_text('postcode', true, ['autocomplete' => 'postal-code']) ?></div>
									</div>
								</div>
							</div>

							<?php if (empty(customer::$data['email'])) { ?>
							<div class="form-group">
								<div class="form-label"><?= t('title_email_address', 'Email Address') ?></div>
								<?= f::form_input_email('email', true, ['required' => true, 'autocomplete' => 'email'] + (!empty($shopping_cart->data['customer']['id']) ? ['readonly' => true] : [])) ?>
							</div>
							<?php } ?>

							<?php if (!empty(session::$data['checkout_order']) && empty(session::$data['checkout_order']->data['order_status_id'])) { ?>
							<div class="form-group">
								<?= f::form_button_link(document::ilink('checkout/index'), t('title_resume_previous_checkout', 'Resume Previous Checkout'), 'class="btn btn-lg btn-block" style="background: transparent; border: 1px solid var(--default-border-color); color: #ccc;"') ?>
							</div>
							<?php } ?>

							<div class="form-group">
								<?= f::form_button('checkout', ['standard', t('title_begin_checkout', 'Begin Checkout') .' '. f::draw_fonticon('icon-arrow-right', 'aria-hidden="true"')], 'submit', 'class="btn btn-success btn-block btn-lg"') ?>
							</div>

							<?php if ($checkouts) { ?>
							<div class="strikethrough-divider" aria-hidden="true">
								<span><?= t('text_or_checkout_with', 'Or checkout with') ?></span>
							</div>

							<div id="alternative-checkout" aria-label="<?= f::escape_attr(t('title_alternative_checkout_methods', 'Alternative Checkout Methods')) ?>">
								<?php foreach ($checkouts as $checkout) { ?>
								<div class="form-group">
									<?= f::form_button('checkout', [$checkout['module_id'], $checkout['label']], 'button', 'class="option btn btn-default btn-lg btn-block" title="'. f::escape_attr($checkout['description']) .'" aria-label="'. f::escape_attr($checkout['label'] .' - '. $checkout['description']) .'"') ?>
								</div>
								<?php } ?>
							</div>
							<?php } ?>

						<?= f::form_end() ?>

					</div>

				</article>

			</div>
		</div>
	</div>
</main>

<script>

	// Replace add to cart animation with a simple non-ajax request
	$('.listing.products .product button[name="add_cart_product"]').off('click').on('click', function(e) {
		e.preventDefault();
		let $form = $('<form method="post"></form>');
		$form.append($('<input>').attr('type', 'hidden').attr('name', 'product_id').val($(this).closest('.product').data('id')));
		$form.append($('<input>').attr('type', 'hidden').attr('name', 'add_cart_product').val('true'));
		$form.appendTo('body').submit();
	});

	<?php if (!empty(notices::$data['errors'])) { ?>
	alert("<?= f::escape_js(notices::$data['errors'][0]); notices::$data['errors'] = [] ?>");
	<?php } ?>

	$('input[name="customer[type]"]').on('change', function() {
		if ($(this).val() == 'business') {
			$('.business-details :input').prop('disabled', false);
			$('.business-details').slideDown('fast');
		} else {
			$('.business-details :input').prop('disabled', true);
			$('.business-details').slideUp('fast');
		}
	}).first().trigger('change');

	if ($('select[name="customer[country_code]"] option:selected').data('tax-id-format')) {
		$('input[name="customer[tax_id]"]').attr('pattern', $('select[name="customer[country_code]"] option:selected').data('tax-id-format'));
	} else {
		$('input[name="customer[tax_id]"]').removeAttr('pattern');
	}

	if ($('select[name="customer[country_code]"] option:selected').data('postcode-format')) {
		$('input[name="customer[postcode]"]').attr('pattern', $('select[name="customer[country_code]"] option:selected').data('postcode-format'));
	} else {
		$('input[name="customer[postcode]"]').removeAttr('pattern');
	}

	if ($('select[name="customer[country_code]"] option:selected').data('phone-code')) {
		$('input[name="customer[phone]"]').attr('placeholder', '+' + $('select[name="customer[country_code]"] option:selected').data('phone-code'));
	} else {
		$('input[name="customer[phone]"]').removeAttr('placeholder');
	}

	if ($('select[name="shipping_address[country_code]"] option:selected').data('postcode-format')) {
		$('input[name="shipping_address[postcode]"]').attr('pattern', $('select[name="shipping_address[country_code]"] option:selected').data('postcode-format'));
	} else {
		$('input[name="shipping_address[postcode]"]').removeAttr('pattern');
	}

	if ($('select[name="shipping_address[country_code]"] option:selected').data('phone-code')) {
		$('input[name="shipping_address[phone]"]').attr('placeholder', '+' + $('select[name="shipping_address[country_code]"] option:selected').data('phone-code'));
	} else {
		$('input[name="shipping_address[phone]"]').removeAttr('placeholder');
	}

	$('input[name="sign_up"]:checkbox').trigger('change');

	// Toggles

	$('#box-customer-details input[name="customer[different_shipping_address]"]').on('change', function(e) {
		if (this.checked == true) {
			$('#box-customer-details .shipping-address fieldset').prop('disabled', false).slideDown('fast');
		} else {
			$('#box-customer-details .shipping-address fieldset').prop('disabled', true).slideUp('fast');
		}
	});

	$('#box-customer-details input[name="sign_up"]').on('change', function() {
		if (this.checked == true) {
			$('#box-customer-details .account fieldset').prop('disabled', false).slideDown('fast');
		} else {
			$('#box-customer-details .account fieldset').prop('disabled', true).slideUp('fast');
		}
	});

	// Get Address

	$('#box-customer-details .billing-address :input').on('change', function() {
		if ($(this).val() == '') return;
		console.log('Get address (Trigger: '+ $(this).attr('name') +')');
		$.ajax({
			url: '<?= document::ilink('ajax/get_address.json') ?>?trigger='+$(this).attr('name'),
			type: 'post',
			data: $('.billing-address :input').serialize(),
			cache: false,
			async: true,
			dataType: 'json',
			success: function(data) {
				if (data['alert']) alert(data['alert']);
				$.each(data, function(key, value) {
					if ($('.billing-address :input[name="customer['+key+']"]').length && $('.billing-address :input[name="customer['+key+']"]').val() == '') {
						$('.billing-address :input[name="customer['+key+']"]').val(value).trigger('input');
					}
				});
			},
		});
	});

	$('#box-customer-details .shipping-address :input').on('change', function() {
		if ($(this).val() == '') return;
		console.log('Get address (Trigger: '+ $(this).attr('name') +')');
		$.ajax({
			url: '<?= document::ilink('ajax/get_address.json') ?>?trigger='+$(this).attr('name'),
			type: 'post',
			data: $('.shipping-address :input').serialize(),
			cache: false,
			async: true,
			dataType: 'json',
			success: function(data) {
				if (data['alert']) alert(data['alert']);
				$.each(data, function(key, value) {
					if ($('.shipping-address :input[name="shipping_address['+key+']"]').length && $('.shipping-address :input[name="shipping_address['+key+']"]').val() == '') {
						$('.shipping-address :input[name="shipping_address['+key+']"]').val(value).trigger('input');
					}
				});
			},
		});
	});

	// Fields

	$('#box-customer-details select[name="customer[country_code]"]').on('input', function(e) {

		if ($(this).find('option:selected').data('tax-id-format')) {
			$('input[name="customer[tax_id]"]').attr('pattern', $(this).find('option:selected').data('tax-id-format'));
		} else {
			$('input[name="customer[tax_id]"]').removeAttr('pattern');
		}

		if ($(this).find('option:selected').data('postcode-format')) {
			$('input[name="customer[postcode]"]').attr('pattern', $(this).find('option:selected').data('postcode-format'));
		} else {
			$('input[name="customer[postcode]"]').removeAttr('pattern');
		}

		if ($(this).find('option:selected').data('phone-code')) {
			$('input[name="customer[phone]"]').attr('placeholder', '+' + $(this).find('option:selected').data('phone-code'));
		} else {
			$('input[name="customer[phone]"]').removeAttr('placeholder');
		}

		<?php if (settings::get('customer_field_zone')) { ?>

		$.ajax({
			url: '<?= document::ilink('ajax/zones.json') ?>?country_code=' + $(this).val(),
			type: 'get',
			cache: true,
			async: true,
			dataType: 'json',
			success: function(data) {
				$('select[name="customer[zone_code]"]').html('');
				if (data.length) {
					$('select[name="customer[zone_code]"]').prop('disabled', false);
					$.each(data, function(i, zone) {
						$('select[name="customer[zone_code]"]').append('<option value="'+ zone.code +'">'+ zone.name +'</option>');
					});
				} else {
					$('select[name="customer[zone_code]"]').prop('disabled', true);
				}
			}
		});
		<?php } ?>
	});

	$('#box-customer-details select[name="shipping_address[country_code]"]').on('input', function(e) {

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

		<?php if (settings::get('customer_field_zone')) { ?>

		$.ajax({
			url: '<?= document::ilink('ajax/zones.json') ?>?country_code=' + $(this).val(),
			type: 'get',
			cache: true,
			async: false,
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
		<?php } ?>
	});

	// Checksum

	$('#box-customer-details').data('checksum', $('#box-customer-details :input').serialize());

	$('#box-customer-details :input').on('input change', function(e) {
		if ($('#box-customer-details :input').serialize() != $('#box-customer-details').data('checksum')) {
			$('#box-customer-details').prop('changed', true);
			$('#box-customer-details button[name="save"]').prop('disabled', false);
		} else {
			$('#box-customer-details').prop('changed', false);
			$('#box-customer-details button[name="save"]').prop('disabled', true);
		}
	});

	// Prevent losing form focus when clicking the label of a checkbox
	$('#box-customer-details .form-check').on('click', function(e) {
		$(this).find(':checkbox').trigger('focusin').trigger('focus');
	});

	// Auto-Save

	let timerSubmitCustomer;

	$('#box-customer-details').on('focusout', function() {
		timerSubmitCustomer = setTimeout(function() {
			if ($(this).not(':focus')) {
				if ($('#box-customer-details').prop('changed')) {

					console.log('Autosaving customer details');

					let formdata = $('#box-customer-details :input').serialize() + '&autosave=true';

					$('#box-checkout')
						.trigger('update', [{component: 'customer', data: formdata, refresh: true}])
						.trigger('update', [{component: 'shipping', refresh: true}])
						.trigger('update', [{component: 'payment', refresh: true}])
						.trigger('update', [{component: 'summary'}]);

					$('#box-customer-details').data('checksum', $('#box-customer-details :input').serialize());
					$('#box-customer-details :input').first().trigger('input');
				}
			}
		}, 200);
	});

	$('#box-customer-details').on('focusin', function() {
		clearTimeout(timerSubmitCustomer);
	});

	// Process Data

	$('#box-customer-details button[name="save"]').on('click', function(e) {
		e.preventDefault();

		let formdata = $('#box-customer-details :input').serialize() + '&save=true';

		$('#box-checkout')
			.trigger('update', [{component: 'customer', data: formdata, refresh: true}])
			.trigger('update', [{component: 'shipping', refresh: true}])
			.trigger('update', [{component: 'payment', refresh: true}])
			.trigger('update', [{component: 'summary'}]);

		$('#box-customer-details').data('checksum', $('#box-customer-details :input').serialize());
		$('#box-customer-details :input').first().trigger('input');
	});

</script>
