<?php
// Interactive topbar enhancements loaded on every admin page via includes/footer-inner.php.
// Adds breadcrumb context, Cmd/Ctrl+K global search (pages + DB records), "+ Quick Add" menu,
// and quick website preview into #kt_header without modifying 100+ legacy page templates.
$dre_tb_is_super = (int) ($_SESSION['login_type'] ?? 0) === 1;
$dre_tb_quick_add = [
	['Off-plan Project', 'bi-buildings', BASE_URL . 'add-project.php'],
	['Import from GenieMap', 'bi-geo-alt-fill', BASE_URL . 'import-geniemap.php'],
	['Buy Listing', 'bi-house-door', BASE_URL . 'add-buy-project.php'],
	['Developer', 'bi-building', BASE_URL . 'add-developer.php'],
	['Community', 'bi-map', BASE_URL . 'add-community.php'],
	['Blog Post', 'bi-journal-plus', BASE_URL . 'add-blog.php'],
	['Team Member', 'bi-person-plus', BASE_URL . 'add-team.php'],
];
?>
<script>
(function () {
	var header = document.getElementById('kt_header');
	if (!header) return;

	var menuWrap = document.getElementById('kt_header_menu_wrapper');
	var topbar = header.querySelector('.topbar');
	var adminBase = <?= json_encode(BASE_URL) ?>;
	var homeBase = <?= json_encode(BASE_URL_HOME) ?>;
	var isSuper = <?= json_encode($dre_tb_is_super) ?>;
	var quickAddItems = <?= json_encode($dre_tb_quick_add) ?>;

	// Build breadcrumb trail from active sidebar item
	var crumbs = [{ label: 'Dashboard', url: adminBase + 'dashboard.php' }];
	var aside = document.getElementById('kt_aside_menu');
	if (aside) {
		var activeChild = aside.querySelector('.menu-subnav > .menu-item.menu-item-active');
		var activeTop = aside.querySelector('.menu-nav > .menu-item.menu-item-active');
		if (activeChild) {
			var parentItem = activeChild.closest('.menu-nav > .menu-item');
			var parentText = parentItem ? parentItem.querySelector(':scope > a .menu-text') : null;
			var childLink = activeChild.querySelector('a');
			if (parentText) crumbs.push({ label: parentText.textContent.trim(), url: '' });
			if (childLink) crumbs.push({ label: childLink.textContent.trim(), url: childLink.getAttribute('href') || '' });
		} else if (activeTop) {
			var topLink = activeTop.querySelector(':scope > a');
			var topText = activeTop.querySelector(':scope > a .menu-text');
			var topLabel = topText ? topText.textContent.trim() : '';
			if (topLabel && topLabel !== 'Dashboard') {
				crumbs.push({ label: topLabel, url: topLink ? topLink.getAttribute('href') || '' : '' });
			}
		}
	}

	// Collect all sidebar menu links for instant client-side command search
	var menuPages = [];
	if (aside) {
		var seenUrls = {};
		aside.querySelectorAll('a.menu-link[href]').forEach(function (a) {
			var href = a.getAttribute('href') || '';
			if (!href || href === 'javascript:;' || href.indexOf('#') === 0 || seenUrls[href]) return;
			seenUrls[href] = true;
			var textEl = a.querySelector('.menu-text');
			var label = textEl ? textEl.textContent.trim() : a.textContent.trim();
			if (!label) return;
			var parentGroup = a.closest('.menu-submenu');
			var groupTitle = '';
			if (parentGroup) {
				var parentTop = parentGroup.closest('.menu-item');
				var pt = parentTop ? parentTop.querySelector(':scope > a .menu-text') : null;
				if (pt) groupTitle = pt.textContent.trim();
			}
			menuPages.push({
				group: 'Admin Pages',
				title: label,
				sub: groupTitle || 'Admin section',
				url: href,
				icon: 'bi-arrow-return-right',
				live: null
			});
		});
	}

	function esc(str) {
		return String(str).replace(/[&<>"]/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
		});
	}

	if (menuWrap) {
		var leftBar = document.createElement('div');
		leftBar.className = 'dre-tb-left';

		var crumbHtml = '<nav class="dre-tb-crumbs" aria-label="Breadcrumb">';
		crumbs.forEach(function (c, i) {
			if (i > 0) crumbHtml += '<span class="dre-tb-sep"><i class="bi bi-chevron-right"></i></span>';
			var isLast = i === crumbs.length - 1;
			if (!isLast && c.url) {
				crumbHtml += '<a href="' + esc(c.url) + '">' + (i === 0 ? '<i class="bi bi-speedometer2"></i> ' : '') + esc(c.label) + '</a>';
			} else if (c.url && !isLast) {
				crumbHtml += '<a href="' + esc(c.url) + '">' + esc(c.label) + '</a>';
			} else {
				crumbHtml += '<span class="' + (isLast ? 'is-current' : '') + '">' + (i === 0 ? '<i class="bi bi-speedometer2"></i> ' : '') + esc(c.label) + '</span>';
			}
		});
		crumbHtml += '</nav>';

		var kbdHint = /Mac|iPhone|iPad/i.test(navigator.platform || '') ? '⌘K' : 'Ctrl+K';
		var searchHtml =
			'<div class="dre-tb-search" id="dreTbSearch">' +
				'<i class="bi bi-search dre-tb-search-ico"></i>' +
				'<input type="search" id="dreTbSearchInput" placeholder="Jump to page, project, developer…" autocomplete="off" aria-label="Global admin search">' +
				'<kbd class="dre-tb-kbd">' + kbdHint + '</kbd>' +
				'<div class="dre-tb-results" id="dreTbResults" role="listbox" hidden></div>' +
			'</div>';

		leftBar.innerHTML = crumbHtml + searchHtml;
		menuWrap.innerHTML = '';
		menuWrap.appendChild(leftBar);
	}

	if (topbar) {
		var tools = document.createElement('div');
		tools.className = 'dre-tb-tools';

		var addLinksHtml = quickAddItems.map(function (it) {
			return '<a href="' + esc(it[2]) + '" class="dre-tb-drop-item"><i class="bi ' + esc(it[1]) + '"></i><span>' + esc(it[0]) + '</span></a>';
		}).join('');

		var toolsHtml =
			'<div class="dre-tb-drop" id="dreTbQuickAdd">' +
				'<button type="button" class="dre-tb-btn dre-tb-btn-main" id="dreTbQuickAddBtn" aria-expanded="false" aria-haspopup="true">' +
					'<i class="bi bi-plus-lg"></i><span>Quick Add</span><i class="bi bi-chevron-down dre-tb-caret"></i>' +
				'</button>' +
				'<div class="dre-tb-drop-menu" id="dreTbQuickAddMenu" hidden>' + addLinksHtml + '</div>' +
			'</div>' +
			'<a href="' + esc(adminBase) + 'import-geniemap.php" class="dre-tb-btn" title="Import from GenieMap"><i class="bi bi-geo-alt-fill"></i><span class="d-none d-xl-inline">GenieMap</span></a>';

		if (isSuper) {
			toolsHtml += '<a href="' + esc(adminBase) + 'manage-leads.php" class="dre-tb-btn" title="View Leads"><i class="bi bi-person-lines-fill"></i><span class="d-none d-xl-inline">Leads</span></a>';
		}

		toolsHtml += '<a href="' + esc(homeBase) + '" target="_blank" rel="noopener" class="dre-tb-btn" title="Open live website"><i class="bi bi-box-arrow-up-right"></i><span class="d-none d-xl-inline">Website</span></a>';

		tools.innerHTML = toolsHtml;
		topbar.insertBefore(tools, topbar.firstChild);
	}

	// Quick Add dropdown toggle
	var qaWrap = document.getElementById('dreTbQuickAdd');
	var qaBtn = document.getElementById('dreTbQuickAddBtn');
	var qaMenu = document.getElementById('dreTbQuickAddMenu');
	if (qaBtn && qaMenu) {
		qaBtn.addEventListener('click', function (e) {
			e.stopPropagation();
			var open = !qaMenu.hidden;
			qaMenu.hidden = open;
			qaBtn.setAttribute('aria-expanded', open ? 'false' : 'true');
		});
		document.addEventListener('click', function (e) {
			if (qaWrap && !qaWrap.contains(e.target)) {
				qaMenu.hidden = true;
				qaBtn.setAttribute('aria-expanded', 'false');
			}
		});
	}

	// Global Command Search behavior (pages + AJAX records)
	var searchWrap = document.getElementById('dreTbSearch');
	var searchInput = document.getElementById('dreTbSearchInput');
	var resultsBox = document.getElementById('dreTbResults');
	if (!searchInput || !resultsBox) return;

	var items = [];
	var hiIndex = -1;
	var fetchTimer = null;
	var lastRemoteQuery = '';
	var remoteCache = {};

	function hideResults() {
		resultsBox.hidden = true;
		resultsBox.innerHTML = '';
		items = [];
		hiIndex = -1;
	}

	function renderResults(q, pageMatches, dbMatches, loading) {
		items = pageMatches.concat(dbMatches);
		hiIndex = items.length ? 0 : -1;

		if (!items.length && !loading) {
			resultsBox.innerHTML = '<div class="dre-tb-res-empty">No matching pages or records for &ldquo;' + esc(q) + '&rdquo;</div>';
			resultsBox.hidden = false;
			return;
		}

		var html = '';
		var lastGroup = '';
		items.forEach(function (it, idx) {
			if (it.group !== lastGroup) {
				html += '<div class="dre-tb-res-group">' + esc(it.group) + '</div>';
				lastGroup = it.group;
			}
			var statusBadge = it.live === true
				? '<span class="dre-tb-tag is-live">Live</span>'
				: (it.live === false ? '<span class="dre-tb-tag is-hidden">Hidden</span>' : '');
			html +=
				'<a href="' + esc(it.url) + '" class="dre-tb-res-item' + (idx === hiIndex ? ' is-hi' : '') + '" data-idx="' + idx + '" role="option">' +
					'<i class="bi ' + esc(it.icon || 'bi-file-earmark') + '"></i>' +
					'<span><b>' + esc(it.title) + '</b><small>' + esc(it.sub || '') + '</small></span>' +
					statusBadge +
				'</a>';
		});
		if (loading) {
			html += '<div class="dre-tb-res-loading">Searching projects &amp; developers…</div>';
		}
		resultsBox.innerHTML = html;
		resultsBox.hidden = false;
	}

	function updateHighlight() {
		var nodes = resultsBox.querySelectorAll('.dre-tb-res-item');
		nodes.forEach(function (n, i) {
			n.classList.toggle('is-hi', i === hiIndex);
		});
		if (nodes[hiIndex]) {
			nodes[hiIndex].scrollIntoView({ block: 'nearest' });
		}
	}

	function runSearch() {
		var q = searchInput.value.trim();
		clearTimeout(fetchTimer);
		if (q.length < 1) {
			hideResults();
			return;
		}
		var ql = q.toLowerCase();
		var pageMatches = menuPages.filter(function (p) {
			return p.title.toLowerCase().indexOf(ql) !== -1 || p.sub.toLowerCase().indexOf(ql) !== -1;
		}).slice(0, 5);

		if (q.length < 2) {
			renderResults(q, pageMatches, [], false);
			return;
		}

		if (remoteCache[ql]) {
			renderResults(q, pageMatches, remoteCache[ql], false);
			return;
		}

		renderResults(q, pageMatches, [], true);
		fetchTimer = setTimeout(function () {
			lastRemoteQuery = ql;
			fetch(adminBase + 'ajax/admin-global-search.php?q=' + encodeURIComponent(q), { credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (data) {
					var dbMatches = (data && data.ok && Array.isArray(data.results)) ? data.results : [];
					remoteCache[ql] = dbMatches;
					if (searchInput.value.trim().toLowerCase() === lastRemoteQuery) {
						renderResults(searchInput.value.trim(), pageMatches, dbMatches, false);
					}
				})
				.catch(function () {
					if (searchInput.value.trim().toLowerCase() === lastRemoteQuery) {
						renderResults(searchInput.value.trim(), pageMatches, [], false);
					}
				});
		}, 200);
	}

	searchInput.addEventListener('input', runSearch);
	searchInput.addEventListener('focus', function () {
		if (searchInput.value.trim().length >= 1) runSearch();
	});

	searchInput.addEventListener('keydown', function (e) {
		if (resultsBox.hidden || !items.length) {
			if (e.key === 'Escape') {
				searchInput.blur();
				hideResults();
			}
			return;
		}
		if (e.key === 'ArrowDown') {
			e.preventDefault();
			hiIndex = (hiIndex + 1) % items.length;
			updateHighlight();
		} else if (e.key === 'ArrowUp') {
			e.preventDefault();
			hiIndex = (hiIndex - 1 + items.length) % items.length;
			updateHighlight();
		} else if (e.key === 'Enter' && hiIndex >= 0 && items[hiIndex]) {
			e.preventDefault();
			window.location.href = items[hiIndex].url;
		} else if (e.key === 'Escape') {
			e.preventDefault();
			hideResults();
			searchInput.blur();
		}
	});

	document.addEventListener('click', function (e) {
		if (searchWrap && !searchWrap.contains(e.target)) {
			hideResults();
		}
	});

	// Cmd+K / Ctrl+K shortcut to jump straight to topbar search
	document.addEventListener('keydown', function (e) {
		if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
			e.preventDefault();
			searchInput.focus();
			searchInput.select();
		}
	});
})();
</script>
