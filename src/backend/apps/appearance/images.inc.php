<?php

	administrator::require_login();

	document::$title[] = t('title_logotype', 'Logotype');

	breadcrumbs::add(t('title_appearance', 'Appearance'));
	breadcrumbs::add(t('title_logotype', 'Logotype'), document::ilink());

	$images = [
		[
			'id' => 'symbol',
			'name' => t('title_symbol', 'Symbol'),
			'file' => 'storage://images/symbol.svg',
			'extension' => 'svg',
			'mime' => 'image/svg+xml',
			'max' => ['width' => 512, 'height' => 512],
		],
		[
			'id' => 'logotype_svg',
			'name' => t('title_logotype', 'Logotype'),
			'file' => 'storage://images/logotype.svg',
			'extension' => 'svg',
			'mime' => 'image/svg+xml',
			'max' => ['width' => 600, 'height' => 200],
		],
		[
			'id' => 'logotype_png',
			'name' => t('title_logotype', 'Logotype'),
			'file' => 'storage://images/logotype.png',
			'extension' => 'png',
			'mime' => 'image/png',
			'max' => ['width' => 600, 'height' => 200],
		],
		[
			'id' => 'facility',
			'name' => t('title_facility', 'Facility'),
			'file' => 'storage://images/illustration/facility.jpg',
			'extension' => 'jpg',
			'mime' => 'image/jpeg',
			'max' => ['width' => 800, 'height' => 600],
		],
		[
			'id' => 'newsletter',
			'name' => t('title_newsletter', 'Newsletter'),
			'file' => 'storage://images/illustration/newsletter.svg',
			'extension' => 'svg',
			'mime' => 'image/svg+xml',
			'max' => ['width' => 800, 'height' => 600],
		],
		// Add more images as needed
	];

	if (isset($_POST['save'])) {

		try {

			foreach ($images as $image) {

				if (!empty($_FILES[$image['id']])) {

					$img = new ent_image($_FILES[$image['id']]['tmp_name']);

					if (!$img->width) {
						throw new Exception(t('error_invalid_image', 'The image is invalid'));
					}

					$img->resample($image['max']['width'], $image['max']['height'], 'FIT_ONLY_BIGGER');

					if (is_file($image['file'])) {
						unlink($image['file']);
					}

					f::image_delete_cache($image['file']);

					if (!$img->save($image['file'])) {
						throw new Exception(t('error_failed_uploading_image', 'The uploaded image failed saving to disk. Make sure permissions are set.'));
					}
				}
			}

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

?>
<style>
[class*="col-"] {
	align-self: center;
}

.form-label {
	font-weight: 500;
	margin-bottom: .5em;
}

.image-container {
	position: relative;
	background: var(--whitespace-color);
	border: 1px solid var(--default-border-color);
	aspect-ratio: 1 / 1;
	align-content: center;
	margin-bottom: 1em;
	border-radius: var(--border-radius);
	overflow: hidden;
	cursor: pointer;
}

.image-container img {
	border-radius: 0;
}

.image-container .format {
	font-weight: 500;
	position: absolute;
	top: 0;
	inset-inline-end: 0;
	background-color: rgb(0 0 0 / 50%);
	color: #fff;
	padding: 0.5em 1em;
	border-end-start-radius: var(--border-radius);
	font-size: 0.75em;
}

</style>

<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= t('title_images', 'Images') ?>
		</div>
	</header>

	<div class="card-body">
		<?= f::form_begin('images_form', 'post', false, true) ?>

			<div class="grid">
				<?php foreach ($images as $image) { ?>
				<div class="col-md-3">
					<label class="form-group">
						<div class="form-label"><?= $image['name'] ?></div>
						<div class="image-container">
							<div class="format"><?= strtoupper(pathinfo($image['file'], PATHINFO_EXTENSION)) ?></div>
							<img class="thumbnail fit" src="<?= document::href_rlink(is_file($image['file']) ? $image['file'] : 'storage://images/no_image.svg') ?>" data-original="<?= document::href_rlink(is_file($image['file']) ? $image['file'] : 'storage://images/no_image.svg') ?>" alt="<?= f::escape_attr($image['name']) ?>">
						</div>
						<?= f::form_input_file($image['id'], ['accept' => f::escape_attr($image['mime'])]) ?>
					</label>
				</div>
				<?php } ?>
			</div>

			<div class="card-action">
				<?= f::form_button_predefined('cancel') ?>
				<?= f::form_button_predefined('save') ?>
			</div>

		<?= f::form_end() ?>
	</div>
</article>

<script>
	$('input[type="file"]').on('change', function() {
		$form_group = $(this).closest('.form-group');
		if (this.files && this.files[0]) {
			var reader = new FileReader();
			reader.onload = function(e) {
				$form_group.find('img').attr('src', e.target.result);
			}
			reader.readAsDataURL(this.files[0]);
		} else {
			$form_group.find('img').attr('src', $form_group.find('img').data('original') );
		}
	});
</script>