waitFor('jQuery', ($) => {

	function escapeHtml(s) {
		return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
	}

	function escapeRegex(s) {
		return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
	}

	function highlight(text, query) {
		const escaped = escapeHtml(text);
		if (!query) return escaped;
		const regex = new RegExp('(' + escapeRegex(query) + ')', 'ig');
		return escaped.replace(regex, '<u>$1</u>');
	}

	// Filter
	$('#sidebar input[name="filter"]').on({

		'input': function(){

			const query = $(this).val();
			const q = query.toLowerCase();
			const $menu = $('#sidebar-menu');

			// Restore any previously highlighted text
			$menu.find('.name').each(function() {
				const $name = $(this);
				if ($name.data('original') !== undefined) {
					$name.text($name.data('original'));
				}
			});

			// Reset visibility
			$menu.find('.app, .doc, .group').css('display', '');
			$menu.find('.docs').removeClass('filtered');

			if (!query) {
				return;
			}

			$menu.find('.app').each(function() {

				const $app = $(this);
				const $appLink = $app.children('a');
				const $docsList = $app.children('.docs');
				const $docs = $docsList.find('.doc');

				const appMatches = $appLink.text().toLowerCase().includes(q);

				let hasMatchingDoc = false;
				$docs.each(function() {
					if ($(this).text().toLowerCase().includes(q)) {
						hasMatchingDoc = true;
						return false;
					}
				});

				if (appMatches) {
					// Direct app name match: show app with all its docs expanded
					$app.show();
					$docsList.addClass('filtered');
					$docs.show();
				} else if (hasMatchingDoc) {
					// Only doc(s) match: show app and only matching docs
					$app.show();
					$docsList.addClass('filtered');
					$docs.each(function() {
						if ($(this).text().toLowerCase().includes(q)) {
							$(this).show();
						} else {
							$(this).hide();
						}
					});
				} else {
					$app.hide();
				}
			});

			// Hide groups that ended up with no visible apps
			$menu.find('.group').each(function() {
				const $group = $(this);
				const hasVisible = $group.find('.app').filter(':visible').length > 0;
				$group.css('display', hasVisible ? '' : 'none');
			});

			// Underscore the matching substring inside visible app and doc names
			$menu.find('.app').filter(':visible').find('.name')
				.add($menu.find('.doc').filter(':visible').find('.name'))
				.each(function() {
					const $name = $(this);
					if ($name.data('original') === undefined) {
						$name.data('original', $name.text());
					}
					$name.html(highlight($name.data('original'), query));
				});
		}
	});

	// Toggle docs subset when the disclosure "+" of an app with a `.docs` child is clicked.
	// Clicking the app icon or title follows the app link to its default page.
	// In compact mode icons-only the toggle is hidden by CSS so the link is followed.
	// The app of the current route is expanded server side and can be collapsed the same way.
	$('#sidebar-menu').on('click', '.app > a', function(e) {
		const $app = $(this).closest('.app');
		const $docs = $app.children('.docs');
		if (!$docs.length) return;
		if (!$(e.target).closest('.app-toggle').length) return;
		e.preventDefault();
		$app.toggleClass('expanded');
	});

	// On page load, scroll the sidebar content so the active app is in view (vertically centered).
	$(function() {
		const $content = $('#sidebar .sidebar-content');
		if (!$content.length) return;
		const $active = $content.find('.app.active').first();
		if (!$active.length) return;
		const container = $content[0];
		const el = $active[0];
		const elTop = el.getBoundingClientRect().top - container.getBoundingClientRect().top + container.scrollTop;
		const target = elTop - container.clientHeight / 2 + el.offsetHeight / 2;
		container.scrollTop = Math.max(0, target);
	});

	// Off-canvas drawer
	//
	// On a narrow screen the sidebar stands over the content instead of beside
	// it. The button in the top bar slides it in, and the backdrop, the Escape
	// key and the button itself slide it out again.

	const drawerMode = window.matchMedia('(width < 1024px)');
	const $sidebar = $('#sidebar');
	const $drawerButton = $('#sidebar-drawer-toggle');
	const $drawerBackdrop = $('#sidebar-backdrop');
	const $drawerContent = $('#content');

	let drawerOpen = false;

	if ($sidebar.length && $drawerButton.length) {

		const openDrawer = () => {

			if (drawerOpen) return;
			drawerOpen = true;

			document.body.classList.add('sidebar-open');
			$drawerButton.attr('aria-expanded', 'true');

			// While the drawer stands over the page it is a dialog, and the
			// content behind it is not to be reached
			$sidebar.attr('role', 'dialog').attr('aria-modal', 'true');
			$drawerContent.prop('inert', true);

			// The drawer takes the focus, so the keyboard is in it from the start
			$sidebar[0].focus({preventScroll: true});
		};

		const closeDrawer = (restoreFocus) => {

			if (!drawerOpen) return;
			drawerOpen = false;

			document.body.classList.remove('sidebar-open');
			$drawerButton.attr('aria-expanded', 'false');

			$sidebar.removeAttr('role').removeAttr('aria-modal');
			$drawerContent.prop('inert', false);

			// The button that opened the drawer gets the focus back
			if (restoreFocus) $drawerButton[0].focus({preventScroll: true});
		};

		$drawerButton.on('click', () => {
			if (drawerOpen) closeDrawer(true);
			else openDrawer();
		});

		$drawerBackdrop.on('click', () => closeDrawer(false));

		$(document).on('keydown', (e) => {
			if (e.key !== 'Escape') return;
			closeDrawer(true);
		});

		// The sidebar is a sidebar again when the window grows, so the drawer
		// is closed and the content behind it is free again
		drawerMode.addEventListener('change', (e) => {
			if (e.matches) return;
			closeDrawer(false);
		});
	}
});
