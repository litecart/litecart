<main id="main" class="container">
	<div id="content">
		{{notices}}

		<article id="box-brands" class="card" aria-label="<?= f::escape_attr(t('title_brands', 'Brands')) ?>">

			<header class="card-header">
				<h1 class="card-title"><?= t('title_brands', 'Brands') ?></h1>
			</header>

			<div class="card-body">
				<ul class="listing brands" role="list">

					<?php foreach ($brands as $brand) { ?>
					<li class="brand" role="listitem">
						<a class="link" href="<?= f::escape_html($brand['link']) ?>" aria-label="<?= f::escape_attr($brand['name']) ?>">
							<?php //echo f::draw_thumbnail($brand['image'], 320, 100, 'fit', 'alt="'. f::escape_attr($brand['name']) .'"'); ?>
							<div class="caption"><?= f::escape_html($brand['name']) ?></div>
						</a>
					</li>
					<?php } ?>

				</ul>
			</div>
		</article>
	</div>
</main>
