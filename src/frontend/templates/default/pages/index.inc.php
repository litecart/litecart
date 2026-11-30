<main id="main" class="container">
	<div id="content">
		{{notices}}

		<div class="grid">

			<?php if ($jumbotron = f::draw_banner('jumbotron')) { ?>
			<div id="box-jumbotron" class="col-12">
				<?= $jumbotron ?>
			</div>
			<?php } ?>

			<div class="col-12 col-md-4">
				<?= f::draw_banner('left') ?>
			</div>

			<div class="col-6 col-md-4">
				<?= f::draw_banner('middle') ?>
			</div>

			<div class="col-6 col-md-4">
				<?= f::draw_banner('right') ?>
			</div>
		</div>

		<?php include stream_app::resolve('app://frontend/partials/box_categories.inc.php'); ?>

		<?php include stream_app::resolve('app://frontend/partials/box_featured_products.inc.php'); ?>

		<?php include stream_app::resolve('app://frontend/partials/box_campaign_products.inc.php'); ?>

		<?php include stream_app::resolve('app://frontend/partials/box_popular_products.inc.php'); ?>

		<?php include stream_app::resolve('app://frontend/partials/box_latest_products.inc.php'); ?>

		<?php include stream_app::resolve('app://frontend/partials/box_brand_logotypes.inc.php'); ?>
	</div>
</main>

<?php include stream_app::resolve('app://frontend/partials/box_newsletter_subscribe.inc.php'); ?>
