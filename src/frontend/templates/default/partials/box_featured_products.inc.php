<article id="box-featured-products" class="card" aria-label="<?= f::escape_attr(t('title_featured_products', 'Featured Products')) ?>">

	<header class="card-header">
		<h2 class="card-title"><?= t('title_featured_products', 'Featured Products') ?></h2>
	</header>

	<div data-toggle="momentum-scroll">
		<ul class="listing products columns scroll-content" role="list">
			<?php foreach ($products as $product) echo '<li role="listitem">' . f::draw_listing_product($product) . '</li>'; ?>
		</ul>
	</div>

</article>