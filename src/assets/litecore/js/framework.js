/*!
	LiteCart v3.0.0 - Superfast, lightweight e-commerce platform built built with for simplicity.
	Link: https://www.litecart.net/
	License: CC-BY-ND-4.0
	Author: T. Almroth, LiteCart AB
*/

// Accordion (.accordion)

waitFor('jQuery', ($) => {
	'use strict';

	$.fn.accordion = function(options) {

		const settings = $.extend({
			active: null, // Index of the item to open on init, null keeps the markup state
			toggle: true, // Allow closing the open item by clicking it again
			multiple: false // Allow more than one item open at a time
		}, options);

		return this.each(function() {

			const $accordion = $(this);

			const openItem = ($item) => {
				$item.addClass('active');
				$item.children('.accordion-header').attr('aria-expanded', 'true');
				$accordion.trigger('accordion:open', [$item]);
			};

			const closeItem = ($item) => {
				$item.removeClass('active');
				$item.children('.accordion-header').attr('aria-expanded', 'false');
				$accordion.trigger('accordion:close', [$item]);
			};

			$accordion.find('.accordion-header').each(function() {

				const $header = $(this);
				const $item = $header.closest('.accordion-item');

				if (!$item.length) return;

				$header.attr({
					role: 'button',
					tabindex: 0,
					'aria-expanded': $item.hasClass('active') ? 'true' : 'false'
				});

				$item.attr('role', 'region');

				const select = () => {

					const is_active = $item.hasClass('active');

					if (is_active && !settings.toggle) return;

					if (!settings.multiple) {
						$accordion.find('.accordion-item.active').each(function() {
							if (this !== $item[0]) closeItem($(this));
						});
					}

					is_active ? closeItem($item) : openItem($item);
				};

				$header.on('click', function(e) {
					e.preventDefault();
					select();
				});

				$header.on('keydown', function(e) {
					if (e.which !== 13 && e.which !== 32) return;
					e.preventDefault();
					select();
				});
			});

			// Restore the open item on re-initialisation, otherwise honour the requested index
			const $initial = settings.active === null
				? $accordion.find('.accordion-item.active').first()
				: $accordion.find('.accordion-item').eq(settings.active);

			$accordion.find('.accordion-item').not($initial).each(function() {
				closeItem($(this));
			});

			if ($initial.length) openItem($initial);
		});
	};

	const init = ($accordion) => {

		const active = $accordion.find('.accordion-item.active').index();

		$accordion.accordion({
			active: active === -1 ? null : active
		});
	};

	$('.accordion').each(function() {
		init($(this));
	});

	$(document).on('ajaxcomplete', function() {
		$('.accordion').each(function() {
			init($(this));
		});
	});

});

/* Minimal waitFor() implementation
 * Calls callback when objectName is defined in the global scope
 * waitTime is the time between retries, in milliseconds (default 50ms)
 * retries is the number of times to retry before giving up (default 100)
 */
window.waitFor = (objectName, callback, waitTime=50, retries=100) => {

	if (typeof(objectName) !== 'string') {
		throw new TypeError('First argument to waitFor() must be a string');
	}

	if (typeof(window[objectName]) !== 'undefined') {
		setTimeout(() => callback(window[objectName]), 0); // Run each callback in its own task

	} else if (retries > 0) {

		setTimeout(() => {
			waitFor(objectName, callback, waitTime, --retries);
		}, waitTime);

	} else {
		console.warn(`waitFor(${objectName}) timed out`);
	}
};

waitFor('jQuery', ($) => {

	// Stylesheet Loader
	$.loadStylesheet = function(url, options, callback, fallback) {

		options = $.extend(options || {}, {
			rel: 'stylesheet',
			href: url,
			cache: true,
			onload: callback,
			onerror: fallback
		});

		$('<link>', options).appendTo('head');
	};

	// JavaScript Loader
	$.loadScript = function(url, options, callback, fallback) {

		options = $.extend(options || {}, {
			method: 'GET',
			dataType: 'script',
			cache: true,
			onload: callback,
			onerror: fallback
		});

		return jQuery.ajax(url, options);
	};

});


/*
	Simplified Carousel with Swipe Support
	Lightweight carousel with essential features
*/

waitFor('jQuery', ($) => {
	'use strict';

	class Carousel {
		constructor(element, options) {
			this.$element = $(element);
			this.$indicators = this.$element.find('.carousel-indicators');
			this.options = $.extend({}, Carousel.DEFAULTS, options);

			this.paused = false;
			this.sliding = false;
			this.interval = null;
			this.touchStartX = 0;

			this.init();
		}

		init() {
			this.$items = this.$element.find('.item');
			this.$active = this.$element.find('.item.active');

			// Event listeners
			this.setupEvents();

			// Start autoplay
			if (this.options.interval) {
				this.cycle();
			}
		}

		setupEvents() {
			// Keyboard navigation
			if (this.options.keyboard) {
				this.$element.on('keydown.carousel', (e) => {
					if (/input|textarea/i.test(e.target.tagName)) return;
					if (e.which === 37) { this.prev(); e.preventDefault(); }
					if (e.which === 39) { this.next(); e.preventDefault(); }
				});
			}

			// Mouse hover
			if (this.options.pause === 'hover') {
				this.$element
					.on('mouseenter.carousel', () => this.pause())
					.on('mouseleave.carousel', () => this.cycle());
			}

			// Touch/swipe
			if (this.options.touch) {
				this.$element[0].addEventListener('touchstart', (e) => {
					if (e.touches.length === 1) {
						this.touchStartX = e.touches[0].clientX;
					}
				}, { passive: true });

				this.$element[0].addEventListener('touchend', (e) => {
					if (e.changedTouches.length === 1) {
						const deltaX = e.changedTouches[0].clientX - this.touchStartX;
						if (Math.abs(deltaX) > 50) {
							deltaX > 0 ? this.prev() : this.next();
						}
					}
				}, { passive: true });
			}
		}

		cycle() {
			this.paused = false;
			if (this.interval) clearInterval(this.interval);
			if (this.options.interval) {
				this.interval = setInterval(() => this.next(), this.options.interval);
			}
			return this;
		}

		pause() {
			this.paused = true;
			if (this.interval) {
				clearInterval(this.interval);
				this.interval = null;
			}
			return this;
		}

		next() {
			if (this.sliding) return this;
			return this.slide('next');
		}

		prev() {
			if (this.sliding) return this;
			return this.slide('prev');
		}

		to(index) {
			const activeIndex = this.$items.index(this.$active);
			if (index < 0 || index >= this.$items.length || index === activeIndex) return this;
			if (this.sliding) return this.$element.one('slid.carousel', () => this.to(index));

			const direction = index > activeIndex ? 'next' : 'prev';
			return this.slide(direction, this.$items.eq(index));
		}

		slide(type, next) {
			const $active = this.$element.find('.item.active');
			const $next = next || this.getNext(type, $active);
			const direction = type === 'next' ? 'left' : 'right';

			if ($next.hasClass('active') || this.sliding) return this;

			// Trigger slide event
			const slideEvent = $.Event('slide.carousel', {
				relatedTarget: $next[0],
				direction: direction
			});
			this.$element.trigger(slideEvent);
			if (slideEvent.isDefaultPrevented()) return this;

			this.sliding = true;
			const wasCycling = this.interval;
			wasCycling && this.pause();

			// Update indicators
			if (this.$indicators.length) {
				this.$indicators.find('.active').removeClass('active');
				const nextIndex = this.$items.index($next);
				$(this.$indicators.children()[nextIndex]).addClass('active');
			}

			// Perform slide
			const slidEvent = $.Event('slid.carousel', {
				relatedTarget: $next[0],
				direction: direction
			});

			if ($.support.transition && this.$element.hasClass('slide')) {
				$next.addClass(type);
				$next[0].offsetWidth; // Force reflow
				$active.addClass(direction);
				$next.addClass(direction);

				$active.one('bsTransitionEnd', () => {
					$next.removeClass([type, direction].join(' ')).addClass('active');
					$active.removeClass(['active', direction].join(' '));
					this.sliding = false;
					setTimeout(() => this.$element.trigger(slidEvent), 0);
				}).emulateTransitionEnd(600);
			} else {
				$active.removeClass('active');
				$next.addClass('active');
				this.sliding = false;
				this.$element.trigger(slidEvent);
			}

			wasCycling && this.cycle();
			return this;
		}

		getNext(direction, active) {
			const activeIndex = this.$items.index(active);
			const isGoingToWrap = (direction === 'prev' && activeIndex === 0) ||
								  (direction === 'next' && activeIndex === this.$items.length - 1);

			if (isGoingToWrap && !this.options.wrap) return active;

			const delta = direction === 'prev' ? -1 : 1;
			const itemIndex = (activeIndex + delta) % this.$items.length;
			return this.$items.eq(itemIndex);
		}
	}

	Carousel.DEFAULTS = {
		interval: 5000,
		pause: 'hover',
		wrap: true,
		keyboard: true,
		touch: true
	};

	// Plugin definition
	function Plugin(option) {
		return this.each(function () {
			const $this = $(this);
			let data = $this.data('carousel');
			const options = $.extend({}, Carousel.DEFAULTS, $this.data(), typeof option === 'object' && option);

			if (!data) $this.data('carousel', (data = new Carousel(this, options)));
			if (typeof option === 'number') data.to(option);
			else if (typeof option === 'string') data[option]();
			else if (options.interval) data.pause().cycle();
		});
	}

	$.fn.carousel = Plugin;
	$.fn.carousel.Constructor = Carousel;

	// Data API
	$(document).on('click.carousel.data-api', '[data-slide]', function (e) {
		const $this = $(this);
		const $target = $($this.attr('data-target') || $this.closest('.carousel'));
		if (!$target.hasClass('carousel')) return;

		const options = $.extend({}, $target.data(), $this.data());
		const slideIndex = $this.attr('data-slide-to');

		if (slideIndex) options.interval = false;
		Plugin.call($target, options);
		if (slideIndex) $target.data('carousel').to(slideIndex);
		e.preventDefault();
	});

	// Arrow controls
	$(document).on('click.carousel.data-api', '[data-slide="prev"]', function (e) {
		const $target = $($(this).attr('data-target') || $(this).closest('.carousel'));
		if (!$target.hasClass('carousel')) return;
		Plugin.call($target, 'prev');
		e.preventDefault();
	});

	$(document).on('click.carousel.data-api', '[data-slide="next"]', function (e) {
		const $target = $($(this).attr('data-target') || $(this).closest('.carousel'));
		if (!$target.hasClass('carousel')) return;
		Plugin.call($target, 'next');
		e.preventDefault();
	});

	$(window).on('load', () => {
		$('[data-ride="carousel"]').each(function () {
			Plugin.call($(this), $(this).data());
		});
	});

});

waitFor('jQuery', ($) => {
	"use strict";

	$.fn.draggable = function(options) {

		$('<style>')
			.html([
				'[draggable="true"] .grabbed { opacity: 0.5; }',
				'[draggable="true"] .grabbable { cursor: ns-resize; }',
			].join('\n')
		).appendTo('head');

		// Default settings
		var settings = $.extend({
			handle: '.grabbable',
			cursor: 'ns-resize',
			direction: 'vertical'
		}, options);

		return this.each(function() {
			var $self = $(this);

			// Add basic styling
			$self.css({
				'position': 'relative',
				'user-select': 'none'
			});

			// Store settings
			$self.data('draggable-settings', settings);

			// Prevent text selection while dragging
			$self.on('dragstart selectstart', function() {
				return false;
			});
		});
	};

	// Global dragging state
	var isDragging = false;
	var dragElement = null;

	// Use event delegation for mouse events to handle dynamic elements
	$(document).on('mousedown', '[draggable="true"] .grabbable', function(e) {
		e.preventDefault();

		var $handle = $(this);
		var $element = $handle.closest('[draggable="true"]');

		// Initialize if needed
		if (!$element.data('draggable-settings')) {
			$element.draggable();
		}

		isDragging = true;
		dragElement = $element;

		$element.addClass('grabbed');
		$element.parent().addClass('dragging');
	});

	$(document).on('mousemove', function(e) {
		if (!isDragging || !dragElement) return;
		e.preventDefault();

		var mouseY = e.pageY;
		var $siblings = dragElement.siblings(':not(.grabbed)');

		$siblings.each(function() {
			var $sibling = $(this);
			var siblingOffset = $sibling.offset();
			var siblingHeight = $sibling.outerHeight();
			var siblingTop = siblingOffset.top;
			var siblingBottom = siblingOffset.top + siblingHeight;

			// Move as soon as mouse enters sibling bounds
			if (mouseY >= siblingTop && mouseY <= siblingBottom) {
				if (dragElement.index() > $sibling.index()) {
					// Moving up - place before sibling
					$sibling.before(dragElement);
				} else if (dragElement.index() < $sibling.index()) {
					// Moving down - place after sibling
					$sibling.after(dragElement);
				}
			}
		});
	});

	$(document).on('mouseup', function(e) {
		if (!isDragging) return;

		isDragging = false;
		if (dragElement) {
			dragElement.removeClass('grabbed');
			dragElement.parent().removeClass('dragging');
			dragElement = null;
		}
	});

	// Initialize existing elements
	$('[draggable="true"]').draggable();
});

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


waitFor('jQuery', ($) => {

	// Inline handlers are blocked when script-src carries a nonce so we use this
	$(document).on('click', '[data-toggle="confirm"]', function(e) {
		if (!window.confirm($(this).data('confirm'))) {
			e.preventDefault();
			e.stopPropagation();
		}
	});

	$(document).on('click', '[data-toggle="history-back"]', function(e) {
		e.preventDefault();
		history.go(-1);
	});

	$(document).on('click', '[data-toggle="close-modal"]', function(e) {
		e.preventDefault();
		$.litebox.close();
	});
});

waitFor('jQuery', ($) => {

	// Form required asterix
	$(':input[required]').closest('.form-group').addClass('required');

	// Dropdown Select
	function updateDropdownLabel() {

		const $dropdown = $(this).closest('.dropdown');

		values = [];

		$dropdown.find(':input:checked').each(function() {

			let name;

			if ($(this).data('name')) {
				name = $(this).data('name');
			} else {
				name = $(this).parent().text();
			}

			if ($(this).is(':checkbox')) {
				values.push(name);
			} else {
				values = [name];
			}
		});

		if (values.length === 0) {
			values = [$dropdown.data('placeholder')];
		}

		$dropdown.find('.form-select').text( values.join(', ') );
		$dropdown.removeClass('open');
	}

	$('.dropdown .form-select + .dropdown-menu :input').on('input', updateDropdownLabel);

	// Initialize dropdown labels on page load by calling the handler directly,
	// without dispatching input events (which would trigger other listeners).
	$('.dropdown .form-select + .dropdown-menu :input').each(updateDropdownLabel);

	// Input Number Decimals
	$('body').on('change', 'input[type="number"][data-decimals]', function() {
		var value = parseFloat($(this).val()),
			decimals = $(this).data('decimals');
		if (decimals != '') {
			$(this).val(value.toFixed(decimals));
		}
	});

});

waitFor('jQuery', ($) => {

	// Form Input Tags
	$('input[data-toggle="tags"]').each(function() {

		let $originalInput = $(this);

		let $tagField = $(
			'<div class="form-input">\
				<ul class="tokens">\
					<span class="input" contenteditable></span>\
				</ul>\
			</div>'
		);

		$tagField.tags = [];

		$tagField.add = function(input){

			input = input.trim();

			if (!input) return;

			if ($.inArray(input, $tagField.tags) !== -1) return;

			$tagField.tags.push(input);

			let $tag = $(
				'<li class="tag">\
					<span class="value"></span>\
					<span class="remove">x</span>\
				</li>');

			$('.value', $tag).text(input);
			$('.input', $tagField).before($tag);

			$tagField.trigger('change');
		};

		$tagField.remove = function(input){

			$tagField.tags = $.grep($tagField.tags, function(value) {
				return value != input;
			});

			$('.tag .value', $tagField).each(function() {
				if ($(this).text() == input) {
					$(this).parent('.tag').remove();
				}
			});

			$tagField.trigger('change');
		};

		// Optional remote lookup via data-source
		let source = $originalInput.data('source');

		if (source) {

			let $suggestions = $('<ul class="suggestions"></ul>'),
				xhr = null,
				active = -1,
				timer = null;

			$tagField.append($suggestions);

			$tagField.close = function() {
				active = -1;
				$suggestions.html('').removeClass('open');
			};

			$tagField.search = function(query) {

				if (xhr) xhr.abort();

				$tagField.close();

				if (query.length < 2) return;

				xhr = $.ajax({
					type: 'get',
					url: source,
					dataType: 'json',
					data: {
						query: query,
					},
					success: function(results) {

						if (!$.isArray(results)) return;

						$.each(results, function(i, result) {

							let $option = $('<li></li>');

							$option.text(result.name || result.id || result);
							$option.data('id', result.id || result);

							$suggestions.append($option);
						});

						$suggestions.toggleClass('open', !!$suggestions.children().length);
					},
				});
			};

			$tagField.on('input', '.input', function() {
				let query = $(this).text();
				clearTimeout(timer);
				timer = setTimeout(function() {
					$tagField.search(query.trim());
				}, 250);
			});

			$tagField.on('keydown', '.input', function(e) {

				if (!$suggestions.hasClass('open')) return;

				let $options = $suggestions.children();

				switch (e.which) {

					case 38: // Arrow up
						e.preventDefault();
						active = (active <= 0) ? $options.length - 1 : active - 1;
						break;

					case 40: // Arrow down
						e.preventDefault();
						active = (active + 1 >= $options.length) ? 0 : active + 1;
						break;

					case 13: // Enter
						e.preventDefault();
						e.stopImmediatePropagation();
						$options.eq(active).trigger('mousedown');
						return false;

					case 27: // Escape
						e.preventDefault();
						e.stopImmediatePropagation();
						$tagField.close();
						return false;
				}

				$options.removeClass('active');
				$options.eq(active).addClass('active');
			});

			$tagField.on('mousedown', '.suggestions li', function(e) {

				e.preventDefault();

				$tagField.add($(this).data('id'));
				$('.input', $tagField).text('').focus();
				$tagField.close();
			});

			$tagField.on('blur', '.input', function() {
				setTimeout(function() {
					$tagField.close();
				}, 150);
			});
		}

		let tags = $.grep($originalInput.val().split(/\s*,\s*/), function(value) {
			return value;
		});

		$.each(tags, function() {
			$tagField.add(this);
		});

		$tagField.on('keypress', '.input', function(e) {
			if (e.which == 44) { // Comma
				e.preventDefault();
				$tagField.add($(this).text());
				$(this).text('');
				if ($tagField.close) $tagField.close();
			}
		});

		$tagField.on('keydown', '.input', function(e) {
			if (e.which != 13) return;
			e.preventDefault();
			$tagField.add($(this).text());
			$(this).text('');
			if ($tagField.close) $tagField.close();
		});

		$tagField.on('blur', '.input', function() {
			$tagField.add($(this).text());
			$(this).text('');
		});

		$tagField.on('click', '.remove', function(e) {
			$tagField.remove($(this).siblings('.value').text());
		});

		$tagField.on('change', function() {

			$originalInput.val($tagField.tags.join(','));

			// Array-style names post one hidden field per tag
			if (/\[\]$/.test($originalInput.attr('name'))) {

				$originalInput.prop('disabled', true);

				$originalInput.siblings('[data-tags-array]').remove();

				$.each($tagField.tags, function(i, tag) {
					$('<input>', {
						type: 'hidden',
						name: $originalInput.attr('name'),
						'data-tags-array': '1',
						value: tag,
					}).insertAfter($originalInput);
				});
			}
		});

		$originalInput.data('tags', $tagField);

		$(this).hide().after($tagField);
	});

});


waitFor('jQuery', ($) => {
	'use strict';

	// Check if jQuery is available
	if (typeof $ === 'undefined') {
		console.error('Litebox cannot load without jQuery');
		return;
	}

	// Elements that already carry a Litebox click handler
	const attached = new WeakSet();

	class Litebox {
		static id = 0;
		static opened = [];

		static defaults = {
			closeOnClick: 'backdrop',
			enableKeyboard: true,
			//loading: '<div class="litebox-loader"></div>',
			loading: '<div class="loader" style="width: 128px; height: 128px; opacity: 0.5;"></div>',
			persist: false,
			closeIcon: '\u2716', // Unicode for ✖
			seamless: false,
			width: '',
			height: '',
			maxWidth: '',
			maxHeight: '',
			requireWindowWidth: null,
			previousIcon: '\u25C0', // Unicode for ◀
			nextIcon: '\u25B6', // Unicode for ▶
			galleryFadeIn: 100,
			galleryFadeOut: 300
		};

		// Constructor
		constructor($modal, options = {}) {
			this.id = Litebox.id++;

			Object.assign(this, Litebox.defaults, options, { target: $modal });

			this.$instance = $([
				'<dialog class="litebox litebox-loading">',
				`	<div class="litebox-modal${this.seamless ? ' litebox-seamless' : ''}">`,
				`		${this.loading}`,
				'	</div>',
				'</dialog>'
			].join('\n'));

			this._closed = false;
			this._skipCloseEvent = false;

			// Track mousedown and mouseup to ensure both happen outside modal before closing
			let mousedownOutsideModal = false;

			const isOutsideModal = (e) => {
				const $modal = this.$instance.find('.litebox-modal');
				if (!$modal.length) return true;
				const rect = $modal[0].getBoundingClientRect();
				return e.clientX < rect.left || e.clientX > rect.right ||
					e.clientY < rect.top || e.clientY > rect.bottom;
			};

			this.$instance.on('mousedown.litebox', (e) => {
				mousedownOutsideModal = isOutsideModal(e);
			});

			this.$instance.on('mouseup.litebox', (e) => {
				if (mousedownOutsideModal && isOutsideModal(e) && this.closeOnClick === 'backdrop') {
					if ($(e.target).closest('.litebox-previous, .litebox-next').length) return;
					this.close(e);
					e.preventDefault();
				}
			});

			this.$instance.on('click.litebox', (e) => {
				if (e.isDefaultPrevented()) return;
				if (this.closeOnClick === 'anywhere' || $(e.target).is('.litebox-close')) {
					this.close(e);
					e.preventDefault();
				}
			});

			// Escape closes through close() so that beforeClose() can veto it
			this.$instance.on('cancel', (e) => {
				e.preventDefault();
				if (!this.enableKeyboard) return;
				this.close(e);
			});

			// Arrow keys navigate the gallery, unless the focus is in a field or media control
			this.$instance.on('keydown.litebox', (e) => {
				if (!this.enableKeyboard) return;
				if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
				if (e.ctrlKey || e.altKey || e.metaKey || e.shiftKey) return;
				const target = e.target;
				if (target.isContentEditable || /^(INPUT|TEXTAREA|SELECT|VIDEO|AUDIO)$/.test(target.tagName)) return;
				if (!this.$source || this.$source.length < 2) return;
				this.$instance.trigger(e.key === 'ArrowLeft' ? 'previous' : 'next');
				e.preventDefault();
			});

			// The dialog may also be closed by the browser, e.g. by a form with method="dialog"
			this.$instance.on('close', (e) => {
				if (this._skipCloseEvent) {
					this._skipCloseEvent = false;
					return;
				}
				this.handleClose(e);
			});
		}

		// Attach Litebox to elements
		static attach($source, $modal, options = {}) {

			const handler = (e) => {
				const gallery = $(e.currentTarget).data('gallery');
				const $gallerySource = gallery ? $(`[data-gallery="${gallery}"]`) : $source;
				const elementOptions = {
					$source: $gallerySource,
					$currentTarget: $(e.currentTarget),
					...$gallerySource.data(),
					...$(e.currentTarget).data(),
					...options
				};
				const instance = $(e.currentTarget).data('litebox-persisted') || new Litebox($modal, elementOptions);
				if (instance.persist !== false) $(e.currentTarget).data('litebox-persisted', instance);
				$(e.currentTarget).blur();
				instance.open(e);
			};

			$source.on('click', null, handler);
			$source.each((i, el) => attached.add(el));

			return handler;
		}

		// Open the Litebox
		open(e) {

			if ((e?.ctrlKey || e?.shiftKey) || (this.requireWindowWidth && this.requireWindowWidth > $(window).width())) {
				return false;
			}
			if (!this.$instance.parent().length) this.$instance.appendTo('body');
			this._closed = false;
			if ((e && e.isDefaultPrevented()) || this.beforeOpen(e) === false) {
				this.$instance.detach();
				this._closed = true;
				return $.Deferred().reject().promise();
			}

			if (e) e.preventDefault();
			$('body').addClass('litebox-open');
			$('.litebox').removeClass('active');
			this.$instance.addClass('active');

			const $modal = this.getContent();
			if (!$modal) return $.Deferred().reject().promise();

			if (!Litebox.opened.includes(this)) Litebox.opened.push(this);

			const dialog = this.$instance[0];
			if (!dialog.open) {
				try {
					dialog.showModal();
				} catch (err) {
					console.error('Litebox could not be opened', err);
				}
			}

			return $.when($modal)
				.always(($m) => {
					this.setContent($m);
					const { width, height, maxWidth, maxHeight } = this;
					if (width) this.$modal.parent().css('width', width);
					if (height) this.$modal.parent().css('height', height);
					if (maxWidth) this.$modal.parent().css('max-width', maxWidth);
					if (maxHeight) this.$modal.parent().css('max-height', maxHeight);
					this.afterContent(e);
					this.afterOpen(e);
				});
		}

		// Retrieve content based on the target
		getContent() {

			if (this.persist && this.$modal) {
				return this.$modal;
			}

			const parsers = {
				jquery: {
					regex: /^[#.]\w/,
					test: function (el) { return (el instanceof $ && el); },
					process: function (el) {
						const $el = $(el);
						if ($el.is('template')) return $($el[0].content.childNodes).clone(true);
						return this.persist ? $el : $el.clone(true);
					}
				},
				image: {
					regex: /\.(a?png|avif|bmp|gif|ico|jpe?g|jp2|svg|tiff?|webp)(\?\S*)?$/i,
					process: function (url) {
						const deferred = $.Deferred();
						const $img = $('<img>', { src: url, alt: '' });
						$img.on('load', () => deferred.resolve($img));
						$img.on('error', () => deferred.resolve($('<div>Failed to load image</div>')));
						return deferred.promise();
					}
				},
				html: {
					regex: /^\s*<[\w!][^<]*>/,
					process: (html) => $(html)
				},
				iframe: {
					process: function (url) {
						const deferred = $.Deferred();
						const $iframe = $('<iframe/>', { src: url });
						$iframe.on('load', () => {
							$iframe.show().appendTo(this.$instance.find('.litebox-modal'));
							deferred.resolve($iframe);
						});
						return deferred.promise();
					}
				},
				video: {
					regex: /\.(mp4|webm)(\?\S*)?(\?|$)/i,
					process: function (url) {
						const deferred = $.Deferred();
						const ext = url.match(/\.(mp4|webm)(\?|$)/i)?.[1] || 'mp4';
						const $video = $('<video controls>');
						const fail = () => deferred.resolve($('<div>Failed to load video</div>'));
						$video.append($('<source>', { src: url, type: `video/${ext}` }));
						$video.on('loadeddata', () => deferred.resolve($video));
						$video.on('error', fail);
						// A failing source reports the error on itself, not on the video element
						$video.find('source').on('error', fail);
						return deferred.promise();
					}
				},
				youtube: {
					regex: /^(https?:\/\/)?(www\.)?(youtube\.com|youtube-nocookie\.com|youtu\.?be)\//,
					process: function (url) {
						// Improved videoId extraction for various YouTube URL formats
						let videoId = null;
						// youtu.be/VIDEOID
						let match = url.match(/youtu\.be\/([\w-]{11})/);
						if (match) videoId = match[1];
						// youtube.com/watch?v=VIDEOID
						if (!videoId) {
							match = url.match(/[?&]v=([\w-]{11})/);
							if (match) videoId = match[1];
						}
						// youtube.com/embed/VIDEOID
						if (!videoId) {
							match = url.match(/embed\/([\w-]{11})/);
							if (match) videoId = match[1];
						}
						// youtube.com/v/VIDEOID
						if (!videoId) {
							match = url.match(/\/v\/([\w-]{11})/);
							if (match) videoId = match[1];
						}
						// fallback: try to extract last 11-char id
						if (!videoId) {
							match = url.match(/([\w-]{11})/);
							if (match) videoId = match[1];
						}
						const deferred = $.Deferred();
						let $iframe;
						if (videoId) {
							$iframe = $('<iframe/>', {
								src: `https://www.youtube-nocookie.com/embed/${videoId}`,
								allowfullscreen: true,
								style: 'display: none; height: 50vh; aspect-ratio: 16/9;'
							});
						} else {
							$iframe = $('<div>Failed to extract YouTube video ID</div>');
						}
						// Always append to modal before resolving
						this.$instance.find('.litebox-modal').append($iframe);
						if ($iframe.is('iframe')) {
							$iframe.on('load', () => {
								$iframe.show();
								deferred.resolve($iframe);
							});
						} else {
							$iframe.show();
							deferred.resolve($iframe);
						}
						return deferred.promise();
					}
				},
				raw: {
					regex: /\.(log|md|txt)(\?\S*)?(\?|$)/i,
					process: function(url) {
						const deferred = $.Deferred();
						const $content = $('<div>').css({ "white-space": 'pre-wrap', "max-width": '90vw' });
						$.get(url, raw => $content.text(raw)).done(() => deferred.resolve($content)).fail(() => deferred.resolve($('<div>Failed to load file</div>')));
						return deferred.promise();
					}
				},
				ajax: {
					regex: /./,
					process: function (url) {
						const deferred = $.Deferred();
						const $container = $('<div>');
						$container.load(url.replace('#', ' #'), (_, status) => {
							if (status === 'error') deferred.reject();
							else deferred.resolve($container.contents());
						});
						return deferred.promise();
					}
				},
				text: {
					process: function (text) {
						return $('<div>', { text });
					}
				}
			};

			const data = this.target || (this.$currentTarget?.data('target') || this.$currentTarget?.attr('href')) || '';
			let parser = parsers[this.type] || '';

			if (!parser) {
				const target = data;
				for (const name in parsers) {
					parser = parsers[name];
					if (parser.test?.(target) || (parser.regex && target.match?.(parser.regex))) {
						return parser.process.call(this, target);
					}
				}
				console.error(`No content parser found for "${target}"`);
				return false;
			}

			return parser.process.call(this, data);
		}

		// Set the content in the modal
		setContent($modal) {
			this.$instance.removeClass('litebox-loading');
			this.$modal = $modal instanceof $ ? $modal : $($modal);
			this.$modal.show();
			this.$instance.find('.litebox-modal').html(this.$modal);
			if (this.closeIcon) {
				this.$instance.find('.litebox-modal').prepend(
					`<div class="litebox-close">${this.closeIcon}</div>`
				);
			}
		}

		// Before opening the Litebox
		beforeOpen(e) {
			return true;
		}

		// After opening the Litebox
		afterOpen(e) {

			this.$instance.on('next previous', (event) => {
				// A litebox without a gallery has nothing to navigate
				if (!this.$source) return;
				const offset = event.type === 'next' ? 1 : -1;
				this.navigateTo(this.currentIndex() + offset);
			});

			const isTouchAware = 'PointerEvent' in window;

			if (isTouchAware) {
				let startX = 0;
				this.$instance.on('pointerdown', (e) => {
					startX = e.clientX;
				});

				this.$instance.on('pointerup', (e) => {
					const endX = e.clientX;
					const diffX = startX - endX;
					if (Math.abs(diffX) > 30) {
						if (diffX > 0) {
							this.$instance.trigger('next');
						} else {
							this.$instance.trigger('previous');
						}
					}
				});

				this.$instance.addClass('litebox-swipe-aware');
			}

			return true;
		}

		// After setting content
		afterContent(e) {

			this.$instance.find('[autofocus]:not([disabled])').trigger('focus');

			// If the gallery is enabled, and current index is not first, add navigation
			if (this.$source && this.currentIndex() > 0) {
				$(`<div class="litebox-previous"><span>${this.previousIcon}</span></div>`).on('click', (e) => {
					this.$instance.trigger('previous');
					e.preventDefault();
				}).appendTo(this.$instance.find('.litebox-modal'));
			}

			// If the gallery is enabled, and current index is not last, add navigation
			if (this.$source && this.currentIndex() < this.$source.length - 1) {
				$(`<div class="litebox-next"><span>${this.nextIcon}</span></div>`).on('click', (e) => {
					this.$instance.trigger('next');
					e.preventDefault();
				}).appendTo(this.$instance.find('.litebox-modal'));
			}

			return true;
		}

		// Remove closed instances from the opened array
		static pruneOpened(remove) {
			const keep = this.opened.filter(lb => lb !== remove && lb.$instance.closest('body').length > 0);
			this.opened.splice(0, this.opened.length, ...keep);
		}

		// Get the currently open Litebox
		static current() {
			return this.opened[this.opened.length - 1] || null;
		}

		close(e) {

			const deferred = $.Deferred();

			if (this.beforeClose(e) === false) {
				deferred.reject();
			} else {
				const dialog = this.$instance[0];
				if (dialog.open) {
					this._skipCloseEvent = true;
					dialog.close();
				}
				this.handleClose(e);
				deferred.resolve();
			}

			return deferred.promise();
		}

		// Clean up after the dialog is closed, whether by us or by the browser
		handleClose(e) {

			if (this._closed) return;
			this._closed = true;

			Litebox.pruneOpened(this);
			this.$instance.detach();
			this.afterClose(e);
			$('.litebox:not(.active)').last().addClass('active');
			if (!$('.litebox').length) $('body').removeClass('litebox-open');
		}

		beforeClose(e) {
			return true;
		}

		afterClose(e) {
			this.$instance.off('next previous');
		}

		// Get the current slide index
		currentIndex() {
			return this.$source ? this.$source.index(this.$currentTarget) : -1;
		}

		// Navigate to a specific slide
		navigateTo(index) {

			if (!this.$source) {
				console.warn('Gallery navigation is not available');
				return;
			}

			const source = this.$source;
			const len = source.length;
			index = ((index % len) + len) % len;

			this.$instance.addClass('litebox-loading');
			this.$currentTarget = source.eq(index);

			return $.when(
				this.getContent(),
			).always(($newContent) => {
				this.setContent($newContent);
				this.afterContent();
			});
		}
	}

	// jQuery plugin integration
	$.litebox = function (target, options = {}) {
		if (typeof target === 'string') {
			const instance = new Litebox(target, options);
			instance.open();
			return instance;
		}
		if (target instanceof $ || target?.nodeType === 1) {
			const instance = new Litebox($(target), options);
			instance.open();
			return instance;
		}
		console.error('Invalid argument passed to $.litebox. Expected a URL string, a jQuery object or an element.');
	};

	// Expose the Litebox.current method
	$.litebox.current = Litebox.current.bind(Litebox);

	// Expose the Litebox.attach method
	$.litebox.opened = Litebox.opened;

	// Expose the Litebox.close method
	$.litebox.close = function(){
		this.current()?.close();
	}

	$.fn.litebox = function ($modal, options) {
		Litebox.attach(this, $modal, options);
		return this;
	};

	$(() => {

		// Early binding for static elements
		//$('[data-toggle="litebox"], [data-toggle="modal"], [data-toggle="lightbox"]').each(() => {
		//	Litebox.attach(this);
		//});

		// Late binding for dynamically added elements
		$(document).on('click', '[data-toggle="litebox"], [data-toggle="modal"], [data-toggle="lightbox"]', (e) => {
			if (e.isDefaultPrevented()) return;
			const $cur = $(e.currentTarget);
			// Never stack click handlers, the element opens the litebox by itself
			if (attached.has(e.currentTarget)) return;
			const handler = Litebox.attach($cur);
			handler(e);
		});
	});

});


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

waitFor('jQuery', ($) => {

	// Password Visibility
	$(document).on('click', '[data-toggle="password-visibility"]', function() {

		const $input = $(this).prev();
		$input.attr('type', $input.attr('type') == 'password' ? 'text' : 'password');
	});

	// Password Strength
	$('form').on('input', 'input[type="password"][data-toggle="password-strength"]', function() {

		$(this).siblings('meter').remove();

		if (!$(this).val()) return;

		let numbers = ($(this).val().match(/[0-9]/g) || []).length,
			lowercases = ($(this).val().match(/[a-z]/g) || []).length,
			uppercases = ($(this).val().match(/[A-Z]/g) || []).length,
			symbols =   ($(this).val().match(/[^\w]/g) || []).length,
			score = (numbers * 9) + (lowercases * 11.25) + (uppercases * 11.25) + (symbols * 15)
						+ (numbers ? 10 : 0) + (lowercases ? 10 : 0) + (uppercases ? 10 : 0) + (symbols ? 10 : 0),
			meter = $('<meter min="0" low="80" high="120" optimum="150" max="150" value="'+ score +'"></meter>').css({
			position: 'absolute',
			bottom: '-1rem',
			width: '100%',
			height: '1rem'
		});

		$(this).after(meter);
	});

});


waitFor('jQuery', ($) => {

	// jQuery Placeholders by LiteCart
	let Placeholders = [];

	$.fn.Placeholder = function(options){
		this.each(function() {

			this.$element = $(this);

			this.settings = $.extend({
				aspectRatio: "1:1",
			}, options, this.$element.data());

			this.refresh = function(){
				let width = this.$element.width(),
					height = width / this.settings.aspectRatio.replace(/^([0-9]*):[0-9]*$/, '$1') * this.settings.aspectRatio.replace(/^[0-9]*:([0-9]*)$/, '$1');

				width = Math.round(width);
				height = Math.round(height);

				this.$element.text(width + '\u00d7' + height + ' (' +  this.settings.aspectRatio + ')')
					.css('font-size', Math.round(height/10) + 'px')
					.width('100%')
					.height(height);
			};

			this.refresh();

			Placeholders.push(this);
		});
	};

	$('.placeholder').Placeholder();

	$(window).on('resize', function() {
		$.each(Placeholders, function(i, placeholder) {
			placeholder.refresh();
		});
	});

});


// Number Formatting
Number.prototype.toText = function(decimals = 0) {
	var n = this,
		c = decimals,
		d = '.',
		t = ',',
		s = n < 0 ? '-' : '',
		i = parseInt(n = Math.abs(+n || 0).toFixed(c)) + '',
		f = n - i,
		j = (j = i.length) > 3 ? j % 3 : 0;

	return s + (j ? i.substring(0, j) + t : '') + i.substring(j).replace(/(\d{3})(?=\d)/g, '$1' + t) + ((c && f) ? d + Math.abs(f).toFixed(c).slice(2) : '');
};

// Money Formatting
Number.prototype.toMoney = function(auto_decimals = true) {
	var n = this,
		c = _env.currency.decimals || 2,
		d = _env.language.decimal_point || '.',
		t = _env.language.thousands_separator || ',',
		p = _env.currency.prefix || '',
		x = _env.currency.suffix || '',
		s = n < 0 ? '-' : '',
		i = parseInt(n = Math.abs(+n || 0).toFixed(c)) + '',
		f = n - i,
		j = (j = i.length) > 3 ? j % 3 : 0;

	if (auto_decimals && f === 0) {
		c = 0;
	}

	return s + p + (j ? i.substring(0, j) + t : '') + i.substring(j).replace(/(\d{3})(?=\d)/g, '$1' + t) + (c ? d + Math.abs(f).toFixed(c).slice(2) : '') + x;
};

// Escape HTML
String.prototype.escapeHTML = function() {

	let entityMap = {
		'&': '&amp;',
		'<': '&lt;',
		'>': '&gt;',
		'"': '&quot;',
		"'": '&#39;',
		'/': '&#x2F;',
		'`': '&#x60;',
	};

	return this.replace(/[&<>"'\/]/g, function (s) {
		return entityMap[s];
	});
};

// Escape Attribute
String.prototype.escapeAttr = function() {
	return this.escapeHTML().replace(/\r\n?|\n/g, '\\n');
};

// Scroll Up
waitFor('jQuery', ($) => {

	$(window).scroll(function() {
		if ($(this).scrollTop() > 300) {
			$('#scroll-up').fadeIn();
		} else {
			$('#scroll-up').fadeOut();
		}
	});

	$('#scroll-up').on('click', function() {
		$('html, body').animate({scrollTop: 0}, 1000, 'easeOutBounce');
		return false;
	});

});

// Data-Table Toggle Checkboxes
waitFor('jQuery', ($) => {

	// Data-Table Toggle Checkboxes
	$('body').on('click', '.data-table *[data-toggle="checkbox-toggle"], .data-table .checkbox-toggle', function() {
		$(this).closest('.data-table').find('tbody td:first-child :checkbox').each(function() {
			$(this).prop('checked', !$(this).prop('checked')).trigger('change');
		});
		return false;
	});

	$('body').on('click', '.data-table tbody tr', function(e) {
		if ($(e.target).is('a') || $(e.target).closest('a').length) return;
		if ($(e.target).is('.btn, :input, th, .icon-star, .icon-star-o')) return;
		$(this).find(':checkbox, :radio').first().trigger('click');
	});

	// Data-Table Shift Check Multiple Checkboxes
	let lastTickedCheckbox = null;
	$('.data-table td:first-child :checkbox').on('click', function(e) {

		let $chkboxes = $('.data-table td:first-child :checkbox');

		if (!lastTickedCheckbox) {
			lastTickedCheckbox = this;
			return;
		}

		if (e.shiftKey) {
			let start = $chkboxes.index(this);
			let end = $chkboxes.index(lastTickedCheckbox);
			$chkboxes.slice(Math.min(start,end), Math.max(start,end)+ 1).prop('checked', lastTickedCheckbox.checked);
		}

		lastTickedCheckbox = this;
	});

	// Data-Table Sorting (Page Reload)
	$('.table-sortable thead th[data-sort]').on('click', function() {
		let params = {};

		window.location.search.replace(/[?&]+([^=&]+)=([^&]*)/gi, function(str, key, value) {
			params[key] = value;
		});

		params.sort = $(this).data('sort');

		window.location.search = $.param(params);
	});

});

// Tabs (data-toggle="tab")

waitFor('jQuery', ($) => {
	'use strict';

	$.fn.tabs = function(){
		this.each(function() {

			const self = this;
			this.$element = $(this);

			this.$element.find('[data-toggle="tab"]').each(function() {
				const $link = $(this);

				if ($link.data('tabs')) return;

				$link.data('tabs', true);

				$link.on('select', function() {
					self.$element.find('.active').removeClass('active');

					if ($link.hasClass('tab-item')) {
						$link.addClass('active');
					}

					$link.closest('.tab-item').addClass('active');
					$($link.attr('href')).show().siblings().hide();
				});

				$link.on('click', function(e) {
					e.preventDefault();
					history.replaceState(null, null, $link[0].hash);
					$link.trigger('select');
				});
			});

			const activeTab = this.$element.find('.active');

			if (!activeTab.length) {
				this.$element.find('[data-toggle="tab"]').first().trigger('select');
			} else {
				activeTab.trigger('select');
			}
		});
	};

	$('.tabs').tabs();

	if (document.location.hash && document.location.hash.match(/^#tab-/)) {
		$('[data-toggle="tab"][href="' + document.location.hash +'"]').trigger('select');
	}

	$(document).on('ajaxcomplete', function() {
		$('.tabs').tabs();
	});

});


// Polyfill for easeOutBounce
waitFor('jQuery', ($) => {

	$.extend($.easing, {
		easeOutCubic: function (x) {
			return 1 - Math.pow( 1 - x, 3 );
		},
		easeInCubic: function (x) {
			return Math.pow(x, 3);
		},
		easeOutBounce: function (x, t, b, c, d) {
			if ((t/=d) < (1/2.75)) {
				return c*(7.5625*t*t) + b;
			} else if (t < (2/2.75)) {
				return c*(7.5625*(t-=(1.5/2.75))*t + .75) + b;
			} else if (t < (2.5/2.75)) {
				return c*(7.5625*(t-=(2.25/2.75))*t + .9375) + b;
			} else {
				return c*(7.5625*(t-=(2.625/2.75))*t + .984375) + b;
			}
		},
	});

});

/* Minimal waitFor() implementation
	Calls callback when objectName is defined in the global scope
	waitTime is the time between retries, in milliseconds (default 25ms)
	retries is the number of times to retry before giving up (default 200)
 */
window.waitFor = (objectName, callback, waitTime=25, retries=200) => {

	if (typeof(objectName) !== 'string') {
		throw new TypeError('First argument to waitFor() must be a string');
	}

	if (typeof(window[objectName]) !== 'undefined') {
		setTimeout(() => callback(window[objectName]), 0); // Run each callback in its own task

	} else if (retries > 0) {

		setTimeout(() => {
			waitFor(objectName, callback, waitTime, --retries);
		}, waitTime);

	} else {
		console.warn(`waitFor(${objectName}) timed out`);
	}
};
