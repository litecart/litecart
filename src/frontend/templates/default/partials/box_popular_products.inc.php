<article id="box-popular-products" class="card">

	<header class="card-header">
		<h2 class="card-title"><?= t('title_popular_products', 'Popular Products') ?></h2>
	</header>

	<div data-toggle="momentum-scroll">
		<div class="listing products columns scroll-content">
			<?php foreach ($products as $product) echo f::draw_listing_product($product); ?>
		</div>
	</div>

</article>