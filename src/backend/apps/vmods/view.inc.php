<?php

	administrator::require_login();

	$_GET['vmod'] = isset($_GET['vmod']) && is_string($_GET['vmod']) ? basename($_GET['vmod']) : '';

	document::$title[] = t('title_view_vmod', 'View vMod');

	breadcrumbs::add(t('title_vMods', 'vMods'), document::ilink(__APP__.'/vmods'));

	try {

		if (empty($_GET['vmod'])) {
			throw new Exception(t('error_must_provide_vmod', 'You must provide a vMod'));
		}

		breadcrumbs::add(t('title_view_vMod', 'View vMod') .' '. f::escape_html($_GET['vmod']), document::ilink());

		$file = 'storage://vmods/' . $_GET['vmod'];

		if (!is_file($file)) {
			throw new Exception(t('error_file_could_not_be_found', 'The file could not be found'));
		}

		$directives = [];

		$xml = simplexml_load_file($file);

		if ($xml->getName() != 'vmod') {
			throw new Exception(t('error_not_a_valid_vmod_file', 'Not a valid vMod file'));
		}

		if (empty($xml->file)) {
			throw new Exception(t('error_no_files_to_modify', 'No files to modify'));
		}

		foreach ($xml->file as $file) {
			$directive = [
				'files' => [],
			];
		}

	} catch (Exception $e) {
		notices::add('errors', $e->getMessage());
		return;
	}

	breadcrumbs::add(basename($_GET['vmod']));
?>
<style>
pre {
	background: #f9f9f9;
	border-radius: 4px;
	overflow: auto;
	max-width: 100%;
	max-height: 400px;
}

.operation {
	border: 1px solid #f3f3f3;
	border-radius: 4px;
	padding: 1em;
	margin-bottom: 1em;
}
</style>

<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= t('title_view_modification', 'View Modification') ?>
		</div>
	</header>

	<div class="card-body">

		<h1><?= $xml->id ?></h1>

		<p><?= t('description_view_vmod', 'Please note: These are the contents of the virtual modification to give you a good understanding of what it does. Do NOT make these changes yourself.') ?></p>

		<ul class="list-unstyled">
			<?php foreach ($xml->file as $file) { ?>
			<li>
				<h2>In <strong><?php if (!empty($file->attributes()['path'])) echo $file->attributes()['path']; ?><?= $file->attributes()['name'] ?></strong>:</h2>

				<?php foreach ($file->operation as $operation) { ?>
				<div class="operation">
					<div class="find">
						** Find **

					<?php if (!empty($operation->attributes()['index'])) echo ' (The following matches: '. $operation->attributes()['index'] .')'; ?>

					<?php if (!empty($operation->find->attributes()['offset-before'])) echo ' (Offset Before: '. $operation->find->attributes()['offset-before'] .')'; ?>
					<?php if (!empty($operation->find->attributes()['offset-after'])) echo ' (Offset After: '. $operation->find->attributes()['offset-after'] .')'; ?>

						<pre><code><?= f::escape_html($operation->find) ?></code></pre>
					</div>

					<div class="insert">
<?= match((string)($operation->attributes()['method'] ?? '')) {
		'replace' => '** Replace with **',
		'before', 'ibefore' => '** Before that, add **',
		'after', 'iafter' => '** After that, add **',
		'top' => '** At the top, add **',
		'bottom' => '** At the bottom, add **',
		'all' => '** Add to all occurrences **',
		default => '** Insert **',
	} ?>
						<pre><code><?= f::escape_html($operation->insert) ?></code></pre>
					</div>
				</div>
				<?php } ?>

			</li>
			<?php } ?>
		</ul>
	</div>
</article>