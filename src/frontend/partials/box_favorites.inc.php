<?php

	/*
		This file contains PHP logic that is separated from the HTML view.
		Visual changes can be made to the file found in the template folder:
		- frontend/templates/default/partials/box_favorites.inc.php
	*/

	$product_ids = database::query(
		"select product_id from ". DB_PREFIX ."favorites
		where ". (customer::check_login()
			? "customer_id = ". (int)customer::$data['id']
			: "customer_id is null and cart_uid = '". database::input(cart::$data['uid']) ."'") .";"
	)->fetch_all('product_id');

	if (!$product_ids) {
		return;
	}

	$products = f::catalog_products_query([
		'products' => $product_ids
	])->fetch_all();

	$_box = new ent_view('app://frontend/templates/'.settings::get('template').'/partials/box_favorites.inc.php', [
		'products' => $products,
	]);

	echo $_box->render();
