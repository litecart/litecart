<style>
form[name="buy_now_form"] .dropdown-menu {
	left: 0;
	right: 0;
}

form[name="buy_now_form"] .dropdown-menu .image {
	border-radius: var(--border-radius);
	border: 1px solid var(--default-border-color);
	vertical-align: middle;
}
</style>

<article id="box-product" data-id="{{product_id}}" data-name="{{name|escape}}" data-price="<?= currency::format_raw($final_price) ?>">

	<article class="card">
		<div class="card-body">
			<div class="grid" style="margin-bottom: 0;">
				<div class="col-sm-6">
					<div class="images">
						<div class="gallery">

							<?php if (count($gallery) > 1) { ?>
							<div class="gallery-thumbs" role="group" aria-label="<?= f::escape_attr(t('title_product_images', 'Product images')) ?>">
								<?php foreach ($gallery as $item) { ?>
								<?php if ($item['type'] == 'video') { ?>
								<a class="video" href="<?= $item['href'] ?>" data-toggle="lightbox" data-gallery="product" aria-label="<?= f::escape_attr(t('title_play_video', 'Play video') .': '. $name) ?>">
									<?= f::draw_thumbnail($item['path'], 120, 0, 'product', 'alt="'. f::escape_attr($name) .'"') ?>
									<span class="video-icon" aria-hidden="true"><?= f::draw_fonticon('icon-play') ?></span>
								</a>
								<?php } else { ?>
								<a class="extra-image<?= $item['active'] ? ' active' : '' ?>" href="<?= $item['href'] ?>" data-image-src="<?= $item['src'] ?>" data-image-srcset="<?= $item['srcset'] ?>" aria-label="<?= f::escape_attr(t('title_show_as_main_image', 'Show as main image') .': '. $name) ?>"<?= $item['active'] ? ' aria-current="true"' : ' data-gallery="product"' ?>>
									<?= f::draw_thumbnail($item['path'], 120, 0, 'product', 'alt="'. f::escape_attr($name) .'"') ?>
								</a>
								<?php } ?>
								<?php } ?>
							</div>
							<?php } ?>

							<div class="gallery-main">
								<a class="main-image" href="<?= document::href_rlink($image) ?>" data-toggle="lightbox" data-gallery="product" aria-label="<?= f::escape_attr(t('title_view_image', 'View image') .': '. $name) ?>">
									<?= f::draw_thumbnail($image, 320, 0, 'product', 'alt="'. f::escape_attr($name) .'"') ?>
									{{sticker}}
								</a>
							</div>

						</div>
					</div>
				</div>

				<div class="col-sm-6">
					<h1 class="title">{{name}}</h1>

					<?php if ($short_description) { ?>
					<p class="short-description">
						{{short_description}}
					</p>
					<?php } ?>

					<?php if (!empty($brand)) { ?>
					<div class="brand">
						<a href="<?= f::escape_html($brand['link']) ?>">
							<?php if ($brand['image']) { ?>
							<?= f::draw_thumbnail($brand['image'], 0, 40, '', 'style="max-height: 40px; margin-inline-start: 0;"') ?>
							<?php } else { ?>
							<h3><?= $brand['name'] ?></h3>
							<?php } ?>
						</a>
					</div>
					<?php } ?>

					<?php if ($recommended_price) { ?>
					<div class="recommended-price" style="margin: 1em 0;">
						<?= t('title_recommended_price', 'Recommended Price') ?>:
						<span class="value">{{recommended_price|money}}</span>
					</div>
					<?php } ?>

					<?php if ($cheapest_shipping_fee !== null) { ?>
					<div class="cheapest-shipping" style="margin: 1em 0;">
						<?= f::draw_fonticon('icon-truck') ?> <?= strtr(t('text_cheapest_shipping_from_price', 'Cheapest shipping from <strong class="value">{price}</strong>'), [
							'{price}' => currency::format($cheapest_shipping_fee)
						]) ?>
					</div>
					<?php } ?>

					<?php if ($sku || $mpn || $gtin) { ?>
					<div class="codes" style="margin: 1em 0;">
						<?php if ($sku) { ?>
						<div class="sku">
							<?= t('title_sku', 'SKU') ?>:
							<span class="value">{{sku}}</span>
						</div>
						<?php } ?>

						<?php if ($mpn) { ?>
						<div class="mpn">
							<?= t('title_mpn', 'MPN') ?>:
							<span class="value">{{mpn}}</span>
						</div>
						<?php } ?>

						<?php if ($gtin) { ?>
						<div class="gtin">
							<?= t('title_gtin', 'GTIN') ?>:
							<span class="value">{{gtin}}</span>
						</div>
						<?php } ?>
					</div>
					<?php } ?>

					<?php if (isset($quantity_available)) { ?>
					<div class="stock-status" style="margin: 1em 0;">
						<?php if ($quantity_available > 0) { ?>
						<div class="stock-available">
							<?= t('title_stock_status', 'Stock Status') ?>:
							<span class="value">{{stock_status}}</span>
						</div>

						<?php if ($delivery_status) { ?>
						<div class="stock-delivery">
							<?= t('title_delivery_status', 'Delivery Status') ?>:
							<span class="value"><?= $delivery_status['name'] ?></span>
						</div>
						<?php } ?>

						<?php } else { ?>
						<?php if ($sold_out_status) { ?>
						<div class="<?= $orderable ? 'stock-partly-available' : 'stock-unavailable' ?>">
							<?= t('title_stock_status', 'Stock Status') ?>:
							<span class="value"><?= $sold_out_status['name'] ?></span>
						</div>

						<?php } else { ?>
						<div class="stock-unavailable">
							<?= t('title_stock_status', 'Stock Status') ?>:
							<span class="value"><?= t('title_sold_out', 'Sold Out') ?></span>
						</div>
						<?php } ?>
						<?php } ?>
					</div>
					<?php } ?>

					<?php if (isset($final_price)) { ?>
					<?= f::form_begin('buy_now_form', 'post') ?>

						<?= f::form_input_hidden('product_id', $product_id) ?>
						<fieldset class="buy_now" style="margin: 2em 0;">

							<legend><?= t('title_purchase_now', 'Purchase Now') ?></legend>

							<?php if ($stock_options) { ?>
							<div class="form-group">
								<div class="form-label"><?= t('text_select_desired_option', 'Select desired option') ?></div>
								<?= form_select_product_stock_option('stock_option_id', $product_id, true) ?>
							</div>
							<?php } ?>

							<div class="grid" style="margin-bottom: 0;">

								<div class="col-xl-8">
									<?php if (!settings::get('catalog_only_mode')) { ?>
									<label class="form-group">
										<div class="form-label"><?= t('title_quantity', 'Quantity') ?></div>
										<div style="display: flex">
											<div class="input-group" style="flex: 0 1 150px;">
												<?= !empty($quantity_unit['decimals']) ? f::form_input_decimal('quantity', isset($_POST['quantity']) ? true : 1, $quantity_unit['decimals'], 'min="'. ($quantity_min ?: '1') .'" max="'. ($quantity_max ?: '') .'" step="'. ($quantity_step ?: '') .'"') : f::form_input_number('quantity', isset($_POST['quantity']) ? true : 1, 'min="'. ($quantity_min ?: '1') .'" max="'. ($quantity_max ?: '') .'" step="'. ($quantity_step ?: '') .'"') ?>
												<?php if (!empty($quantity_unit['name'])) echo '<div class="input-group-text">'. $quantity_unit['name'] .'</div>'; ?>
											</div>

											<div style="flex: 1 0 auto; padding-inline-start: 1em;">
												<?= '<button class="btn btn-success" name="add_cart_product" value="true" type="submit"'. (($quantity_available <= 0 && !$orderable) ? ' disabled' : '') .'>'. t('title_add_to_cart', 'Add To Cart') .'</button>' ?>
											</div>
										</div>
									</label>
									<?php } ?>
								</div>

								<div class="col-xl-4">
									<br>
									<?= f::draw_price_tag($regular_price, $final_price, currency::$selected['code']) ?>

									<div class="tax" style="margin: 0 0 1em;">
									<?php if ($tax_rates) { ?>
										<?= $including_tax ? t('title_including_tax', 'Including Tax') : t('title_excluding_tax', 'Excluding Tax') ?>: <span class="total-tax">{{tax|money}}</span>
									<?php } else { ?>
										<?= t('title_excluding_tax', 'Excluding Tax') ?>
									<?php } ?>
									</div>
								</div>
							</div>

						</fieldset>

					<?= f::form_end() ?>
					<?php } ?>

					<div class="social-bookmarks">

						<a class="link btn btn-default" href="#">
							<?= f::draw_fonticon('icon-link', 'style="background: #333; color: #fff;"') ?>
							<div class="description"><?= f::escape_html(t('text_share_url', 'Share URL')) ?></div>
						</a>

						<a class="btn btn-default" href="<?= 'mailto:user@email.com?', http_build_query(['subject' => t('text_is_this_a_product_for_you', 'Is this a product for you?'), 'body' => document::ilink()]) ?>" >
							<?= f::draw_fonticon('icon-envelope', 'style="background: #333; color: #fff;"') ?>
							<div class="description"><?= f::escape_html(t('text_share_via_email', 'Share via Email')) ?></div>
						</a>

						<?php /* Requires appId
						<a class="x btn btn-default" href="<?= document::href_link('fb-messenger://share/', ['link' => $link]) ?>" target="_blank">
							<?= f::draw_fonticon('icon-brand-messenger', 'style="background: #000; color: #fff;"') ?>
							<div class="description"><?= f::escape_html(t('text_share_via_s', 'Share via {s}'), ['{s}' => 'Messenger']) ?></div>
						</a>
							*/ ?>

						<a class="x btn btn-default" href="<?= document::href_link('https://wa.me/', ['text' => $name .' - '. $link]) ?>" target="_blank">
							<?= f::draw_fonticon('icon-brand-whatsapp', 'style="background: #25D366; color: #fff;"') ?>
							<div class="description"><?= f::escape_html(strtr(t('text_share_on_s', 'Share on {s}'), ['{s}' => 'WhatsApp'])) ?></div>
						</a>

						<a class="facebook btn btn-default" href="<?= document::href_link('https://www.facebook.com/sharer.php', ['u' => $link]) ?>" target="_blank">
							<?= f::draw_fonticon('icon-brand-facebook', 'style="background: #3b5998; color: #fff;"') ?>
							<div class="description"><?= f::escape_html(strtr(t('text_share_on_s', 'Share on {s}'), ['{s}' => 'Facebook'])) ?></div>
						</a>

						<a class="x btn btn-default" href="<?= document::href_link('https://x.com/intent/tweet/', ['text' => $name .' - '. $link]) ?>" target="_blank">
							<?= f::draw_fonticon('icon-brand-x', 'style="background: #000; color: #fff;"') ?>
							<div class="description"><?= f::escape_html(strtr(t('text_share_on_s', 'Share on {s}'), ['{s}' => 'X'])) ?></div>
						</a>

						<a class="pinterest btn btn-default" href="<?= document::href_link('https://pinterest.com/pin/create/button/', ['url' => $link]) ?>" target="_blank">
							<?= f::draw_fonticon('icon-brand-pinterest', 'style="background: #bd081c; color: #fff;"') ?>
							<div class="description"><?= f::escape_html(strtr(t('text_share_on_s', 'Share on {s}'), ['{s}' => 'Pinterest'])) ?></div>
						</a>
					</div>

				</div>
			</div>
		</div>
	</article>
</article>

<script>
	$('#box-product[data-id="<?= $product_id ?>"] form[name="buy_now_form"]').on('input', function(e) {

		var regular_price = <?= currency::format_raw($regular_price) ?>,
			final_price = <?= currency::format_raw($final_price ?: $regular_price) ?>,
			tax = <?= currency::format_raw($tax) ?>;

		$('input[type="radio"]:checked, input[type="checkbox"]:checked', this).each(function() {
			if ($(this).data('price-adjust')) regular_price += $(this).data('price-adjust');
			if ($(this).data('price-adjust')) final_price += $(this).data('price-adjust');
			if ($(this).data('tax-adjust')) tax += $(this).data('tax-adjust');
		});

		$(this).find('select option:checked').each(function() {
			if ($(this).data('price-adjust')) regular_price += $(this).data('price-adjust');
			if ($(this).data('price-adjust')) final_price += $(this).data('price-adjust');
			if ($(this).data('tax-adjust')) tax += $(this).data('tax-adjust');
		});

		$(this).find('input[type!="radio"][type!="checkbox"]').each(function() {
			if ($(this).val() != '') {
				if ($(this).data('price-adjust')) regular_price += $(this).data('price-adjust');
				if ($(this).data('price-adjust')) final_price += $(this).data('price-adjust');
				if ($(this).data('tax-adjust')) tax += $(this).data('tax-adjust');
			}
		});

		$(this).find('.regular-price').text(regular_price.toMoney());
		$(this).find('.final-price').text(final_price.toMoney());
		$(this).find('.price').text(final_price.toMoney());
		$(this).find('.total-tax').text(tax.toMoney());
	});

	$('#box-product form[name="buy_now_form"] .options :input').on('change', function() {

		$.ajax({
			type: 'post',
			url: '<?= document::ilink('ajax/product_options_stock.json') ?>',
			data: $(this).closest('form').serialize(),
			dataType: 'json',
			cache: false,
			success: function(data) {
				if (data.status == 'ok') {
					$('.stock-notice').text(data.notice).removeClass('warning');
				} else if (data.status == 'warning') {
					$('.stock-notice').text(data.notice).addClass('warning');
				} else {
					$('.stock-notice').html('');
				}
			}
		});
	});

	$('#box-product[data-id="{{product_id}}"] .social-bookmarks .link').off().on('click', function(e) {
		e.preventDefault();
		prompt("<?= t('text_link_to_this_product', 'Link to this product') ?>", '{{link}}');
	});
</script>