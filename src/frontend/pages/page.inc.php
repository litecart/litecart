<?php

	/*
		This file contains PHP logic that is separated from the HTML view.
		Visual changes can be made to the file found in the template folder:
		- frontend/templates/default/pages/page.inc.php
	*/

	try {

		if (empty($_GET['page_id'])) {
			throw new Exception('Missing page_id', 400);
		}

		$page = reference::page($_GET['page_id']);

		if (!$page->id) {
			http_response_code(410);
			include stream_app::resolve('app://frontend/pages/error_document.inc.php');
			return;
		}

		if (!$page->status) {
			http_response_code(404);
			include stream_app::resolve('app://frontend/pages/error_document.inc.php');
			return;
		}

		document::$title[] = $page->head_title ?: $page->title;
		document::$description = $page->meta_description;

		// This page may render externally hosted images
		document::add_csp('img-src', ["https:"]);

		//breadcrumbs::add(t('title_Pages', 'Pages'));
		foreach (array_slice($page->path, 0, -1, true) as $crumb) {
			breadcrumbs::add($crumb->title, document::ilink('page', ['page_id' => $crumb->id]));
		}
		breadcrumbs::add($page->title, document::ilink('page', ['page_id' => $page->id]));

		$_page = new ent_view('app://frontend/templates/'.settings::get('template').'/pages/page.inc.php', [
			'title' => $page->title,
			'content' => $page->content,
		]);

		// Headless requests
		if (!empty($_SERVER['HTTP_ACCEPT']) && preg_match('#^application/json#', $_SERVER['HTTP_ACCEPT'])) {
			header('Content-Type: application/json;charset='. mb_http_output());
			echo f::format_json($_page->snippets);
			exit;
		}

		echo $_page->render();

	} catch (Exception $e) {
		http_response_code($e->getCode());
			//notices::add('errors', $e->getMessage());
		include stream_app::resolve('app://frontend/pages/error_document.inc.php');
		return;
	}
