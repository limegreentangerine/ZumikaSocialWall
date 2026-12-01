// Zumika Social Wall, stored mode: "Load more" and, when lazy loading, network tabs without a page reload.
document.addEventListener('click', async (event) => {
	const wall = event.target.closest('[data-zsw-more]');
	if (!wall) {
		return;
	}
	const button = event.target.closest('[data-zsw-next]');
	const tab = event.target.closest('[data-zsw-network]');
	if (!button && !tab) {
		return;
	}
	event.preventDefault();

	const grid = wall.querySelector('[data-zsw-grid]');
	const url = new URL(wall.dataset.zswMore, location.href);
	const network = tab
		? tab.dataset.zswNetwork
		: (wall.querySelector('.zsw__tab[aria-current]')?.dataset.zswNetwork ?? '');
	url.searchParams.set('ccm_paging_p', tab ? '1' : button.dataset.zswNext);
	if (network) {
		url.searchParams.set('zsw_network', network);
	}

	const more = wall.querySelector('[data-zsw-next]');
	if (more) {
		more.disabled = true;
	}
	try {
		const response = await fetch(url, { headers: { Accept: 'application/json' } });
		if (!response.ok) {
			throw new Error(response.statusText);
		}
		const data = await response.json();
		if (tab) {
			grid.innerHTML = data.html;
			wall.querySelectorAll('[data-zsw-network]').forEach((t) =>
				t === tab
					? t.setAttribute('aria-current', 'true')
					: t.removeAttribute('aria-current')
			);
			history.replaceState(null, '', tab.href);
		} else {
			grid.insertAdjacentHTML('beforeend', data.html);
		}

		// One button per wall: show it with the next page number, or remove it on the last page
		let next = wall.querySelector('[data-zsw-next]');
		if (data.hasMore) {
			if (!next) {
				wall.insertAdjacentHTML(
					'beforeend',
					'<div class="zsw__more"><button type="button" class="zsw__more-button" data-zsw-next></button></div>'
				);
				next = wall.querySelector('[data-zsw-next]');
				next.textContent = wall.dataset.zswMoreLabel;
			}
			next.dataset.zswNext = String(Number(url.searchParams.get('ccm_paging_p')) + 1);
			next.disabled = false;
		} else {
			next?.closest('.zsw__more').remove();
		}
	} catch {
		// Fall back to a normal page load so the visitor still gets the posts
		const fallback = new URL(tab ? tab.href : location.href);
		if (!tab) {
			fallback.searchParams.set('ccm_paging_p', button.dataset.zswNext);
		}
		location.href = fallback;
	}
});
