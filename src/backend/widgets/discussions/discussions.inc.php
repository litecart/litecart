<?php

	$widget_discussions_cache_token = cache::token('widget_discussions_v2', [], 'memory', 43200);
	if (!$discussions = cache::get($widget_discussions_cache_token, 43200, true)) {

		try {

			$discussions = [];

			$client = new http_client();
			$client->timeout = 10;

			$response = $client->call('GET', 'https://www.litecart.net/feeds/discussions.rss', [
				'platform' => PLATFORM_NAME,
				'version' => PLATFORM_VERSION,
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
				throw new Exception('No discussions found');
			}

			foreach ($rss->channel->item as $item) {

				$discussions[] = [
					'title' => (string)$item->title,
					'link' => (string)$item->link,
					'date' => (string)$item->pubDate,
					'author' => (string)$item->author,
					'category' => (string)$item->category,
				];

				if (count($discussions) == 12) break;
			}

		} catch (Exception $e) {
			// Do nothing
		}

		cache::set($widget_discussions_cache_token, $discussions);
	}

?>
<style>
#widget-discussions {
	--widget-accent: #3ba5c6;
	--widget-tone-1: #3ba5c6;
	--widget-tone-2: #7b6cf6;
	--widget-tone-3: #f5a623;
	--widget-tone-4: #87aefd;
	--widget-tone-5: #4dcac3;
}

.dark-mode #widget-discussions {
	--widget-accent: #4e90ad;
}

#widget-discussions .card-header {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 1em;
}

#widget-discussions .card-title {
	display: flex;
	align-items: center;
	gap: .5em;
}

#widget-discussions .widget-icon {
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

#widget-discussions .widget-link {
	display: inline-flex;
	align-items: center;
	gap: .3em;
	font-size: .9em;
	color: var(--default-text-color);
	opacity: .7;
	text-decoration: none;
	white-space: nowrap;
}

#widget-discussions .widget-link:hover {
	color: var(--widget-accent);
	opacity: 1;
	text-decoration: none;
}

#widget-discussions .topics {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
	gap: .75em;
}

#widget-discussions .topic {
	display: flex;
	flex-direction: column;
	gap: .4em;
	padding: .75em 1em;
	border: 1px solid var(--default-border-color);
	border-radius: var(--border-radius);
	transition: border-color .15s ease, background-color .15s ease;
}

#widget-discussions .topic:hover {
	border-color: color-mix(in srgb, var(--widget-accent) 55%, var(--default-border-color));
	background: color-mix(in srgb, var(--widget-accent) 6%, transparent);
}

#widget-discussions .topic-category {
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

#widget-discussions .topic-category:before {
	content: '';
	width: .45em;
	height: .45em;
	border-radius: 50%;
	background: var(--tone);
}

#widget-discussions .tone-1 { --tone: var(--widget-tone-1); }
#widget-discussions .tone-2 { --tone: var(--widget-tone-2); }
#widget-discussions .tone-3 { --tone: var(--widget-tone-3); }
#widget-discussions .tone-4 { --tone: var(--widget-tone-4); }
#widget-discussions .tone-5 { --tone: var(--widget-tone-5); }

#widget-discussions .topic-title {
	display: -webkit-box;
	-webkit-line-clamp: 2;
	-webkit-box-orient: vertical;
	overflow: hidden;
	font-weight: 500;
	line-height: 1.35;
	color: var(--default-text-color);
	text-decoration: none;
}

#widget-discussions .topic-title:hover {
	color: var(--widget-accent);
	text-decoration: none;
}

#widget-discussions .topic-meta {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: .25em .5em;
	font-size: .85em;
	color: var(--default-text-color);
	opacity: .65;
}

#widget-discussions .topic-meta .icon {
	font-size: .95em;
}

#widget-discussions .topic-separator {
	opacity: .5;
}

#widget-discussions .widget-empty {
	padding: 2em 1em;
	text-align: center;
	color: var(--default-text-color);
	opacity: .6;
}

#widget-discussions .widget-empty .icon {
	display: block;
	font-size: 1.75em;
	margin-bottom: .5em;
}
</style>

<article id="widget-discussions" class="widget card">
	<header class="card-header">
		<div class="card-title">
			<span class="widget-icon"><?= f::draw_fonticon('icon-comments') ?></span>
			<?= t('title_most_recent_forum_topics', 'Most Recent Forum Topics') ?>
		</div>

		<a class="widget-link" href="<?= document::href_link('https://www.litecart.net/en/forums/') ?>" target="_blank" rel="noopener noreferrer">
			<?= t('title_view_all', 'View All') ?> <?= f::draw_fonticon('icon-arrow-northeast') ?>
		</a>
	</header>

	<div class="card-body">
		<?php if (!$discussions) { ?>
			<div class="widget-empty">
				<?= f::draw_fonticon('icon-comments') ?>
				<div><?= t('text_no_topics_found', 'No topics found') ?></div>
			</div>
		<?php } else { ?>
			<div class="topics">
				<?php foreach ($discussions as $discussion) {
					$timestamp = strtotime($discussion['date'] ?? '');
				?>
				<div class="topic">
					<?php if (!empty($discussion['category'])) { ?>
						<div class="topic-category tone-<?= (abs(crc32($discussion['category'])) % 5) + 1 ?>">
							<?= f::escape_html($discussion['category']) ?>
						</div>
					<?php } ?>

					<a class="topic-title" href="<?= f::escape_attr($discussion['link']) ?>" target="_blank" rel="noopener noreferrer">
						<?= f::escape_html($discussion['title']) ?>
					</a>

					<div class="topic-meta">
						<?php if (!empty($discussion['author'])) { ?>
							<span><?= f::draw_fonticon('icon-user') ?> <?= f::escape_html($discussion['author']) ?></span>
						<?php } ?>
						<?php if ($timestamp) { ?>
							<span class="topic-separator">&middot;</span>
							<span><?= f::draw_fonticon('icon-clock') ?> <?= f::escape_html(f::datetime_when($timestamp)) ?></span>
						<?php } ?>
					</div>
				</div>
				<?php } ?>
			</div>
		<?php } ?>
	</div>
</article>
