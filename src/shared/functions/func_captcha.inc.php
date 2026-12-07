<?php

	function captcha_draw(string $id='default', array $config=[], string|array $attributes=''): string|bool {

		$config = [
			'width' => $config['width'] ?? 100,
			'height' => $config['height'] ?? 40,
			'length' => $config['length'] ?? 4,
			'set' => $config['set'] ?? 'numbers',
			'font' => $config['font'] ?? FS_DIR_APP . 'assets/fonts/captcha.ttf',
			'font_size' => ($config['height'] ?? 40) * 0.7,
		];

		$possible = match($config['set']) {
			'alphabet' => 'abcdefghijklmnopqrstuvwxyz',
			'numbers' => '1234567890',
			default => throw new Error('Unknown captcha set'),
		};

		$code = '';
		for ($i=0; $i<$config['length']; $i++) {
			$code .= substr($possible, random_int(0, strlen($possible) -1), 1);
		}

		// Set captcha value to session
		security::$data['captcha'][$id] = [
			'value' => $code,
			'expires' => date('Y-m-d H:i:s', strtotime('+5 minutes')),
		];

		// Remove expired captchas
		if (isset(security::$data['captcha']) && is_array(security::$data['captcha'])) {
			foreach (security::$data['captcha'] as $key => $captcha) {
				if ($captcha['expires'] > date('Y-m-d H:i:s')) continue;
				unset(security::$data['captcha'][$key]);
			}
		}

		$attributes = is_array($attributes) ? $attributes : f::form_attributes($attributes);

		if (extension_loaded('gd') && function_exists('imagecreatetruecolor') && function_exists('imagejpeg')) {

			if (!$image = imagecreate($config['width'], $config['height'])) {
				throw new Error('Cannot initialize new GD image stream');
			}

			// Set colors
			$background_color = imagecolorallocate($image, 255, 255, 255);
			$text_color = imagecolorallocate($image, 20, 40, 100);
			$noise_color = imagecolorallocate($image, 100, 120, 180);

			// Generate random dots in background
			for ($i=0; $i<($config['width'] * $config['height']) / 3; $i++) {
				imagefilledellipse($image, random_int(0, $config['width']), random_int(0, $config['height']), 1, 1, $noise_color);
			}

			// Generate random lines in background
			for ($i=0; $i<($config['width'] * $config['height']) / 150; $i++) {
				imageline($image, random_int(0, $config['width']), random_int(0, $config['height']), random_int(0, $config['width']), random_int(0, $config['height']), $noise_color);
			}

			// Create textbox and add text
			if (($textbox = imagettfbbox($config['font_size'], 0, $config['font'], $code)) === false) return false;

			$x = round(($config['width'] - $textbox[4]) / 2);
			$y = round(($config['height'] - $textbox[5]) / 2);
			imagettftext($image, $config['font_size'], 0, $x, $y, $text_color, $config['font'], $code) or die('Error in imagettftext function');

			// Generate base64-encoded image data
			ob_start();
			imagejpeg($image);
			$base64_image = base64_encode(ob_get_clean());

			// Free memory
			if (PHP_VERSION_ID < 80000) {
				imagedestroy($image);
			}

			// Output key and image
			return implode(PHP_EOL, [
				'<div class="input-group" style="width: '. ((int)$config['width'] * 2) .'px;">',
				'  <input type="hidden" name="lc-captcha-id" value="'. f::escape_attr($id) .'">',
				'  <img src="data:image/jpeg;base64,'. $base64_image .'" alt="" style="width: '. $config['width'] .'px; height: '. $config['height'] .'px; border-radius: var(--border-radius) var(--border-radius) 0 0;">',
				'  ' . f::form_input_text('lc-captcha-response', '', ['required' => true, 'maxlength' => (int)$config['length'], 'autocomplete' => 'off', 'style' => 'font-size: '. round($config['font_size']) .'px; padding: 0; text-align: center;', ...$attributes]),
				'</div>',
			]);
		}

		// Fallback to SVG if GD is missing

		$step = $config['width'] / ($config['length'] + 1);

		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'. $config['width'].'" height="'. $config['height'].'" viewBox="0 0 '. $config['width'].' '. $config['height'].'">';

		// Background
		$svg .= f::draw_element('rect', [
			'width' => '100%',
			'height' => '100%',
			'fill' => '#f0f0f0',
		]);

		// Random dots in background
		for ($i = 0; $i < round(($config['width'] * $config['height']) / 300); $i++) {
			$svg .= f::draw_element('circle', [
				'cx' => mt_rand(0, $config['width']),
				'cy' => mt_rand(0, $config['height']),
				'r' => '1',
				'fill' => sprintf('#%06x', mt_rand(0x808080, 0xc0c0c0)),
			]);
		}

		// Random lines in background
		for ($i = 0; $i < round(($config['width'] * $config['height']) / 150); $i++) {
			$svg .= f::draw_element('line', [
				'x1' => mt_rand(0, $config['width']),
				'y1' => mt_rand(0, $config['height']),
				'x2' => mt_rand(0, $config['width']),
				'y2' => mt_rand(0, $config['height']),
				'stroke' => sprintf('#%06x', mt_rand(0x808080, 0xc0c0c0)),
				'stroke-width' => '1',
			]);
		}

		// The code characters, each with its own rotation and color
		for ($i = 0; $i < $config['length']; $i++) {

			$x = round($step * ($i + 1));
			$y = mt_rand(round($config['height'] * 0.5), round($config['height'] * 0.8));
			$rotation = mt_rand(-20, 20);

			$svg .= f::draw_element('text', [
				'x' => $x,
				'y' => $y,
				'font-size' => $config['font_size'],
				'font-family' => 'sans-serif',
				'text-anchor' => 'middle',
				'fill' => sprintf('#%06x', mt_rand(0, 0x666666)),
				'transform' => 'rotate('. $rotation .' '. $x .' '. $y .')',
			], htmlspecialchars($code[$i], ENT_XML1));
		}

		$svg .= '</svg>';

		$base64_image = base64_encode($svg);

		// Output key and image
		return implode(PHP_EOL, [
			'<div class="input-group" style="width: '. ((int)$config['width'] * 2) .'px;">',
			'  <input type="hidden" name="lc-captcha-id" value="'. f::escape_attr($id) .'">',
			'  <img src="data:image/svg+xml;base64,'. $base64_image .'" alt="" style="width: '. $config['width'] .'px; height: '. $config['height'] .'px; border-radius: var(--border-radius) var(--border-radius) 0 0;">',
			'  ' . f::form_input_text('lc-captcha-response', '', ['required' => true, 'maxlength' => (int)$config['length'], 'autocomplete' => 'off', 'style' => 'font-size: '. round($config['font_size']) .'px; padding: 0; text-align: center;', ...$attributes]),
			'</div>',
		]);
	}

	function captcha_validate(string $id='default'): bool {
		try {

			if (!isset(security::$data['captcha'][$id]['expires'])) {
				throw new Exception('CAPTCHA ID not found in session');
			}

			if (security::$data['captcha'][$id]['expires'] < date('Y-m-d H:i:s')) {
				throw new Exception('CAPTCHA has expired');
			}

			if (empty(security::$data['captcha'][$id]['value'])) {
				throw new Exception('CAPTCHA value not found in session');
			}

			if (empty($_POST['lc-captcha-response'])) {
				throw new Exception('CAPTCHA response not found in POST data');
			}

			if ($_POST['lc-captcha-response'] != security::$data['captcha'][$id]['value']) {
				throw new Exception('CAPTCHA validation failed');
			}

			return true;

		} catch (Exception $e) {
			return false;

		} finally {
			// Remove the captcha from session in any case to prevent reuse
			unset(security::$data['captcha'][$id]);
		}
	}
