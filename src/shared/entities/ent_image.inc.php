<?php

	/*
		The original imagecopyresampled function is broken. This is a fixed version of it.

		\param dst_im Destination image
		\param src_im Source image
		\param dstX X coordinate of the top left corner of the destination area
		\param dstY Y coordinate of the top left corner of the destination area
		\param srcX X coordinate of the top left corner of the source area
		\param srcY Y coordinate of the top left corner of the source area
		\param dstW Width of the destination area
		\param dstH Height of the destination area
		\param srcW Width of the source area
		\param srcH Height of the source area
	*/
	if (!function_exists('ImageCopyResampledFixed')) {
		function ImageCopyResampledFixed(&$dst_im, &$src_im, $dstX, $dstY, $srcX, $srcY, $dstW, $dstH, $srcW, $srcH, $whiteSpace) {
			$iSrcWidth = ImageSX($src_im);
			$iSrcHeight = ImageSY($src_im);
			$imgCropped = ImageCreateTrueColor($iSrcWidth-$srcX, $iSrcHeight-$srcY);
			ImageAlphaBlending($imgCropped, true);
			ImageFill($imgCropped, 0, 0, ImageColorAllocateAlpha($imgCropped, $whiteSpace[0], $whiteSpace[1], $whiteSpace[2], 127));
			ImageCopy($imgCropped, $src_im, 0, 0, $srcX, $srcY, $iSrcWidth-$srcX, $iSrcHeight-$srcY);
			$result = ImageCopyResampled($dst_im, $imgCropped, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
			if (PHP_VERSION_ID < 80000) {
				ImageDestroy($imgCropped);
			}
			return $result;
		}
	}

	class ent_image {
		private $_data = [];
		private $_library = null;
		private $_file = null;
		private $_image = null;
		private $_whitespace = [255, 255, 255];

		public function __construct(string|null $file=null, string|null $library=null) {

			if ($file) {
				$this->set($file);
			}

			if ($library && in_array($library, ['imagick', 'gd'])) {
				$this->_library = $library;

			} else if (extension_loaded('imagick')) {
				$this->_library = 'imagick';

			} else if (extension_loaded('gd')) {
				$this->_library = 'gd';

			} else {
				throw new Exception('No image processing library available. Please enable either GD or Imagick for PHP.');
			}

			if (settings::get('image_whitespace_color')) {
				$this->_whitespace = f::string_split(settings::get('image_whitespace_color'));
			}
		}

		public function &__get(string $name): mixed {

			if (array_key_exists($name, $this->_data)) {
				return $this->_data[$name];
			}

			$this->_data[$name] = null;

			if (!$this->_file && $name !== 'library') {
				return $this->_data[$name];
			}

			switch ($name) {

				case 'type':

					if (!$this->_image) {

						if (function_exists('exif_imagetype')) {
							$image_type = exif_imagetype($this->_file);
						} else {
							$params = getimagesize($this->_file);
							$image_type = $params[2] ?? null;
						}

						switch ($image_type) {
							case 1: $this->_data['type'] = 'gif'; break 2;
							case 2: $this->_data['type'] = 'jpg'; break 2;
							case 3: $this->_data['type'] = 'png'; break 2;
							case 18: $this->_data['type'] = 'webp'; break 2;
							case 19: $this->_data['type'] = 'avif'; break 2;
							case 26: $this->_data['type'] = 'jxl'; break 2;

							case false:
								if (str_contains(file_get_contents($this->_file, false, null, 0, 256), '<svg')) {
									$this->_data['type'] = 'svg';
									break 2;
								}
								break;

							default:
								// Set PNG for other graphics formats
								$this->_data['type'] = 'png';
								break 2;
						}

					} else {
						$this->load();
					}

					switch ($this->_library) {
						case 'imagick':
							$this->_data['type'] = strtr(strtolower($this->_image->getImageFormat()), [
								'jpeg' => 'jpg'
							]);
							break 2;

						case 'gd':
							break 2;
					}

					break;

				case 'width':
				case 'height':

					switch ($this->_library) {

						case 'imagick':

							// Prevent DoS attack
							Imagick::setResourceLimit(imagick::RESOURCETYPE_AREA, 24e6);
							Imagick::setResourceLimit(imagick::RESOURCETYPE_MEMORY, 512e6);
							Imagick::setResourceLimit(imagick::RESOURCETYPE_DISK, 512e6);

							if (!$this->_image) {
								$this->load();
							}

							if (!$this->_image) {
								throw new Exception('Not a valid image object');
							}

							try {
								$this->_data['width'] = $this->_image->getImageWidth();
								$this->_data['height'] = $this->_image->getImageHeight();
							} catch (\ImagickException $e) {
								throw new Exception("Error getting source image dimensions ($this->_file)");
							}

							break 2;

						case 'gd':

							if ($this->type == 'svg') {
								$this->_data['width'] = 0;
								$this->_data['height'] = 0;
								break 2;
							}

							if ($this->_image) {
								$this->_data['width'] = ImageSX($this->_image);
								$this->_data['height'] = ImageSY($this->_image);
								break 2;
							}

							[$this->_data['width'], $this->_data['height']] = GetImageSize($this->_file);
							break 2;
					}

					break;

				case 'aspect_ratio':

					$aspect_ratio = [$this->width, $this->height];

					for ($x = $aspect_ratio[1]; $x > 1; $x--) {
						if (($aspect_ratio[0] % $x) == 0 && ($aspect_ratio[1] % $x) == 0) {
							$aspect_ratio = [$aspect_ratio[0] / $x, $aspect_ratio[1] / $x];
						}
					}

					$this->_data['aspect_ratio'] = implode('/', $aspect_ratio);
					break;
			}

			return $this->_data[$name];
		}

		public function &__isset(string $name): bool {
			return $this->__get($name);
		}

		public function __set(string $name, mixed $value): void {
			trigger_error("Setting data is prohibited ($name)", E_USER_WARNING);
		}

		public function set(string $file): ?bool {

			$this->_file = null;
			$this->_image = null;
			unset($this->_data['type']);
			unset($this->_data['width']);
			unset($this->_data['height']);
			unset($this->_data['aspect_ratio']);

			if (!$file) {
				throw new Exception('Could not set image to an empty source file');
			}

			// Handle remote images (Safe for allow_url_fopen = off)
			if (preg_match('#^https?://#', $file)) {

				$client = new http_client();
				$response = $client->call('GET', $file);

				if ($client->last_response['status_code'] != 200) {
					throw new Exception('Remote image location '. $file .' returned an unexpected http response code ('. $client->last_response['status_code'] .')');
				}

				return $this->load_from_string($response);

			} else {
				$file = f::file_realpath($file);
			}

			if (!is_file($file)) {
				throw new Exception('Could not set image source to a non-existing source ('. $file .')');
			}

			$this->_file = $file;

			return true;
		}

		public function load(string|null $file = null): ?bool {

			if (!empty($file)) {
				$this->set($file);
			}

			unset($this->_data['type']);
			unset($this->_data['width']);
			unset($this->_data['height']);
			unset($this->_data['aspect_ratio']);

			if (empty($this->_file)) {
				throw new Exception('Could not load image from empty source location');
			}

			switch ($this->_library) {

				case 'imagick':

					try {

						// Prevent DoS attack
						Imagick::setResourceLimit(imagick::RESOURCETYPE_AREA, 24e6);
						Imagick::setResourceLimit(imagick::RESOURCETYPE_MEMORY, 256e6);
						Imagick::setResourceLimit(imagick::RESOURCETYPE_DISK, 256e6);

						$this->_image = new Imagick($this->_file);
						$this->_data['type'] = strtr(strtolower($this->_image->getImageFormat()), [
							'jpeg' => 'jpg'
						]);

						return true;

					} catch (\ImagickException $e) {
						throw new Exception("Error loading image ($this->_file)");
					}

					break;

				case 'gd':

					if ($this->width * $this->height > 64e6) {
						throw new Exception('Refused to load image larger than 64 Megapixels');
					}

					switch ($this->type) {

						case 'avif':
							$this->_data['type'] = 'avif';
							$this->_image = ImageCreateFromAVIF($this->_file);
							break;

						case 'gif':
							$this->_data['type'] = 'gif';
							$this->_image = ImageCreateFromGIF($this->_file);
							break;

						case 'jpg':
							$this->_data['type'] = 'jpg';
							$this->_image = ImageCreateFromJPEG($this->_file);
							break;

						case 'png':
							$this->_data['type'] = 'png';
							$this->_image = ImageCreateFromPNG($this->_file);
							break;

						case 'webp':
							$this->_data['type'] = 'webp';
							$this->_image = ImageCreateFromWebP($this->_file);
							break;

						case 'jxl':
							$this->_data['type'] = 'jxl';
							$this->_image = ImageCreateFromJXL($this->_file);
							break;

						case 'svg':
							$this->_data['type'] = 'svg';
							return false;

						default:
							throw new Exception("Cannot load unknown image type ($this->type)");
					}

					if (!$this->_image) {
						throw new Exception("Could not create resource from image ($this->_file)");
					}

					return true;
			}
		}

		public function load_from_string(string $binary): ?bool {
			$tmp_file = f::file_create_tempfile($binary);
			return $this->load($tmp_file);
		}

		public function resample(int $max_width = 1024, int $max_height = 1024, string $clipping = 'FIT_ONLY_BIGGER'): ?bool {

			settype($max_width, 'integer');
			settype($max_height, 'integer');
			$clipping = strtoupper($clipping);

			if ($max_width == 0 && $max_height == 0) return null;

			if ($this->width == 0 || $this->height == 0) {
				throw new Exception('Error getting source image dimensions ('. $this->_file .').');
			}

			// Convert percentage dimensions to pixels
			if (substr($max_width, -1) == '%') {
				$max_width = round($this->width * str_replace('%', '', $max_width) / 100);
			}
			if (substr($max_height, -1) == '%') {
				$max_height = round($this->height * str_replace('%', '', $max_height) / 100);
			}

			// Calculate source proportion
			$ratio = $this->width / $this->height;

			// Complete missing target dimensions
			if ($max_width == 0) {
				$max_width = round($max_height * $ratio);
			}
			if ($max_height == 0) {
				$max_height = round($max_width / $ratio);
			}

			if (!$this->_image) {
				$this->load();
			}

			switch ($this->_library) {

				case 'imagick':

					try {

						if ($this->type == 'svg') {
							$this->_image->scaleImage($max_width, $max_height);
							return null;
						}

						$this->_image->setImageBackgroundColor('rgba('.$this->_whitespace[0].','.$this->_whitespace[1].','.$this->_whitespace[2].',0)');

						switch ($clipping) {

							case 'CROP':
								return $this->_image->cropThumbnailImage($max_width, $max_height);

							case 'CROP_ONLY_BIGGER':
								if ($this->width <= $max_width && $this->height <= $max_height) return true;
								return $this->_image->cropThumbnailImage($max_width, $max_height);

							case 'FIT':
								//$result = $this->_image->scaleImage($max_width, $max_height, true);
								//return $this->_image->adaptiveResizeImage($max_width, $max_height, true);
								return $this->_image->thumbnailImage($max_width, $max_height, true);

							case 'FIT_ONLY_BIGGER':
								if ($this->width <= $max_width && $this->height <= $max_height) return true;
								return $this->_image->thumbnailImage($max_width, $max_height, true);

							case 'FIT_USE_WHITESPACING':
								return $this->_image->thumbnailImage($max_width, $max_height, true, true);

							case 'FIT_ONLY_BIGGER_USE_WHITESPACING':
								if ($this->width <= $max_width && $this->height <= $max_height) {
									$_newimage = new Imagick();
									$_newimage->newImage($max_width, $max_height, 'rgba('.$this->_whitespace[0].','.$this->_whitespace[1].','.$this->_whitespace[2].',0)');
									$offset_x = round(($max_width - $this->width) / 2);
									$offset_y = round(($max_height - $this->height) / 2);
									$result = $_newimage->compositeImage($this->_image, Imagick::COMPOSITE_OVER, $offset_x, $offset_y);
									$this->_image = $_newimage;
									return $result;
								}

								return $this->_image->thumbnailImage($max_width, $max_height, true, true);

							case 'STRETCH':
								return $this->_image->thumbnailImage($max_width, $max_height, false); // Stretch

							default:
								throw new Exception('Unknown clipping method ($clipping)');
						}

					} catch (Exception $e) {
						throw new Exception('Error: Could not resample image: '. $e->getMessage());
					}

					break;

				case 'gd':

					if ($this->type == 'svg') return false;

					switch ($clipping) {

						case 'CROP':
						case 'CROP_ONLY_BIGGER':

							// Calculate dimensions
							$new_width = $max_width;
							$new_height = $max_height;

							if ($clipping == 'CROP_ONLY_BIGGER') {
								if ($this->width < $new_width) {
									$new_width = $this->width;
								}
								if ($this->height < $new_height) {
									$new_height = $this->height;
								}
							}

							// Create output image container
							$_resized = ImageCreateTrueColor($new_width, $new_height);

							// Calculate destination dimensional ratio
							$destination_ratio = $new_width / $new_height;

							ImageAlphaBlending($_resized, true);
							ImageSaveAlpha($_resized, true);

							ImageFill($_resized, 0, 0, ImageColorAllocateAlpha($_resized, $this->_whitespace[0], $this->_whitespace[1], $this->_whitespace[2], 127));

							// Perform resample
							if (($this->width / $new_width) > ($this->height / $new_height)) {
								$result = ImageCopyResampledFixed($_resized, $this->_image, 0, 0, round(($this->width - $new_width * $this->height / $new_height) / 2), 0, $new_width, $new_height, round($this->height * $destination_ratio), $this->height, $this->_whitespace);
							} else {
								$result = ImageCopyResampledFixed($_resized, $this->_image, 0, 0, 0, round(($this->height - $new_height * $this->width / $new_width) / 2), $new_width, $new_height, $this->width, round($this->width / $destination_ratio), $this->_whitespace);
							}

							break;

						case 'FIT':
						case 'FIT_USE_WHITESPACING':
						case 'FIT_ONLY_BIGGER':
						case 'FIT_ONLY_BIGGER_USE_WHITESPACING':

							// Calculate dimensions
							$new_width = $max_width;
							$new_height = round($new_width / $ratio);
							if ($new_height > $max_height) {
								$new_height = $max_height;
								$new_width = round($new_height * $ratio);
							}

							if (in_array($clipping, ['FIT_ONLY_BIGGER', 'FIT_ONLY_BIGGER_USE_WHITESPACING'])) {
								if ($new_width > $new_height) {
									if ($new_width > $this->width) {
										$new_width = $this->width;
										$new_height = round($new_width / $ratio);
									}
								} else {
									if ($new_height > $this->height) {
										$new_height = $this->height;
										$new_width = round($new_height * $ratio);
									}
								}
							}

							if (in_array($clipping, ['FIT_USE_WHITESPACING', 'FIT_ONLY_BIGGER_USE_WHITESPACING'])) {

								// Create output image container
								$_resized = ImageCreateTrueColor($max_width, $max_height);

								ImageAlphaBlending($_resized, true);
								ImageSaveAlpha($_resized, true);

								// Fill with whitespace color
								ImageFill($_resized, 0, 0, ImageColorAllocateAlpha($_resized, $this->_whitespace[0], $this->_whitespace[1], $this->_whitespace[2], 127));

								// Make whitespace color transparent
								//ImageColorTransparent($_resized, ImageColorAllocate($_resized, $this->_whitespace[0], $this->_whitespace[1], $this->_whitespace[2]));

								// Perform resample
								$result = ImageCopyResampledFixed($_resized, $this->_image, round(($max_width - $new_width) / 2), round(($max_height - $new_height) / 2), 0, 0, $new_width, $new_height, $this->width, $this->height, $this->_whitespace);

							} else {

								// Create output image container
								$_resized = ImageCreateTrueColor($new_width, $new_height);

								ImageAlphaBlending($_resized, true);
								ImageSaveAlpha($_resized, true);

								ImageFill($_resized, 0, 0, ImageColorAllocateAlpha($_resized, $this->_whitespace[0], $this->_whitespace[1], $this->_whitespace[2], 127));

								// Perform resample
								$result = ImageCopyResampledFixed($_resized, $this->_image, round(($max_width - $new_width) / 2), round(($max_height - $new_height) / 2), 0, 0, $new_width, $new_height, $this->width, $this->height, $this->_whitespace);
							}

							break;

						case 'STRETCH':

							// Calculate dimensions
							$new_width = ((int)$max_width == 0) ? $this->width : $max_width;
							$new_height = ((int)$max_height == 0) ? $this->height : $max_height;

							// Create output image container
							$_resized = ImageCreateTrueColor($new_width, $new_height);

							ImageAlphaBlending($_resized, true);
							ImageSaveAlpha($_resized, true);

							ImageFill($_resized, 0, 0, ImageColorAllocateAlpha($_resized, $this->_whitespace[0], $this->_whitespace[1], $this->_whitespace[2], 127));

							// Perform resample
							$result = ImageCopyResampledFixed($_resized, $this->_image, round(($max_width - $new_width) / 2), round(($max_height - $new_height) / 2), 0, 0, $new_width, $new_height, $this->width, $this->height, $this->_whitespace);

							break;

						default:
							throw new Exception('Unknown clipping method');
					}

					$this->_data['width'] = $new_width;
					$this->_data['height'] = $new_height;
					unset($this->_data['aspect_ratio']);

					if (PHP_VERSION_ID < 80000) {
						ImageDestroy($this->_image);
					}

					$this->_image = $_resized;

					return $result;
			}
		}

		public function trim(): ?bool {

			if (!$this->_image) {
				$this->load();
			}

			switch ($this->_library) {

				case 'imagick':

					try {

						$result = $this->_image->trimImage(0);

						$this->_data['width'] = $this->_image->getImageWidth();
						$this->_data['height'] = $this->_image->getImageHeight();
						unset($this->_data['aspect_ratio']);

						return true;

					} catch (\ImagickException $e) {
						throw new Exception("Error trimming image ($this->_file)");
					}

					break;

				case 'gd':

					if ($this->type == 'svg') return false;

					if (!function_exists('ImageCropAuto')) { // PHP 5.5
						trigger_error('Trimming images requires Imagick or PHP 5.5+', E_USER_WARNING);
						return false;
					}

					//$result = ImageCropAuto($this->_image, IMG_CROP_THRESHOLD, 100, ImageColorAt($this->_image, 0, 0));
					$result = ImageCropAuto($this->_image, IMG_CROP_SIDES);

					$this->data['width'] = ImageSX($this->_image);
					$this->data['height'] = ImageSY($this->_image);
					unset($this->_data['aspect_ratio']);

					return true;
			}

			return false;
		}

		public function watermark(string $watermark, string $align_x = 'RIGHT', string $align_y = 'BOTTOM', int $margin = 5): ?bool {

			$align_x = strtoupper($align_x);
			$align_y = strtoupper($align_y);
			settype($margin, 'integer');

			if (!is_file($watermark)) {
				throw new Exception("Cannot load watermark as file is missing ($watermark)");
			}

			if (!$this->_image) {
				$this->load();
			}

			switch ($this->_library) {

				case 'imagick':

					try {

						$_watermark = new imagick();
						$_watermark->readImage($watermark);

						if ($_watermark->getImageWidth() > round($this->width/5) || $_watermark->getImageHeight() > round($this->height/5)) {
							$_watermark->thumbnailImage(round($this->width/5), round($this->height/5), true);
						}

						switch ($align_x) {

							case 'LEFT':
								$offset_x = $margin;
								break;

							case 'CENTER':
								$offset_x = round(($this->width - $_watermark->getImageWidth()) / 2);
								break;

							case 'RIGHT':
							default:
								$offset_x = $this->width - $_watermark->getImageWidth() - $margin;
								break;
						}

						switch (strtoupper($align_y)) {

							case 'TOP':
								$offset_y = $margin;
								break;

							case 'CENTER':
							case 'MIDDLE':
								$offset_y = round(($this->height - $_watermark->getImageHeight()) / 2);
								break;

							case 'BOTTOM':
							default:
								$offset_y = $this->height - $_watermark->getImageHeight() - $margin;
								break;
						}

						return $this->_image->compositeImage($_watermark, imagick::COMPOSITE_OVER, $offset_x, $offset_y);

					} catch (\ImagickException $e) {
						throw new Exception("Error applying watermark ($watermark)");
					}

					break;

				case 'gd':

					if ($this->type == 'svg') {
						return false;
					}

					$_watermark = new ent_image($watermark, $this->_library);

					// Return false on no image
					if (!$_watermark->type) {
						throw new Exception("Watermark file is not a valid image ($watermark)");
					}

					// Load watermark
					$_watermark->load();

					// Check if watermark is a PNG file
					if ($_watermark->type != 'png') {
						trigger_error("Watermark file is not a PNG image ($watermark)", E_USER_NOTICE);
					}

					// Shrink a large watermark
					$_watermark->resample(round($this->width/5), round($this->height/5), 'FIT_ONLY_BIGGER');

					// Align watermark and set horizontal offset
					switch (strtoupper($align_x)) {

						case 'LEFT':
							$offset_x = $margin;
							break;

						case 'CENTER':
							$offset_x = round(($this->width - $_watermark->width) / 2);
							break;

						case 'RIGHT':
						default:
							$offset_x = $this->width - $_watermark->width - $margin;
							break;
					}

					// Align watermark and set vertical offset
					switch (strtoupper($align_y)) {

						case 'TOP':
							$offset_y = $margin;
							break;

						case 'MIDDLE':
							$offset_y = round(($this->height - $_watermark->height) / 2);
							break;

						case 'BOTTOM':
						default:
							$offset_y = $this->height - $_watermark->height - $margin;
							break;
					}

					// Create the watermarked image
					$result = ImageCopy($this->_image, $_watermark->_image, $offset_x, $offset_y, 0, 0, $_watermark->width, $_watermark->height);

					// Free memory
					if (PHP_VERSION_ID < 80000) {
						ImageDestroy($_watermark->_image);
					}

					return $result;
			}
		}

		public function write(string $destination, int $quality = 90, bool $interlaced = false): ?bool {
			trigger_error(__CLASS__.'->write() is deprecated. Instead, use '.__CLASS__.'->save()', E_USER_DEPRECATED);
			return $this->save($destination, $quality, $interlaced);
		}

		public function save(string $destination = '', int $quality = 90, bool $interlaced = false): ?bool {

			settype($quality, 'integer');
			settype($interlaced, 'boolean');

			if (!$destination) {
				$destination = $this->_file;
			}

			if (is_file($destination)) {
				throw new Exception("Destination already exists ($destination)");
			}

			if (is_dir($destination)) {
				throw new Exception("Destination is a folder ($destination)");
			}

			if (!is_writable(dirname($destination))) {
				throw new Exception("Destination is not writable ($destination)");
			}

			$type = strtolower(pathinfo($destination, PATHINFO_EXTENSION));

			$destination = preg_replace('#^storage://#', FS_DIR_STORAGE, $destination);
			$destination = preg_replace('#^app://#', FS_DIR_APP, $destination);

			if (!$type) {
				$type = $this->type;
			}

			if (!preg_match('#^(avif|gif|jpe?g|jxl|png|webp|svg)$#i', $type)) {
				throw new Exception("Unknown image format ($type)");
			}

			if ($this->type == 'svg' && $type == 'svg') {
				return copy($this->_file, $destination);
			}

			if (!$this->_image) {
				$this->load();
			}

			switch ($this->_library) {

				case 'imagick':

					if ($this->_image->getImageDepth() > 16) {
						$this->_image->setImageDepth(16);
					}

					// Get the EXIF orientation of the image
					$orientation = $this->_image->getImageOrientation();

					// Determine the rotation angle based on orientation
					switch ($orientation) {

						case Imagick::ORIENTATION_TOPRIGHT:
							$this->_image->rotateImage('none', 90);
							break;

						case Imagick::ORIENTATION_BOTTOMRIGHT:
							$this->_image->rotateImage('none', 180);
							break;

						case Imagick::ORIENTATION_BOTTOMLEFT:
							$this->_image->rotateImage('none', -90);
							break;
					}

					// Fix the orientation so that the image displays correctly
					$this->_image->setImageOrientation(Imagick::ORIENTATION_TOPLEFT);

					switch ($type) {

						case 'avif':
							if (!in_array('AVIF', $this->_image->queryFormats())) {
								return $this->save(preg_replace('#\.avif$#i', '.jpg', $destination), $quality, $interlaced);
							}
							break;

						case 'jpg':
							$this->_image->setImageCompression(Imagick::COMPRESSION_JPEG);
							break;

						case 'webp':
							if (!in_array('WEBP', $this->_image->queryFormats())) {
								return $this->save(preg_replace('#\.webp$#i', '.jpg', $destination), $quality, $interlaced);
							}
							break;

						case 'jxl':
							if (!in_array('JXL', $this->_image->queryFormats())) {
								return $this->save(preg_replace('#\.jxl$#i', '.jpg', $destination), $quality, $interlaced);
							}
							break;

						default:
							$this->_image->setImageCompression(Imagick::COMPRESSION_ZIP);
							break;
					}

					$this->_image->setImageCompressionQuality((int)$quality);

					if ($interlaced) {
						$this->_image->setInterlaceScheme(Imagick::INTERLACE_PLANE);
					}

					return $this->_image->writeImage($type.':'.$destination);

					break;

				case 'gd':

					if ($this->type == 'svg') {
						if ($type != 'svg') {
							throw new Exception('GD2 does not support converting svg to $type. Instead, enable Imagick for PHP.');
						} else {
							return copy($this->_file, $destination);
						}
					}

					if ($type == 'avif' && !function_exists('ImageAVIF')) {
						return $this->save(preg_replace('#\.avif$#i', '.jpg', $destination), $quality, $interlaced);
					}

					if ($type == 'webp' && !function_exists('ImageWebP')) {
						return $this->save(preg_replace('#\.webp$#i', '.jpg', $destination), $quality, $interlaced);
					}

					if ($type == 'jxl' && !function_exists('ImageJXL')) {
						return $this->save(preg_replace('#\.jxl$#i', '.jpg', $destination), $quality, $interlaced);
					}

					// Only a JPEG carries the EXIF data that holds the orientation.
					// Asking for it on any other format raises a warning.
					if (function_exists('exif_read_data') && $this->type == 'jpg') {

						// Get the EXIF data of the image
						$exif = exif_read_data($this->_file);

						// Check if orientation data exists
						if (isset($exif['Orientation'])) {
							$orientation = $exif['Orientation'];

							// Determine the rotation angle based on orientation
							switch ($orientation) {

								case 3:
									$this->_image = ImageRotate($this->_image, 180, 0);
									break;

								case 6:
									$this->_image = ImageRotate($this->_image, -90, 0);
									break;

								case 8:
									$this->_image = ImageRotate($this->_image, 90, 0);
									break;
							}
						}
					}

					$new_image = ImageCreateTrueColor($this->width, $this->height);

					if (in_array($type, ['avif', 'jxl', 'png', 'webp'])) {
						ImageAlphaBlending($new_image, true);
						ImageSaveAlpha($new_image, true);
					}

					ImageFill($new_image, 0, 0, ImageColorAllocateAlpha($new_image, $this->_whitespace[0], $this->_whitespace[1], $this->_whitespace[2], 0));
					ImageCopy($new_image, $this->_image, 0, 0, 0, 0, $this->width, $this->height);

					if ($type == 'gif') {
						ImageTrueColorToPalette($new_image, false, 255);
					}

					if ($interlaced) {
						ImageInterlace($new_image, true);
					}

					switch ($type) {

						case 'avif':
							$result = ImageAVIF($new_image, $destination);
							break;

						case 'gif':
							$result = ImageGIF($new_image, $destination);
							break;

						case 'jpg':
							$result = ImageJPEG($new_image, $destination, $quality);
							break;

						case 'png':
							$result = ImagePNG($new_image, $destination);
							break;

						case 'webp':
							$result = ImageWebP($new_image, $destination, $quality);
							break;

						case 'jxl':
							$result = ImageJXL($new_image, $destination, $quality);
							break;

						default:
							throw new Exception('Unknown output format');
					}

					if (PHP_VERSION_ID < 80000) {
						ImageDestroy($new_image);
					}

					return $result;
			}
		}
	}
