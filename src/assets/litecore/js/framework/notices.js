waitFor('jQuery', ($) => {

	// Auto-dismiss after 20s, error notices stay until the user dismisses them
	window._noticesTimeoutId = window.setTimeout(function() {
		$('.notices:not(.notices-static)').each(function() {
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

	// Close: alert
	$('body').on('click', '.alert .close', function(e) {
		e.preventDefault();
		$(this).closest('.alert').fadeOut('fast', function() {
			$(this).remove();
		});
	});

	// Close: notice (fade out, then remove)
	$('body').on('click', '.notice .close', function(e) {
		e.preventDefault();
		$(this).closest('.notice').fadeOut(200, function() {
			$(this).remove();
			// Nothing left to dismiss, so cancel the auto-dismiss timer
			if (!$('.notice').length) {
				clearTimeout(window._noticesTimeoutId);
			}
		});
	});

});