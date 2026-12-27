<?php

	/*
		This file contains PHP logic that is separated from the HTML view.
		Visual changes can be made in the file found in the template folder:
		- frontend/templates/default/partials/box_account_links.inc.php
	*/

	if (!settings::get('accounts_enabled')) return;

	$menu_items = [
		[
			'title' => t('title_session_settings', 'Session Settings'),
			'description' => t('text_language_currency_theme_and_units', 'Language, currency, theme and units'),
			'icon' => 'icon-globe',
			'link' => document::href_ilink('session_settings'),
			'active' => (route::$selected['resource'] == 'f:session_settings'),
		],
	];

	if (customer::check_login()) {

		$menu_items[] = [
			'title' => t('title_edit_account', 'Edit Account'),
			'description' => t('text_profile_addresses_and_security', 'Profile, addresses and security'),
			'icon' => 'icon-user',
			'link' => document::href_ilink('account/edit'),
			'active' => (route::$selected['resource'] == 'f:edit_account'),
		];

		$menu_items[] = [
			'title' => t('title_order_history', 'Order History'),
			'description' => t('text_track_your_past_orders', 'Track your past orders'),
			'icon' => 'icon-orders',
			'link' => document::href_ilink('account/order_history'),
			'active' => (route::$selected['resource'] == 'f:order_history'),
		];

		$menu_items[] = [
			'title' => t('title_sign_out', 'Sign Out'),
			'description' => t('text_end_this_session_on_this_device', 'End this session on this device'),
			'icon' => 'icon-sign-out',
			'link' => document::href_ilink('account/sign_out'),
			'active' => (route::$selected['resource'] == 'f:account/sign_out'),
			'danger' => true,
		];

	} else {

		$menu_items[] = [
			'title' => t('title_sign_in', 'Sign In'),
			'description' => t('text_access_your_orders_and_profile', 'Access your orders and profile'),
			'icon' => 'icon-sign-in',
			'link' => document::href_ilink('account/sign_in'),
			'active' => (route::$selected['resource'] == 'f:account/sign_in'),
		];

		$menu_items[] = [
			'title' => t('title_sign_up', 'Sign Up'),
			'description' => t('text_create_customer_account', 'Create a customer account'),
			'icon' => 'icon-users',
			'link' => document::href_ilink('account/sign_up'),
			'active' => (route::$selected['resource'] == 'f:account/sign_up'),
		];

		$menu_items[] = [
			'title' => t('title_reset_password', 'Reset Password'),
			'description' => t('text_get_link_to_set_new_password', 'Get a link to set a new password'),
			'icon' => 'icon-key',
			'link' => document::href_ilink('account/reset_password'),
			'active' => (route::$selected['resource'] == 'f:account/reset_password'),
		];
	}

	$box_account = new ent_view('app://frontend/templates/'.settings::get('template').'/partials/box_account_links.inc.php', [
		'menu_items' => $menu_items,
	]);

	echo $box_account->render();
