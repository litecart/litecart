<?php

	/*
		This file contains PHP logic that is separated from the HTML view.
		Visual changes can be made to the file found in the template folder:
		- frontend/templates/default/pages/session_settings.inc.php
	*/

	header('X-Robots-Tag: noindex');

	document::$title[] = t('session_settings:head_title', 'Session Settings');

	breadcrumbs::add(t('title_session_settings', 'Session Settings'), document::ilink('session_settings'));

	if (isset($_POST['save'])) {

		try {

			if (!empty($_GET['redirect_url']) && (empty($_POST['language_code']) || $_POST['language_code'] == language::$selected['code'])) {
				$redirect_url = new type_url($_GET['redirect_url']);
				$redirect_url->host = '';
				} else {
					$redirect_url = document::ilink('', [], null, [], $_POST['language_code'] ?? null);
			}

			if (!empty($_POST['language_code'])) {
				language::set($_POST['language_code']);
			}

			if (!empty($_POST['currency_code'])) {
				currency::set($_POST['currency_code']);
			}

			if (!empty($_POST['country_code'])) {
				customer::$data['country_code'] = $_POST['country_code'];
					customer::$data['zone_code'] = $_POST['zone_code'] ?? '';
				if (!empty($_COOKIE['cookies_accepted']) || !settings::get('cookie_policy')) {
					header('Set-Cookie: country_code='. customer::$data['country_code'] .'; Path='. WS_DIR_APP .'; Expires='. gmdate('r', strtotime('+3 months')) .'; SameSite=Lax', false);
					header('Set-Cookie: zone_code='. customer::$data['zone_code'] .'; Path='. WS_DIR_APP .'; Expires='. gmdate('r', strtotime('+3 months')) .'; SameSite=Lax', false);
				}
			}

			if (isset($_POST['postcode'])) {
				customer::$data['postcode'] = $_POST['postcode'];
				customer::$data['shipping_address']['postcode'] = $_POST['postcode'];
			}

			if (isset($_POST['display_prices_including_tax'])) {
				customer::$data['display_prices_including_tax'] = (int)$_POST['display_prices_including_tax'];
				if (!empty($_COOKIE['cookies_accepted']) || !settings::get('cookie_policy')) {
					header('Set-Cookie: display_prices_including_tax='. (int)customer::$data['display_prices_including_tax'] .'; Path='. WS_DIR_APP .'; Expires='. gmdate('r', strtotime('+3 months')) .'; SameSite=Lax', false);
				}
			}

			// Theme, where an empty value lets the system preference decide
			if (isset($_POST['theme'])) {
				$theme = in_array($_POST['theme'], ['light', 'dark']) ? $_POST['theme'] : '';
				header('Set-Cookie: theme='. $theme .'; Path='. WS_DIR_APP .'; Expires='. ($theme ? gmdate('r', strtotime('+1 month')) : gmdate('r', time() - 3600)) .'; SameSite=Lax', false);
			}

			if (!empty($_GET['redirect_url'])) {
				$redirect_url = new type_url($_GET['redirect_url']);
				$redirect_url->host = '';
			} else {
				$redirect_url = document::ilink('', [], null, [], $_POST['language_code'] ?? null);
			}

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect($redirect_url, 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	$_page = new ent_view('app://frontend/templates/'.settings::get('template').'/pages/session_settings.inc.php', [
		'currencies' => [],
		'languages' => [],
		'theme' => (!empty($_COOKIE['theme']) && in_array($_COOKIE['theme'], ['light', 'dark'])) ? $_COOKIE['theme'] : 'system',
	]);

	foreach (currency::$currencies as $currency) {
		if (administrator::check_login() || $currency['status'] == 1) {
			$_page->snippets['currencies'][] = $currency;
		}
	}

	foreach (language::$languages as $language) {
		if (administrator::check_login() || $language['status'] == 1) {
			$_page->snippets['languages'][] = $language;
		}
	}

	if (!in_array(currency::$selected, $_page->snippets['currencies'])) {
		$_page->snippets['currencies'][] = currency::$selected;
	}

	if (!in_array(language::$selected, $_page->snippets['languages'])) {
		$_page->snippets['languages'][] = language::$selected;
	}

	echo $_page->render();
