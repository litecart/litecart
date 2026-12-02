<div class="notices" role="status" aria-live="polite" aria-atomic="false">
<?php
	foreach (array_keys($notices) as $type) {
		foreach ($notices[$type] as $notice) {
			echo match($type) {

				'errors' => implode(PHP_EOL, [
					'<div class="notice notice-danger" role="alert">',
					'  <button type="button" class="close" data-dismiss="notice" aria-label="'. f::escape_attr(t('title_close', 'Close')) .'">'. f::draw_fonticon('icon-times', 'aria-hidden="true"') .'</button>',
					'  ' . f::draw_fonticon('icon-exclamation-triangle', 'aria-hidden="true"') . ' <span>' . $notice . '</span>',
					'</div>',
				]),

				'warnings' => implode(PHP_EOL, [
					'<div class="notice notice-warning" role="alert">',
					'  <button type="button" class="close" data-dismiss="notice" aria-label="'. f::escape_attr(t('title_close', 'Close')) .'">'. f::draw_fonticon('icon-times', 'aria-hidden="true"') .'</button>',
					'  ' . f::draw_fonticon('icon-exclamation-triangle', 'aria-hidden="true"') . ' <span>' . $notice . '</span>',
					'</div>',
				]),

				'notices' => implode(PHP_EOL, [
					'<div class="notice notice-default">',
					'  <button type="button" class="close" data-dismiss="notice" aria-label="'. f::escape_attr(t('title_close', 'Close')) .'">'. f::draw_fonticon('icon-times', 'aria-hidden="true"') .'</button>',
					'  ' . f::draw_fonticon('icon-info', 'aria-hidden="true"') . ' <span>' . $notice . '</span>',
					'</div>',
				]),

				'success' => implode(PHP_EOL, [
					'<div class="notice notice-success">',
					'  <button type="button" class="close" data-dismiss="notice" aria-label="'. f::escape_attr(t('title_close', 'Close')) .'">'. f::draw_fonticon('icon-times', 'aria-hidden="true"') .'</button>',
					'  ' . f::draw_fonticon('icon-check', 'aria-hidden="true"') . ' <span>' . $notice . '</span>',
					'</div>',
				]),

				default => implode(PHP_EOL, [
					'<div class="notice notice-default">',
					'  <button type="button" class="close" data-dismiss="notice" aria-label="'. f::escape_attr(t('title_close', 'Close')) .'">'. f::draw_fonticon('icon-info', 'aria-hidden="true"') .'</button>',
					'  ' . f::draw_fonticon('icon-info', 'aria-hidden="true"') . ' <span>' . $notice . '</span>',
					'</div>',
				]),
			};
		}
	}
?>
</div>

<script>
	setTimeout(function() {
		$('.notices').each(function() {
			const $bar = $(this);
			const $dismiss = $bar.find('.notice:not(.notice-danger)');
			// Nothing to dismiss, drop an empty bar
			if (!$dismiss.length) {
				if (!$bar.find('.notice').length) {
					$bar.fadeOut('slow', function() {
						$(this).remove();
					});
				}
				return;
			}
			// Dismiss everything but the error notices
			let pending = $dismiss.length;
			$dismiss.each(function() {
				$(this).fadeOut('slow', function() {
					$(this).remove();
					if (--pending) return;
					// The bar stays as long as it holds a notice
					if ($bar.find('.notice').length) return;
					$bar.fadeOut('slow', function() {
						$(this).remove();
					});
				});
			});
		});
	}, 20000);
</script>