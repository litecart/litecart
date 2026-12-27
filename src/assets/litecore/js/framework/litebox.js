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
