<?php

	$widget_addons_cache_token = cache::token('widget_addons_v2', [], 'memory', 43200);
	if (!$addons = cache::get($widget_addons_cache_token, 43200, true)) {

		try {

			$addons = [];

			$client = new http_client();
			$client->timeout = 10;

			$response = $client->call('POST', 'https://www.litecart.net/feeds/addons', [
				'platform' => PLATFORM_NAME,
				'version' => PLATFORM_VERSION,
				'name' => settings::get('store_name'),
				'email' => settings::get('store_email'),
				'language_code' => settings::get('store_language_code'),
				'country_code' => settings::get('store_country_code'),
				'url' => document::ilink('f:'),
			]);

			if (!$response) {
				throw new Exception('No response');
			}

			libxml_use_internal_errors(true);
			libxml_clear_errors();
			$rss = simplexml_load_string($response);

			foreach (libxml_get_errors() as $error) {
				throw new Exception($error->message);
			}

			if (!$rss) {
				throw new Exception('Could not parse feed');
			}

			if (empty($rss->channel->item)) {
				throw new Exception('No addons found');
			}

			foreach ($rss->channel->item as $item) {

				$addons[] = [
					'title' => (string)$item->title,
					'description' => (string)$item->description,
					'link' => (string)$item->link,
					'category' => (string)$item->category,
					'date' => (string)$item->pubDate,
				];

				if (count($addons) == 12) break;
			}

		} catch (Exception $e) {
			// Do nothing
		}

		cache::set($widget_addons_cache_token, $addons);
	}

?>
<style>
#widget-addons {
	--widget-accent: #4dcac3;
	--widget-tone-1: #4dcac3;
	--widget-tone-2: #3ba5c6;
	--widget-tone-3: #7b6cf6;
	--widget-tone-4: #f5a623;
	--widget-tone-5: #87aefd;
}

.dark-mode #widget-addons {
	--widget-accent: #4dcac3;
}

#widget-addons .card-header {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 1em;
}

#widget-addons .card-title {
	display: flex;
	align-items: center;
	gap: .5em;
}

#widget-addons .widget-icon {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 1.6em;
	height: 1.6em;
	border-radius: var(--border-radius);
	background: color-mix(in srgb, var(--widget-accent) 16%, transparent);
	color: var(--widget-accent);
	font-size: 1.1em;
}

#widget-addons .widget-link {
	display: inline-flex;
	align-items: center;
	gap: .3em;
	font-size: .9em;
	color: var(--default-text-color);
	opacity: .7;
	text-decoration: none;
	white-space: nowrap;
}

#widget-addons .widget-link:hover {
	color: var(--widget-accent);
	opacity: 1;
	text-decoration: none;
}

#widget-addons .addons {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
	gap: .75em;
}

#widget-addons .addon {
	display: flex;
	flex-direction: column;
	gap: .4em;
	padding: .75em 1em;
	border: 1px solid var(--default-border-color);
	border-radius: var(--border-radius);
	transition: border-color .15s ease, background-color .15s ease;
}

#widget-addons .addon:hover {
	border-color: color-mix(in srgb, var(--widget-accent) 55%, var(--default-border-color));
	background: color-mix(in srgb, var(--widget-accent) 6%, transparent);
}

#widget-addons .addon-category {
	display: inline-flex;
	align-items: center;
	gap: .4em;
	font-size: .78em;
	font-weight: 600;
	letter-spacing: .04em;
	text-transform: uppercase;
	color: var(--default-text-color);
	opacity: .65;
}

#widget-addons .addon-category:before {
	content: '';
	width: .45em;
	height: .45em;
	border-radius: 50%;
	background: var(--tone);
}

#widget-addons .tone-1 { --tone: var(--widget-tone-1); }
#widget-addons .tone-2 { --tone: var(--widget-tone-2); }
#widget-addons .tone-3 { --tone: var(--widget-tone-3); }
#widget-addons .tone-4 { --tone: var(--widget-tone-4); }
#widget-addons .tone-5 { --tone: var(--widget-tone-5); }

#widget-addons .addon-title {
	display: -webkit-box;
	-webkit-line-clamp: 2;
	-webkit-box-orient: vertical;
	overflow: hidden;
	font-weight: 500;
	line-height: 1.35;
	color: var(--default-text-color);
	text-decoration: none;
}

#widget-addons .addon-title:hover {
	color: var(--widget-accent);
	text-decoration: none;
}

#widget-addons .addon-description {
	display: -webkit-box;
	-webkit-line-clamp: 2;
	-webkit-box-orient: vertical;
	overflow: hidden;
	font-size: .9em;
	line-height: 1.35;
	color: var(--default-text-color);
	opacity: .7;
}

#widget-addons .addon-meta {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: .25em .5em;
	font-size: .85em;
	color: var(--default-text-color);
	opacity: .65;
}

#widget-addons .addon-meta .icon {
	font-size: .95em;
}

#widget-addons .widget-empty {
	padding: 2em 1em;
	text-align: center;
	color: var(--default-text-color);
	opacity: .6;
}

#widget-addons .widget-empty .icon {
	display: block;
	font-size: 1.75em;
	margin-bottom: .5em;
}
</style>

<article id="widget-addons" class="widget card">
	<header class="card-header">
		<div class="card-title">
			<span class="widget-icon"><?= f::draw_fonticon('icon-cube') ?></span>
			<?= t('title_latest_addons', 'Latest Add-ons') ?>
		</div>

		<a class="widget-link" href="<?= document::href_link('https://www.litecart.net/en/addons/') ?>" target="_blank" rel="noopener noreferrer">
			<?= t('title_view_all', 'View All') ?> <?= f::draw_fonticon('icon-arrow-northeast') ?>
		</a>
	</header>

	<div class="card-body">
		<?php if (!$addons) { ?>
			<div class="widget-empty">
				<?= f::draw_fonticon('icon-cube') ?>
				<div><?= t('text_no_addons_found', 'No add-ons found') ?></div>
			</div>
		<?php } else { ?>
			<div class="addons">
				<?php foreach ($addons as $addon) {
					$timestamp = strtotime($addon['date'] ?? '');
				?>
				<div class="addon">
					<?php if (!empty($addon['category'])) { ?>
						<div class="addon-category tone-<?= (abs(crc32($addon['category'])) % 5) + 1 ?>">
							<?= f::escape_html($addon['category']) ?>
						</div>
					<?php } ?>

					<a class="addon-title" href="<?= f::escape_attr($addon['link']) ?>" target="_blank" rel="noopener noreferrer">
						<?= f::escape_html($addon['title']) ?>
					</a>

					<?php if (!empty($addon['description'])) { ?>
						<div class="addon-description"><?= f::escape_html($addon['description']) ?></div>
					<?php } ?>

					<?php if ($timestamp) { ?>
						<div class="addon-meta">
							<span><?= f::draw_fonticon('icon-clock') ?> <?= f::escape_html(f::datetime_when($timestamp)) ?></span>
						</div>
					<?php } ?>
				</div>
				<?php } ?>
			</div>
		<?php } ?>
	</div>
</article>
