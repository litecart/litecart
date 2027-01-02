waitFor('jQuery', $ => {

	$(document).on('click', 'button[name="add_to_favorites"], button[name="remove_from_favorites"]', function(e) {
		e.preventDefault();

		const $button = $(this),
			$product = $button.closest('[data-id]'),
			adding = $button.attr('name') == 'add_to_favorites';

		if (!$product.length || !$product.data('id')) {
			return;
		}

		$.ajax({
			url: _env.platform.url + 'favorites',
			type: 'post',
			data: adding
				? {add: true, product_id: $product.data('id')}
				: {remove: true, product_id: $product.data('id')},
			cache: false,
			async: true,
			dataType: 'json',
			success: function (result) {
				if (result.status == 'ok') {
					$product.data('in-favorites', result.added ? '1' : '0');
					setFavourite($button, result.added);
				}
			},
		});
	});

	function setFavourite($button, added) {

		const label = added ? $button.data('label-remove') : $button.data('label-add');

		$button
			.attr('name', added ? 'remove_from_favorites' : 'add_to_favorites')
			.attr('aria-pressed', added ? 'true' : 'false');

		if (label) {
			$button
				.attr('title', label)
				.attr('aria-label', label)
				.find('.label').text(label);
		}

		$button.find('.icon')
			.toggleClass('icon-heart', !!added)
			.toggleClass('icon-heart-o', !added)
			.css('color', added ? '#c00' : '');
	}
});
