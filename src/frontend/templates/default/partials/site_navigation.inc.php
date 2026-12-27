<nav id="site-navigation" class="navbar" aria-label="<?= f::escape_attr(t('title_primary_navigation', 'Primary navigation')) ?>">

	<div class="navbar-brand">
		<a href="<?= document::href_ilink('') ?>" aria-label="<?= f::escape_attr(settings::get('store_name') .' - '. t('title_home', 'Home')) ?>">
			<img src="<?= document::href_rlink('storage://images/symbol.svg') ?>" alt="<?= f::escape_attr(settings::get('store_name')) ?>" title="<?= f::escape_attr(settings::get('store_name')) ?>">
			<?= settings::get('store_name') ?>
		</a>
	</div>

	<div class="navbar-menu">
		<ul class="navbar-nav">

			<?php if ($categories) { ?>
			<li class="categories dropdown">
				<div class="navbar-item" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
					<?= f::draw_fonticon('icon-categories') ?> <?= t('title_catalog', 'Catalog') ?>
				</div>

				<menu class="dropdown-menu" role="menu">
					<?php foreach ($categories as $item) { ?>
					<li role="none">
						<a class="navbar-item" role="menuitem" href="<?= f::escape_html($item['link']) ?>">
							<?= $item['title'] ?>
						</a>
					</li>
					<?php } ?>
				</menu>
			</li>
			<?php } ?>

			<?php /*if ($brands) { ?>
			<li class="brands dropdown">
				<a class="navbar-item" href="<?= document::href_ilink('brands') ?>">
					<?= t('title_brands', 'Brands') ?>
				</a>
			</li>
			<?php }*/ ?>
		</ul>

		<div class="navbar-search" data-hint="<?= f::escape_html('') ?>" role="search">
			<?= f::form_begin('search_form', 'get', document::ilink('search'), false, ['role' => 'search', 'aria-label' => f::escape_attr(t('title_search', 'Search'))]) ?>
			<div class="navbar-link dropdown">
				<label for="search-query" class="hidden"><?= t('title_search', 'Search') ?></label>
				<?= f::form_input_search('query', true, ['id' => 'search-query', 'autocomplete' => 'off', 'placeholder' => t('title_search', 'Search') . '…', 'aria-label' => f::escape_attr(t('title_search', 'Search'))]) ?>
				<ul class="dropdown-menu" style="left: 0; right: 0;" role="listbox" aria-label="<?= f::escape_attr(t('title_search_suggestions', 'Search suggestions')) ?>">
				</ul>
			</div>
			<?= f::form_end() ?>
		</div>

		<ul class="navbar-nav">

			<?php if ($pages) { ?>
			<li class="information dropdown">
				<div class="navbar-item" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
					<?= t('title_information', 'Information') ?>
				</div>

				<menu class="dropdown-menu" role="menu">
					<?php foreach ($pages as $item) { ?>
					<li role="none">
						<a class="navbar-item" role="menuitem" href="<?= f::escape_html($item['link']) ?>">
							<?= $item['title'] ?>
						</a>
					</li>
					<?php } ?>
				</menu>
			</li>
			<?php } ?>

			<li class="contact">
				<a class="navbar-item" href="<?= document::href_ilink('contact') ?>">
					<?= f::draw_fonticon('icon-envelope hidden-xs hidden-sm hidden-md hidden-lg', 'aria-hidden="true"') ?> <?= t('title_contact', 'Contact') ?>
				</a>
			</li>

			<?php if (settings::get('accounts_enabled')) { ?>
			<?php if (customer::check_login()) { ?>
			<li class="account dropdown dropdown-end">

				<div class="navbar-item" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
					<?= f::draw_fonticon('icon-user hidden-xs hidden-sm hidden-md hidden-lg', 'aria-hidden="true"') ?>
					<span class="hidden-sm"><?= customer::check_login() ? customer::$data['firstname'] : t('title_sign_in', 'Sign In') ?></span>
				</div>

				<menu class="dropdown-menu" role="menu">

					<li role="none">
						<a class="navbar-item" role="menuitem" href="<?= document::href_ilink('account/edit') ?>">
							<?= t('title_edit_account', 'Edit Account') ?>
						</a>
					</li>

					<li role="none">
						<a class="navbar-item" role="menuitem" href="<?= document::href_ilink('account/addresses') ?>">
							<?= t('title_addresses', 'Addresses') ?>
						</a>
					</li>

					<li role="none">
						<a class="navbar-item" role="menuitem" href="<?= document::href_ilink('account/order_history') ?>">
							<?= t('title_order_history', 'Order History') ?>
						</a>
					</li>

					<li role="none">
						<a class="navbar-item" role="menuitem" href="<?= document::href_ilink('account/sign_out') ?>">
							<?= t('title_sign_out', 'Sign Out') ?>
						</a>
					</li>

				</menu>
			</li>
			<?php } else { ?>
			<li class="account">
				<a class="navbar-item" href="<?= document::href_ilink('account/sign_in') ?>">
					<?= f::draw_fonticon('icon-user hidden-xs hidden-sm hidden-md hidden-lg', 'aria-hidden="true"') ?> <?= t('title_sign_in', 'Sign In') ?>
				</a>
			</li>
			<?php } ?>
			<?php } ?>

			<?php if (!empty($session_settings)) { ?>
			<li class="session-settings">
				<a class="navbar-item" href="<?= f::escape_attr($session_settings['link']) ?>">
				<?= f::draw_fonticon('icon-world hidden-xs hidden-sm hidden-md hidden-lg', 'aria-hidden="true"') ?> <?= $session_settings['title'] ?>
				</a>
			</li>
			<?php } ?>

			<li class="theme-toggle">
				<button type="button" class="navbar-item theme-toggle-button" name="theme_toggle">
					<span class="theme-toggle-light">
						<?= f::draw_fonticon('icon-moon', 'aria-hidden="true"') ?>
						<span class="visually-hidden"><?= t('title_switch_to_dark_theme', 'Switch to dark theme') ?></span>
					</span>
					<span class="theme-toggle-dark">
						<?= f::draw_fonticon('icon-sun', 'aria-hidden="true"') ?>
						<span class="visually-hidden"><?= t('title_switch_to_light_theme', 'Switch to light theme') ?></span>
					</span>
				</button>
			</li>

			<li class="favorites<?php if (!empty($favorites['items'])) echo ' filled'; ?> dropdown dropdown-end">
				<a class="navbar-item" href="<?= document::href_ilink('favorites') ?>" aria-label="<?= f::escape_attr(t('title_favorites', 'Favorites')) ?>">
					<img class="img-responsive hidden-xs" src="<?= document::href_rlink('app://frontend/templates/'.settings::get('template') .'/images/'. (!empty($favorites['items']) ? 'favorites_filled.svg' : 'favorites.svg')) ?>" alt="">
					<span class="hidden-sm hidden-md hidden-lg hidden-xl hidden-xxl"><?= t('title_favorites', 'Favorites') ?></span>
					<span class="badge badge-default" aria-label="<?= f::escape_attr(strtr(t('title_num_items', '{num} items'), ['{num}' => (int)$favorites['num_items']])) ?>"><?= $favorites['num_items'] ?></span>
				</a>
			</li>

			<li class="shopping-cart<?php if (!empty($shopping_cart['items'])) echo ' filled'; ?> dropdown dropdown-end">
				<div class="navbar-item" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
					<img class="img-responsive hidden-xs" src="<?= document::href_rlink('app://frontend/templates/'.settings::get('template') .'/images/'. (!empty($shopping_cart['items']) ? 'cart_filled.svg' : 'cart.svg')) ?>" alt="">
					<span class="hidden-sm hidden-md hidden-lg hidden-xl hidden-xxl"><?= t('title_shopping_cart', 'Shopping Cart') ?></span>
					<span class="badge badge-default" aria-label="<?= f::escape_attr(strtr(t('title_num_items', '{num} items'), ['{num}' => (int)$shopping_cart['num_items']])) ?>"><?= $shopping_cart['num_items'] ?></span>
				</div>

				<div class="dropdown-content" style="min-width: 275px; max-width: 480px;">

					<ul class="list-unstyled items">
						<?php foreach ($shopping_cart['items'] as $key => $item) { ?>
							<li class="item">

							<div class="grid">
								<div class="col-2">
									<?= f::draw_thumbnail($item['image'], 64, 0, 'product', 'alt="'. f::escape_attr($item['name']) .'"') ?>
								</div>

								<div class="col-7">
									<div>
										<span class="quantity"><?= $item['quantity'] ?></span> &times;
										<a class="name" href="<?= document::href_ilink('product', ['product_id' => $item['product_id']]) ?>">
											<?= $item['name'] ?>
										</a>
									</div>
									<div class="price">
										<?= currency::format($item['price']) ?>
									</div>
								</div>

								<div class="col-3 text-end">
									<?= f::form_button('remove_cart_item', [$key, f::draw_fonticon('delete',)], 'submit', ['class' => 'btn btn-danger btn-sm']) ?>
								</div>
							</div>

						</li>
						<?php } ?>
					</ul>

					<div class="dropdown-item empty text-center">
						<span><?= t('text_your_shopping_cart_is_empty', 'Your shopping cart is empty') ?></span>
					</div>

					<div class="checkout" style="margin-top: 2em;">
						<a class="btn btn-success btn-block btn-lg" href="<?= document::href_ilink('shopping_cart') ?>">
							<?= t('title_go_to_checkout', 'Go To Checkout') ?> <?= f::draw_fonticon('icon-arrow-right', 'aria-hidden="true"') ?>
						</a>
					</div>

				</div>
			</li>
		</ul>
	</div>

	<div class="navbar-toggle">
		<button type="button" class="btn btn-default navbar-toggler hidden-md hidden-lg hidden-xl hidden-xxl" data-toggle="offcanvas" data-target="#offcanvas" aria-label="<?= f::escape_attr(t('title_toggle_navigation', 'Toggle navigation')) ?>" aria-expanded="false">
			<span class="navbar-toggler-bar" aria-hidden="true"></span>
			<span class="navbar-toggler-bar" aria-hidden="true"></span>
			<span class="navbar-toggler-bar" aria-hidden="true"></span>
		</button>
	</div>
</nav>

<script>
	$('#site-navigation .search').on('click', function() {
		$('input[name="query"]', $(this)).trigger('focus');
	});
</script>
