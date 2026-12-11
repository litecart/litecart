<?php

	$draw_menu_item = function($item) {
		return implode(PHP_EOL, [
			'<a class="detailed-listdetailed-list-item'. ($item['active'] ? ' active' : '') . (!empty($item['danger']) ? ' detailed-listdetailed-list-item--danger' : '') .'" href="'. f::escape_attr($item['link']) .'"'. ($item['active'] ? ' aria-current="page"' : '') .'>',
			'	<span class="detailed-list-icon">'. f::draw_fonticon($item['icon']) .'</span>',
			'	<span class="detailed-list-text">',
			'		<span class="detailed-list-title">'. $item['title'] .'</span>',
			'		<span class="detailed-list-description">'. $item['description'] .'</span>',
			'	</span>',
			'	<i class="icon icon-chevron-right detailed-detailed-list-chevron"></i>',
			'</a>',
		]);
	};

?>
<section id="box-account" aria-label="<?= f::escape_attr(t('title_account', 'Account')) ?>">

	<h2 class="title">
		<?= t('title_account', 'Account') ?>
	</h2>

	<nav class="detailed-list" aria-label="<?= f::escape_attr(t('title_account_navigation', 'Account Navigation')) ?>">
		<?php foreach ($menu_items as $item) echo $draw_menu_item($item); ?>
	</nav>

</section>
