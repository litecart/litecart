<main id="main" class="container">
	<div id="content">
		{{breadcrumbs}}
		{{notices}}

		<article id="box-page" class="card" aria-label="<?= f::escape_attr(!empty($title) ? $title : t('title_page', 'Page')) ?>">
			<div class="card-body">
				<?= $content ?>
			</div>
		</article>
	</div>
</main>
