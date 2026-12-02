// Zumika Social Wall, ajax template: network tabs, tag select and "Load more" without a page reload.
// Adapted from the package's view.js, which Concrete doesn't load for a custom template.
(() => {
	const current = (wall) => ({
		network: wall.querySelector('.zsw__tab[aria-current]')?.dataset.zswNetwork ?? '',
		tag: wall.querySelector('[data-zsw-tag]')?.value ?? ''
	});

	// Same query params the server reads (fetch URL and the no-JS fallback)
	const withFilters = (base, { network, tag, page }) => {
		const url = new URL(base, location.href);
		url.searchParams.delete('ccm_paging_p');
		for (const [key, value] of [
			['zsw_network', network],
			['zsw_tag', tag]
		]) {
			value ? url.searchParams.set(key, value) : url.searchParams.delete(key);
		}
		if (page > 1) {
			url.searchParams.set('ccm_paging_p', String(page));
		}
		return url;
	};

	// Masonry in reading order: each card spans 1px grid rows equal to its height plus the gap
	const sizer = new ResizeObserver((entries) => {
		for (const { target, borderBoxSize } of entries) {
			// Cards removed by a filter change still report once; drop them (no parent to measure)
			if (!target.isConnected) {
				sizer.unobserve(target);
				continue;
			}
			const gap = parseFloat(getComputedStyle(target.parentElement).columnGap) || 0;
			target.style.gridRowEnd = `span ${Math.ceil(borderBoxSize[0].blockSize + gap)}`;
		}
	});
	const masonry = (grid) => {
		grid.classList.add('zsw__grid--masonry');
		grid.querySelectorAll(':scope > .zsw__card').forEach((card) => sizer.observe(card));
	};
	document.querySelectorAll('[data-zsw-grid]').forEach(masonry);

	async function load(wall, filters, replace) {
		const grid = wall.querySelector('[data-zsw-grid]');
		const more = wall.querySelector('[data-zsw-next]');
		const url = withFilters(wall.dataset.zswMore, filters);
		url.searchParams.set('ccm_paging_p', String(filters.page));

		grid.setAttribute('aria-busy', 'true');
		if (more) {
			more.disabled = true;
		}
		try {
			const response = await fetch(url, { headers: { Accept: 'application/json' } });
			if (!response.ok) {
				throw new Error(response.statusText);
			}
			const data = await response.json();
			if (replace) {
				grid.innerHTML = data.html;
				if (!data.html.trim()) {
					const empty = document.createElement('p');
					empty.className = 'zsw__empty';
					empty.textContent = wall.dataset.zswEmpty;
					grid.append(empty);
				}
				// Server pagination links are stale once the filters change
				wall.querySelector('.zsw__pagination')?.remove();
				// Keep the address bar clean: only strip filter/page params a shared or fallback link brought in
				history.replaceState(null, '', withFilters(location.href, { page: 1 }));
			} else {
				grid.insertAdjacentHTML('beforeend', data.html);
			}
			masonry(grid);

			// One button per wall: show it with the next page number, or remove it on the last page
			let next = wall.querySelector('[data-zsw-next]');
			if (data.hasMore) {
				if (!next) {
					grid.insertAdjacentHTML(
						'afterend',
						'<div class="zsw__more"><button type="button" class="zsw__more-button" data-zsw-next></button></div>'
					);
					next = wall.querySelector('[data-zsw-next]');
					next.textContent = wall.dataset.zswMoreLabel;
				}
				next.dataset.zswNext = String(filters.page + 1);
				next.disabled = false;
			} else {
				next?.closest('.zsw__more').remove();
			}
		} catch {
			// Fall back to a normal page load so the visitor still gets the posts
			location.href = withFilters(location.href, filters);
		} finally {
			grid.removeAttribute('aria-busy');
		}
	}

	// Extra player params per network: autoplay (the click already counts as "play") and the least UI each player allows
	const embedParams = {
		youtube: { autoplay: 1, rel: 0, playsinline: 1 },
		tiktok: { autoplay: 1, music_info: 0, description: 0, rel: 0 },
		vimeo: { autoplay: 1, title: 0, byline: 0, portrait: 0 },
		x: {} // plain mp4 URL, no player params
	};

	function play(button) {
		const { zswPlay: src, zswType: type, zswSource: network, zswUrl: postUrl } = button.dataset;
		let player;
		// X's video CDN rejects other sites' Referer and <video> can't drop it, so X files go in an iframe
		if (type === 'video' && network !== 'x') {
			player = document.createElement('video');
			Object.assign(player, { src, controls: true, autoplay: true, playsInline: true });
			// Network file links can expire; send the visitor to the post instead
			player.addEventListener(
				'error',
				() => postUrl && window.open(postUrl, '_blank', 'noopener'),
				{ once: true }
			);
		} else {
			const url = new URL(src);
			if (network === 'youtube') {
				url.hostname = 'www.youtube-nocookie.com';
			}
			for (const [key, value] of Object.entries(embedParams[network] ?? { autoplay: 1 })) {
				url.searchParams.set(key, String(value));
			}
			player = document.createElement('iframe');
			Object.assign(player, { src: url.href, title: button.getAttribute('aria-label') });
			player.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
			if (network === 'x') {
				player.referrerPolicy = 'no-referrer'; // YouTube's embed needs its referrer, so X only
			}
		}
		// Keep the cover's size so the card doesn't jump
		const [w, h] = ['width', 'height'].map((a) => button.querySelector('img')?.getAttribute(a));
		if (w && h) {
			player.style.aspectRatio = `${w} / ${h}`;
		}
		button.replaceWith(player);
		player.focus?.();
	}

	document.addEventListener('click', (event) => {
		const playButton = event.target.closest('[data-zsw-play]');
		if (playButton) {
			play(playButton);
			return;
		}

		const wall = event.target.closest('[data-zsw-more]');
		const tab = event.target.closest('[data-zsw-network]');
		const button = event.target.closest('[data-zsw-next]');
		if (!wall || (!tab && !button)) {
			return;
		}
		event.preventDefault();

		if (tab) {
			wall.querySelectorAll('[data-zsw-network]').forEach((t) =>
				t === tab
					? t.setAttribute('aria-current', 'true')
					: t.removeAttribute('aria-current')
			);
			load(wall, { ...current(wall), page: 1 }, true);
		} else {
			load(wall, { ...current(wall), page: Number(button.dataset.zswNext) }, false);
		}
	});

	document.addEventListener('change', (event) => {
		const select = event.target.closest('[data-zsw-tag]');
		const wall = select?.closest('[data-zsw-more]');
		if (wall) {
			load(wall, { ...current(wall), page: 1 }, true);
		}
	});
})();
