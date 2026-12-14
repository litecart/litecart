// Dropdown
waitFor('jQuery', ($) => {
	'use strict';

	// Close an open dropdown, including any open dropdowns nested inside it
	function closeDropdown($dropdown) {
		$dropdown.removeClass('open');
		$dropdown.find('.dropdown.open').removeClass('open');
		$dropdown.find('[data-toggle="dropdown"]').first().attr('aria-expanded', 'false');
	}

	function toggleOf($dropdown) {
		return $dropdown.find('[data-toggle="dropdown"]').first();
	}

	// Items belonging to this menu only, so a nested menu keeps its own items
	function menuItems($menu) {
		return $menu
			.find('a[href], button:not([disabled]), input:not([disabled]), [tabindex]')
			.filter(function() {
				return $(this).closest('[role="menu"]').is($menu);
			});
	}

	function focusItem($items, index) {

		if (!$items.length) return;

		const $item = $items.eq((index + $items.length) % $items.length);

		$items.attr('tabindex', -1);
		$item.attr('tabindex', 0).trigger('focus');

		// A radio inside a menu moves and selects together
		if ($item.is('input[type="radio"]') && !$item.prop('checked')) {
			$item.prop('checked', true).trigger('change');
		}
	}

	function openMenu($dropdown) {

		$dropdown.addClass('open');
		toggleOf($dropdown).attr('aria-expanded', 'true');

		const $menu = $dropdown.children('[role="menu"]');
		if ($menu.length) focusItem(menuItems($menu), 0);
	}

	// Toggles that open a real menu must be reachable and operable from the keyboard
	$('.dropdown').each(function() {
		const $dropdown = $(this);
		if (!$dropdown.children('[role="menu"]').length) return;

		const $toggle = toggleOf($dropdown);
		if ($toggle.is('a[href], button, input, select, textarea')) return;

		$toggle.attr({ role: 'button', tabindex: 0 });
	});

	$(document).on('click', '.dropdown [data-toggle="dropdown"]', function(e) {
		e.preventDefault();

		let $toggle = $(this);
		let $dropdown = $toggle.closest('.dropdown');
		let $ancestors = $dropdown.parents('.dropdown');

		// Only one dropdown may be open at a time. Ancestors of this dropdown
		// are kept open so that multi-level menus keep working.
		$('.dropdown.open').not($dropdown).not($ancestors).each(function() {
			closeDropdown($(this));
		});

		if ($dropdown.hasClass('open')) {
			closeDropdown($dropdown);
		} else {
			openMenu($dropdown);
		}
	});

	$(document).on('keydown', '.dropdown [data-toggle="dropdown"]', function(e) {

		if (e.key !== 'Enter' && e.key !== ' ' && e.key !== 'Spacebar') return;
		if (!$(this).closest('.dropdown').children('[role="menu"]').length) return;

		e.preventDefault();
		$(this).trigger('click');
	});

	$(document).on('keydown', '.dropdown [role="menu"]', function(e) {

		const $menu = $(this);
		const $items = menuItems($menu);
		if (!$items.length) return;

		const $dropdown = $menu.closest('.dropdown');
		const current = $items.index(document.activeElement);

		switch (e.key) {

			case 'ArrowDown':
				e.preventDefault();
				focusItem($items, current + 1);
				break;

			case 'ArrowUp':
				e.preventDefault();
				focusItem($items, current < 0 ? 0 : current - 1);
				break;

			case 'Home':
				e.preventDefault();
				focusItem($items, 0);
				break;

			case 'End':
				e.preventDefault();
				focusItem($items, -1);
				break;

			case 'Escape':
				e.preventDefault();
				closeDropdown($dropdown);
				toggleOf($dropdown).trigger('focus');
				break;

			case 'Tab':
				closeDropdown($dropdown);
				break;
		}
	});

	$(document).on('click', '.dropdown-item a, .dropdown-item button, .dropdown-item input[type="radio"]', function(e) {
		// Dropdown toggles are handled by the handler above
		if ($(e.target).closest('[data-toggle="dropdown"]').length) return;

		let $dropdown = $(this).closest('.dropdown');
		closeDropdown($dropdown);
		$dropdown.parents('.dropdown').each(function() {
			closeDropdown($(this));
		});
	});

	$(document).on('change', '.dropdown :input', function(e) {

		let $dropdown = $(this).closest('.dropdown');
		let $toggle = $dropdown.find('.dropdown-toggle').filter('.form-select').first();
		if (!$toggle.length) return;

		let values = [];
		$dropdown.find(':input:checked').each(function() {
			values.push( $(this).parent().text().trim() );
		});

		if (!values.length) {
			values.push( $toggle.data('placeholder') );
		}

		$toggle.text(values.join(', '));
	});

	// Close open dropdowns when clicking outside of them
	$(document).on('click', function(e) {

		let $target = $(e.target);

		$('.dropdown.open').each(function() {

			let $dropdown = $(this);

			// Keep the dropdown open when the click landed inside it, or inside
			// a dropdown nested within it.
			if ($dropdown.is($target) || $dropdown.has($target).length) return;

			closeDropdown($dropdown);
		});
	});

});
