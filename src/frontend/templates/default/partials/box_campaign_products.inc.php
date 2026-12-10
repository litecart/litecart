<article id="box-campaign-products" class="card" aria-label="<?= f::escape_attr(t('title_campaign_products', 'Campaign Products')) ?>">

	<header class="card-header">
		<h2 class="card-title"><?= t('title_campaign_products', 'Campaign Products') ?></h2>
	</header>

	<div data-toggle="momentum-scroll">
		<ul class="listing products columns scroll-content" role="list">
			<?php foreach ($products as $product) echo '<li role="listitem">' . f::draw_listing_product($product) . '</li>'; ?>
		</ul>
	</div>

</article>