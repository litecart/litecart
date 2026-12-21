<?php

	administrator::require_login();

	// Display app content
	if (defined('__APP__')) {

		// Get app config
		$app_config = require stream_app::resolve('app://backend/apps/'. __APP__ .'/config.inc.php');

		// Set default document if missing
		if (!defined('__DOC__')) {
			define('__DOC__', $app_config['default']);
		}

		$app_config['theme'] = [
			'icon' => ($app_config['theme']['icon'] ?? '') ?: 'icon-plus',
			'color' => ($app_config['theme']['color'] ?? '') ?: '#97a3b5',
		];

		// Check if administrator is permitted to access document.
		// Allow helper endpoints implicitly as long as the admin has the app enabled.
		if (!empty(administrator::$data['permissions']['apps'][__APP__])) {
			if (preg_match('/\.(json|csv)$/', __DOC__) || str_ends_with(__DOC__, '_picker')) {
				$permitted_documents = administrator::$data['permissions']['apps'][__APP__]['docs'] ?? [];
				if (!in_array(__DOC__, $permitted_documents)) {
					notices::add('errors', t('title_access_denied', 'Access Denied'));
					return;
				}
			}
		}

		// Resolve requested document file
		$doc_file = $app_config['docs'][__DOC__] ?? null;
		if (!$doc_file || !file_exists('app://backend/apps/'. __APP__ .'/'. $doc_file)) {
			notices::add('errors', __APP__ .'/'. f::escape_html(__DOC__) . ' is not a valid app document');
			return;
		}

		// Render the app document
		$_content = new ent_view('app://backend/apps/'. __APP__ .'/'. $doc_file, [
			'app_icon' => implode(PHP_EOL, [
				'<span class="app-icon">',
				'	' . f::draw_fonticon($app_config['theme']['icon']),
				'</span>',
			]),
		]);

		// Render the page
		$_page = new ent_view('app://backend/template/pages/doc.inc.php', [
			'app' => __APP__,
			'doc' => __DOC__,
			'theme' => [
				'icon' => $app_config['theme']['icon'],
				'color' => $app_config['theme']['color'],
			],
			'content' => (string)$_content,
		]);

		echo $_page;

	} else {

		// Display the start page

		document::$title[] = t('title_dashboard', 'Dashboard');

		if (file_exists(FS_DIR_APP . 'install/')) {
			notices::add('warnings', t('warning_install_folder_exists', 'Warning: The installation directory is still available and should be deleted.'), 'install_folder');
		}

		// Warn if the config file is readable by other users than the owner
		$config_file = FS_DIR_STORAGE . 'config.inc.php';

		if (file_exists($config_file)) {

			if (PHP_OS_FAMILY === 'Windows') {

				// Windows has no POSIX permission bits (PHP reports 0666 for every file),
				// so the NTFS access control list decides who may read the file. The list is
				// saved as SDDL because the account names are localised, the SIDs are not.
				$cache_token = cache::token('config_file_access', [], 'file', 900);
				$config_access = cache::get($cache_token, 900);

				if (!is_array($config_access)) {

					$config_access = ['principal' => ''];

					if (function_exists('shell_exec')) {

						$acl_file = sys_get_temp_dir() .'/config_file_acl_'. getmypid() .'.txt';

						shell_exec('icacls '. escapeshellarg($config_file) .' /save '. escapeshellarg($acl_file) .' 2>NUL');

						if (file_exists($acl_file)) {

							$sddl = mb_convert_encoding(file_get_contents($acl_file), 'UTF-8', 'UTF-16LE');
							unlink($acl_file);

							// Everyone, Authenticated Users and the built-in Users group
							$others = [
								'WD' => 'Everyone',
								'AU' => 'Authenticated Users',
								'BU' => 'Users',
							];

							foreach (preg_split('#\R#', $sddl) as $line) {

								// The discretionary access control list, e.g. D:AI(A;;FA;;;SY)
								if (!str_starts_with(trim($line), 'D:')) continue;

								if (preg_match_all('#\(([^)]*)\)#', $line, $entries, PREG_SET_ORDER)) {

									foreach ($entries as $entry) {

										// Access control entry: type;flags;rights;object type;sid
										$fields = explode(';', $entry[1]);
										if (count($fields) < 5) continue;
										if ($fields[0] !== 'A') continue; // Only rules that grant access

										$sid = end($fields);
										if (!isset($others[$sid])) continue;

										// Read access is granted by the file and generic read rights
										$readable = in_array($fields[2], ['FA', 'FR', 'GR', 'GA']);

										if (!$readable && preg_match('#^0x([0-9a-f]+)$#i', $fields[2], $rights)) {
											$mask = hexdec($rights[1]);
											$readable = (bool)($mask & 0x1) // FILE_READ_DATA
												|| (bool)($mask & 0x10000000) // GENERIC_ALL
												|| (bool)($mask & 0x80000000); // GENERIC_READ
										}

										if ($readable) {
											$config_access['principal'] = $others[$sid];
											break 2;
										}
									}
								}
							}
						}
					}

					cache::set($cache_token, $config_access);
				}

				if (!empty($config_access['principal'])) {
					notices::add('warnings', t('warning_config_file_accessible', 'Warning: The configuration file is readable by other users. Restrict the access to the file.') .' ('. $config_access['principal'] .')', 'config_permissions');
				}

			} else {

				$config_mode = fileperms($config_file) & 0777;

				if ($config_mode & 0037) { // Writable or executable by the group, or accessible by others
					notices::add('warnings', t('warning_config_file_permissions', 'Warning: The configuration file permissions are too open. Set them to 640 or stricter.') .' ('. decoct($config_mode) .')', 'config_permissions');
				}
			}
		}

		if (settings::get('maintenance_mode')) {
			notices::add('notices', t('reminder_store_in_maintenance_mode', 'The store is in maintenance mode.'));
		}

		// Widgets
		include stream_app::resolve('app://backend/partials/box_widgets.inc.php');
	}
