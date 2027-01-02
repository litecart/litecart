// Off-Canvas Sidebar (data-toggle="offcanvas")
waitFor('jQuery', ($) => {

	const close = function() {
		$('.navbar.expanded').removeClass('expanded');
		$('body').removeClass('offcanvas-open').css('overflow', '');
		$('[data-toggle="offcanvas"]').attr('aria-expanded', false);
	};

	$('[data-toggle="offcanvas"]').on('click', function() {
		const $navbar = $(this).closest('.navbar');
		const $button = $(this);
		$navbar.toggleClass('expanded');
		const isExpanded = $navbar.hasClass('expanded');
		$('body').toggleClass('offcanvas-open', isExpanded);
		$('body').css('overflow', isExpanded ? 'hidden' : '');
		$button.attr('aria-expanded', isExpanded);
	});

	$(document).on('click', '#navbar-backdrop', close);

	$(document).on('keydown', function(e) {
		if (e.key === 'Escape' && $('body').hasClass('offcanvas-open')) {
			close();
		}
	});

});