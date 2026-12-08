<?php

	include '../../../../shared/app_header.inc.php';

	try {

		if (empty(administrator::$data['id'])) {
			throw new Exception('Not logged in');
		}

		$upload_directory = 'storage://images/uploads/';

		if (!empty($_FILES['fileToUpload']) && is_uploaded_file($_FILES['fileToUpload']['tmp_name'])) {

			if (!is_dir($upload_directory)) {
				mkdir($upload_directory, 02775, true);
			}

			$image = new ent_image($_FILES['fileToUpload']['tmp_name']);

			$i = 0;
			$filename = '';

			while (empty($filename) || is_file($upload_directory . $filename)) {
				$filename = pathinfo($_FILES['fileToUpload']['name'], PATHINFO_FILENAME) . ($i ? '_'.$i : '') .'.'. $image->type;
				$i++;
			}

			if (settings::get('image_downsample_size')) {
				list($width, $height) = explode(',', settings::get('image_downsample_size'));
				$image->resample($width, $height, 'FIT_ONLY_BIGGER');
			}

			$image->save($upload_directory . $filename, '', 90);

			unlink($_FILES['fileToUpload']['tmp_name']);

			echo f::format_json([
				'success' => true,
				'file' => preg_replace('#^'. preg_quote(FS_DIR_STORAGE, '#') .'#', '', $upload_directory . $filename),
				'message' => 'uploadSuccess',
			]);
		}

	} catch (Exception $e) {
		echo f::format_json([
			'success' => false,
			'message' => 'uploadError',
		]);
	}
