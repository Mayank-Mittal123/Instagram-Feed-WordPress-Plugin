(function () {
	'use strict';

	/**
	 * Lightbox modal singleton shared across all carousels on the page.
	 */
	var Lightbox = {
		el: null,
		albumIndex: 0,
		currentItem: null,

		open: function (item) {
			this.close();
			this.currentItem = item;
			this.albumIndex = 0;

			var backdrop = document.createElement('div');
			backdrop.className = 'nhif-lightbox-backdrop';
			backdrop.setAttribute('role', 'dialog');
			backdrop.setAttribute('aria-modal', 'true');

			var dialog = document.createElement('div');
			dialog.className = 'nhif-lightbox-dialog';

			var closeBtn = document.createElement('button');
			closeBtn.type = 'button';
			closeBtn.className = 'nhif-lightbox-close';
			closeBtn.setAttribute('aria-label', 'Close');
			closeBtn.innerHTML = '&times;';
			closeBtn.addEventListener('click', this.close.bind(this));

			var mediaBox = document.createElement('div');
			mediaBox.className = 'nhif-lightbox-media';

			var sidebar = document.createElement('div');
			sidebar.className = 'nhif-lightbox-sidebar';

			if (item.username) {
				var userEl = document.createElement('div');
				userEl.className = 'nhif-lightbox-user';
				userEl.textContent = '@' + item.username;
				sidebar.appendChild(userEl);
			}

			if (item.date) {
				var dateEl = document.createElement('div');
				dateEl.className = 'nhif-lightbox-date';
				dateEl.textContent = item.date;
				sidebar.appendChild(dateEl);
			}

			var captionEl = document.createElement('p');
			captionEl.className = 'nhif-lightbox-caption';
			captionEl.textContent = item.caption || '';
			sidebar.appendChild(captionEl);

			if (item.permalink) {
				var linkEl = document.createElement('a');
				linkEl.className = 'nhif-lightbox-link';
				linkEl.href = item.permalink;
				linkEl.target = '_blank';
				linkEl.rel = 'noopener noreferrer';
				linkEl.textContent = item.is_reel ? 'Open Reel on Instagram' : 'Open Post on Instagram';
				sidebar.appendChild(linkEl);
			}

			dialog.appendChild(closeBtn);
			dialog.appendChild(mediaBox);
			dialog.appendChild(sidebar);
			backdrop.appendChild(dialog);

			backdrop.addEventListener('click', function (e) {
				if (e.target === backdrop) {
					Lightbox.close();
				}
			});

			document.body.appendChild(backdrop);
			document.body.style.overflow = 'hidden';
			this.el = backdrop;
			this.renderMedia(mediaBox);

			this._escHandler = function (e) {
				if (e.key === 'Escape') {
					Lightbox.close();
				}
			};
			document.addEventListener('keydown', this._escHandler);
		},

		renderMedia: function (mediaBox) {
			mediaBox.innerHTML = '';
			var item = this.currentItem;
			if (!item) {
				return;
			}

			var slides = (item.media_type === 'CAROUSEL_ALBUM' && Array.isArray(item.children) && item.children.length > 0)
				? item.children
				: [{ media_type: item.media_type, media_url: item.media_url, thumbnail_url: item.display_image }];

			var active = slides[this.albumIndex] || slides[0];

			if (active.media_type === 'VIDEO' && active.media_url) {
				var video = document.createElement('video');
				video.src = active.media_url;
				video.controls = true;
				video.autoplay = true;
				video.playsInline = true;
				if (active.thumbnail_url) {
					video.poster = active.thumbnail_url;
				}
				mediaBox.appendChild(video);
			} else {
				var img = document.createElement('img');
				img.src = active.media_url || active.thumbnail_url || item.display_image || '';
				img.alt = item.caption || 'Instagram media';
				mediaBox.appendChild(img);
			}

			if (slides.length > 1) {
				var prev = document.createElement('button');
				prev.type = 'button';
				prev.className = 'nhif-album-nav nhif-album-prev';
				prev.innerHTML = '&#8249;';
				prev.addEventListener('click', function () {
					Lightbox.albumIndex = (Lightbox.albumIndex - 1 + slides.length) % slides.length;
					Lightbox.renderMedia(mediaBox);
				});

				var next = document.createElement('button');
				next.type = 'button';
				next.className = 'nhif-album-nav nhif-album-next';
				next.innerHTML = '&#8250;';
				next.addEventListener('click', function () {
					Lightbox.albumIndex = (Lightbox.albumIndex + 1) % slides.length;
					Lightbox.renderMedia(mediaBox);
				});

				var counter = document.createElement('span');
				counter.className = 'nhif-album-counter';
				counter.textContent = (this.albumIndex + 1) + ' / ' + slides.length;

				mediaBox.appendChild(prev);
				mediaBox.appendChild(next);
				mediaBox.appendChild(counter);
			}
		},

		close: function () {
			if (this.el && this.el.parentNode) {
				this.el.parentNode.removeChild(this.el);
			}
			this.el = null;
			this.currentItem = null;
			document.body.style.overflow = '';
			if (this._escHandler) {
				document.removeEventListener('keydown', this._escHandler);
				this._escHandler = null;
			}
		}
	};

	/**
	 * Initialize a single carousel container.
	 */
	function initCarousel(wrapper) {
		if (wrapper.dataset.nhifInitialized === '1') {
			return;
		}
		wrapper.dataset.nhifInitialized = '1';

		var viewport = wrapper.querySelector('.nhif-viewport');
		var track = wrapper.querySelector('.nhif-track');
		var slides = Array.prototype.slice.call(wrapper.querySelectorAll('.nhif-slide'));
		var prevBtn = wrapper.querySelector('.nhif-prev');
		var nextBtn = wrapper.querySelector('.nhif-next');
		var dotsWrap = wrapper.querySelector('.nhif-dots');

		if (!viewport || !track || slides.length === 0) {
			return;
		}

		var cfg = {
			desktop: parseInt(wrapper.dataset.desktop, 10) || 4,
			tablet: parseInt(wrapper.dataset.tablet, 10) || 2,
			mobile: parseInt(wrapper.dataset.mobile, 10) || 1,
			gap: parseInt(wrapper.dataset.gap, 10) || 16,
			autoplay: wrapper.dataset.autoplay === '1',
			speed: parseInt(wrapper.dataset.speed, 10) || 4000,
			loop: wrapper.dataset.loop === '1',
			lightbox: wrapper.dataset.lightbox === '1',
			hoverPlay: wrapper.dataset.hoverPlay === '1'
		};

		var currentIndex = 0;
		var autoplayTimer = null;
		var isPointerDown = false;
		var startX = 0;
		var dragDelta = 0;
		var didDrag = false;

		function getVisibleSlides() {
			var width = window.innerWidth;
			if (width <= 640) {
				return Math.min(cfg.mobile, slides.length);
			}
			if (width <= 1024) {
				return Math.min(cfg.tablet, slides.length);
			}
			return Math.min(cfg.desktop, slides.length);
		}

		function getMaxIndex() {
			return Math.max(0, slides.length - getVisibleSlides());
		}

		function getStepPx() {
			var firstSlide = slides[0];
			if (!firstSlide) {
				return 0;
			}
			return firstSlide.getBoundingClientRect().width + cfg.gap;
		}

		function buildDots() {
			if (!dotsWrap) {
				return;
			}
			dotsWrap.innerHTML = '';
			var maxIdx = getMaxIndex();
			if (maxIdx <= 0) {
				return;
			}
			for (var i = 0; i <= maxIdx; i++) {
				(function (idx) {
					var btn = document.createElement('button');
					btn.type = 'button';
					btn.className = 'nhif-dot-btn' + (idx === currentIndex ? ' is-active' : '');
					btn.setAttribute('aria-label', 'Go to slide ' + (idx + 1));
					btn.addEventListener('click', function () {
						goTo(idx);
					});
					dotsWrap.appendChild(btn);
				})(i);
			}
		}

		function updateUI() {
			var maxIdx = getMaxIndex();
			if (currentIndex > maxIdx) {
				currentIndex = maxIdx;
			}
			var offset = currentIndex * getStepPx();
			track.style.transform = 'translate3d(' + (-offset) + 'px, 0, 0)';

			if (prevBtn) {
				prevBtn.disabled = !cfg.loop && currentIndex <= 0;
			}
			if (nextBtn) {
				nextBtn.disabled = !cfg.loop && currentIndex >= maxIdx;
			}
			if (dotsWrap) {
				var dotBtns = dotsWrap.querySelectorAll('.nhif-dot-btn');
				dotBtns.forEach(function (dot, i) {
					dot.classList.toggle('is-active', i === currentIndex);
				});
			}
		}

		function goTo(index) {
			var maxIdx = getMaxIndex();
			if (maxIdx === 0) {
				currentIndex = 0;
			} else if (index < 0) {
				currentIndex = cfg.loop ? maxIdx : 0;
			} else if (index > maxIdx) {
				currentIndex = cfg.loop ? 0 : maxIdx;
			} else {
				currentIndex = index;
			}
			updateUI();
		}

		function startAutoplay() {
			stopAutoplay();
			if (!cfg.autoplay || getMaxIndex() === 0) {
				return;
			}
			autoplayTimer = setInterval(function () {
				goTo(currentIndex + 1);
			}, cfg.speed);
		}

		function stopAutoplay() {
			if (autoplayTimer) {
				clearInterval(autoplayTimer);
				autoplayTimer = null;
			}
		}

		if (prevBtn) {
			prevBtn.addEventListener('click', function () {
				goTo(currentIndex - 1);
			});
		}
		if (nextBtn) {
			nextBtn.addEventListener('click', function () {
				goTo(currentIndex + 1);
			});
		}

		// Keyboard navigation.
		viewport.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowLeft') {
				e.preventDefault();
				goTo(currentIndex - 1);
			} else if (e.key === 'ArrowRight') {
				e.preventDefault();
				goTo(currentIndex + 1);
			}
		});

		// Touch & Mouse Drag swipe.
		function onDragStart(clientX) {
			isPointerDown = true;
			didDrag = false;
			startX = clientX;
			dragDelta = 0;
			viewport.classList.add('is-dragging');
			stopAutoplay();
		}

		function onDragMove(clientX) {
			if (!isPointerDown) {
				return;
			}
			dragDelta = clientX - startX;
			if (Math.abs(dragDelta) > 6) {
				didDrag = true;
			}
			var baseOffset = currentIndex * getStepPx();
			track.style.transform = 'translate3d(' + (-baseOffset + dragDelta) + 'px, 0, 0)';
		}

		function onDragEnd() {
			if (!isPointerDown) {
				return;
			}
			isPointerDown = false;
			viewport.classList.remove('is-dragging');
			if (Math.abs(dragDelta) > 50) {
				goTo(dragDelta < 0 ? currentIndex + 1 : currentIndex - 1);
			} else {
				updateUI();
			}
			startAutoplay();
		}

		viewport.addEventListener('mousedown', function (e) {
			if (e.button !== 0) {
				return;
			}
			onDragStart(e.clientX);
		});
		window.addEventListener('mousemove', function (e) {
			onDragMove(e.clientX);
		});
		window.addEventListener('mouseup', onDragEnd);

		viewport.addEventListener('touchstart', function (e) {
			if (e.touches.length === 1) {
				onDragStart(e.touches[0].clientX);
			}
		}, { passive: true });
		viewport.addEventListener('touchmove', function (e) {
			if (e.touches.length === 1) {
				onDragMove(e.touches[0].clientX);
			}
		}, { passive: true });
		viewport.addEventListener('touchend', onDragEnd);

		// Hover autoplay pause + Reel video hover preview.
		wrapper.addEventListener('mouseenter', stopAutoplay);
		wrapper.addEventListener('mouseleave', startAutoplay);

		if (cfg.hoverPlay) {
			slides.forEach(function (slide) {
				var video = slide.querySelector('.nhif-hover-video');
				if (!video) {
					return;
				}
				slide.addEventListener('mouseenter', function () {
					var p = video.play();
					if (p && typeof p.catch === 'function') {
						p.catch(function () {});
					}
					slide.classList.add('is-hover-playing');
				});
				slide.addEventListener('mouseleave', function () {
					video.pause();
					video.currentTime = 0;
					slide.classList.remove('is-hover-playing');
				});
			});
		}

		// Lightbox click handling.
		wrapper.querySelectorAll('.nhif-media-link').forEach(function (link) {
			link.addEventListener('click', function (e) {
				if (didDrag) {
					e.preventDefault();
					return;
				}
				if (!cfg.lightbox) {
					return;
				}
				var raw = link.getAttribute('data-nhif-item');
				if (!raw) {
					return;
				}
				try {
					var item = JSON.parse(raw);
					e.preventDefault();
					Lightbox.open(item);
				} catch (err) {
					// Fallback to normal link navigation.
				}
			});
		});

		// Responsive resize handling.
		var resizeTimer;
		window.addEventListener('resize', function () {
			clearTimeout(resizeTimer);
			resizeTimer = setTimeout(function () {
				buildDots();
				updateUI();
			}, 120);
		});

		buildDots();
		updateUI();
		startAutoplay();
	}

	function initAll() {
		document.querySelectorAll('[data-nhif-carousel="1"]').forEach(initCarousel);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initAll);
	} else {
		initAll();
	}

	// Re-initialize carousels inside Elementor live editor & frontend widgets.
	function bindElementorHooks() {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			var handler = function ($scope) {
				var root = ($scope && $scope[0]) ? $scope[0] : document;
				root.querySelectorAll('[data-nhif-carousel="1"]').forEach(initCarousel);
			};
			window.elementorFrontend.hooks.addAction('frontend/element_ready/nhif_reels_carousel.default', handler);
			window.elementorFrontend.hooks.addAction('frontend/element_ready/nhif_posts_carousel.default', handler);
			window.elementorFrontend.hooks.addAction('frontend/element_ready/shortcode.default', handler);
		}
	}

	if (window.jQuery) {
		window.jQuery(window).on('elementor/frontend/init', bindElementorHooks);
	} else {
		window.addEventListener('elementor/frontend/init', bindElementorHooks);
	}

	window.nhifInitCarousels = initAll;
})();
