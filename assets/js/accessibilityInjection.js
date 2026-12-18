document.addEventListener('DOMContentLoaded', () => {
	// console.log('Accessibility injection loading...');
	const mainTimeout = 1000;
	/* Utility functions */

	// Create a label element with attributes
	function createLabelWithAtts(htmlFor, innerText) {
		const label = document.createElement('label');
		label.htmlFor = htmlFor;
		label.innerText = innerText;
		return label;
	}

	// Add id and title to an element
	function addIdAndTitleToElement(query, id, title) {
		const element = document.querySelector(query);
		if (!element) return null;
		element.id = id;
		element.title = title;
		return element;
	}

	setTimeout(() => {
		/* Accessibility injection */
		// console.log('Injecting accessibility...');

		// Insert submit button
		const mpfySearchWrap = document.querySelector('.mpfy-search-wrap');

		const submitButton = document.createElement('input');
		submitButton.type = 'submit';
		submitButton.value = 'Search';
		submitButton.id = 'mpfy-iti-submit';

		if (mpfySearchWrap) mpfySearchWrap.insertAdjacentElement('beforebegin', submitButton);

		// Give search dropdown toggle innerText
		const mpfySearchFieldDropdownToggle = document.querySelector('.mpfy-search-field-dropdown-toggle');
		if (mpfySearchFieldDropdownToggle) mpfySearchFieldDropdownToggle.innerText = 'Label';

		// Handle search input
		const mpfySearchLabel = createLabelWithAtts(
			'mpfy-iti-search', 
			'Search for a Self-Service DMV Kiosk'
		);
		const mpfySearchInput = addIdAndTitleToElement(
			'.mpfy-search-input',
			'mpfy-iti-search',
			'Find a Self-Service DMV Kiosk'
		);
		if (mpfySearchInput) mpfySearchInput.insertAdjacentElement('beforebegin', mpfySearchLabel);

		// Handle category (tag) filter
		const mpfyFilterLabel = createLabelWithAtts(
			'mpfy-iti-tag',
			'Filter by category'
		);
		const mpfySearchFilter = addIdAndTitleToElement(
			'.mpfy-tag-select',
			'mpfy-iti-tag',
			'Filter by category'
		);
		if (mpfySearchFilter) mpfySearchFilter.insertAdjacentElement('beforebegin', mpfyFilterLabel);			

		// Handle search radius
		const mpfySearchRadiusLabel = createLabelWithAtts(
			'mpfy-iti-search-radius',
			'Search radius'
		);
		const mpfySearchRadius = addIdAndTitleToElement(
			'[name="mpfy_search_radius_type"]',
			'mpfy-iti-search-radius',
			'Search radius'
		);
		if (mpfySearchRadius) mpfySearchRadius.insertAdjacentElement('beforebegin', mpfySearchRadiusLabel);

		// Add a title to the search radius (displayed)
		const mpfySearchRadiusDisplay = document.querySelector('[name="mpfy_search_radius"]');
		if (mpfySearchRadiusDisplay) mpfySearchRadiusDisplay.title = 'Search radius';

		/* Yoast Local SEO store locator (sites that use it instead of Mapify) */
		const wpseoForm = document.getElementById('wpseo-storelocator-form');
		if (wpseoForm) {
			// Yoast's label says for="wpseo-sl-search" but the input's id is "wpseo-sl-form-search"
			const wpseoSearch = wpseoForm.querySelector('input[name="wpseo-sl-search"]');
			const wpseoSearchLabel = wpseoForm.querySelector('label[for="wpseo-sl-search"]');
			if (wpseoSearch && wpseoSearchLabel && !wpseoSearch.labels.length) {
				if (!wpseoSearch.id) wpseoSearch.id = 'wpseo-sl-search';
				wpseoSearchLabel.htmlFor = wpseoSearch.id;
			}

			// The "Filter by distance" text is a <span>, not tied to the select
			const wpseoRadius = wpseoForm.querySelector('select[name="wpseo-sl-radius"]');
			if (wpseoRadius && !wpseoRadius.labels.length && !wpseoRadius.hasAttribute('aria-label')) {
				const radiusText = wpseoForm.querySelector('#filter-label');
				if (radiusText && radiusText.textContent.trim()) {
					wpseoRadius.setAttribute('aria-labelledby', 'filter-label');
				} else {
					wpseoRadius.setAttribute('aria-label', 'Filter by distance');
				}
			}

			// The button's only content is an icon hidden with display:none, so it has no name.
			// Use the text it shows on screen (CSS ::before/::after) so the spoken name matches what
			// sighted users see; else the button name the search label quotes; else Yoast's alt text
			const wpseoLocate = wpseoForm.querySelector('.wpseo_use_current_location');
			if (wpseoLocate && !wpseoLocate.textContent.trim() && !wpseoLocate.hasAttribute('aria-label')) {
				const cssText = ['::before', '::after']
					.map(pseudo => getComputedStyle(wpseoLocate, pseudo).content)
					.map(content => /^["'](.+)["']$/.exec(content || ''))
					.find(match => match);
				const quotedName = wpseoSearchLabel && /'([^']+)' button/i.exec(wpseoSearchLabel.textContent);
				const name = cssText ? cssText[1] : quotedName ? quotedName[1] : 'Use my current location';
				wpseoLocate.setAttribute('aria-label', name);
				const locateIcon = wpseoLocate.querySelector('img');
				if (locateIcon) locateIcon.setAttribute('alt', '');
			}

			// Yoast wraps the fields in a <fieldset> with no <legend>
			const wpseoFieldset = wpseoForm.querySelector('fieldset');
			if (wpseoFieldset && !wpseoFieldset.querySelector(':scope > legend')
				&& !wpseoFieldset.hasAttribute('aria-label') && !wpseoFieldset.hasAttribute('aria-labelledby')) {
				const legend = document.createElement('legend');
				legend.className = 'mpfy-iti-sr-only';
				legend.textContent = 'Find a location';
				wpseoFieldset.prepend(legend);
			}
		}

		// Hide pin links from AT — they are visual markers only;
		// locations are accessible via the accordion and popup UI
		const mpfyPins = document.querySelectorAll('.mpfy-pin');
		if (mpfyPins) mpfyPins.forEach((pin) => {
			pin.setAttribute('aria-hidden', 'true');
			pin.setAttribute('tabindex', '-1');
		});

		// Give all nav anchors to #map a unique accessible name (works on every page)
		// aria-label must contain the visible text (WCAG 2.5.3 Label in Name)
		const mapNavLinks = document.querySelectorAll('a[href$="#map"]');
		mapNavLinks.forEach(link => {
			// Skip CTA buttons (handled separately below)
			if (link.classList.contains('fl-button')) return;
			const visibleText = link.textContent.trim();
			if (visibleText) {
				link.setAttribute('aria-label', visibleText + ' - go to map section');
			}
		});

		// Give all FAQ links a descriptive accessible name
		// Include visible text "FAQ" in the label (WCAG 2.5.3)
		const faqLinks = document.querySelectorAll('a[href$="/faq/"]');
		faqLinks.forEach(link => {
			link.setAttribute('aria-label', 'FAQ - Frequently Asked Questions');
		});

		// Give navs that share an aria-label a unique one (WCAG 1.3.1).
		// Beaver Builder's menu module labels every nav "Navigation Menu", so the
		// header and footer menus collide. Only navs in a duplicate group are touched.
		const labeledNavs = {};
		document.querySelectorAll('nav[aria-label]').forEach(nav => {
			const label = nav.getAttribute('aria-label').trim();
			if (label) (labeledNavs[label] = labeledNavs[label] || []).push(nav);
		});
		Object.keys(labeledNavs).forEach(label => {
			const group = labeledNavs[label];
			if (group.length < 2) return;
			const used = {};
			group.forEach((nav, i) => {
				let place = '';
				if (nav.closest('footer')) place = 'footer';
				else if (nav.closest('header')) place = 'header';
				else if (nav.closest('aside')) place = 'sidebar';
				let suffix = place || String(i + 1);
				if (used[suffix]) suffix = suffix + ' ' + (i + 1);
				used[suffix] = true;
				// Keeps the original label as the leading words (WCAG 2.5.3)
				nav.setAttribute('aria-label', label + ' - ' + suffix);
			});
		});

		// Icon-only callout links have no accessible name (WCAG 2.4.4). Beaver Builder
		// renders the icon as its own <a> next to a title link with the same href, so
		// the icon link is redundant: hide it from AT and the tab order.
		// aria-hidden alone would leave a focusable hidden element, so tabindex goes too.
		document.querySelectorAll('.fl-callout .fl-icon a[href]').forEach(iconLink => {
			const hasName = iconLink.textContent.trim()
				|| iconLink.hasAttribute('aria-label')
				|| iconLink.hasAttribute('aria-labelledby')
				|| iconLink.hasAttribute('title')
				|| iconLink.querySelector('img[alt]:not([alt=""])');
			if (hasName) return;
			const callout = iconLink.closest('.fl-callout');
			const titleLink = callout && callout.querySelector('.fl-callout-title a[href]');
			if (!titleLink || titleLink.getAttribute('href') !== iconLink.getAttribute('href')) return;
			iconLink.setAttribute('aria-hidden', 'true');
			iconLink.setAttribute('tabindex', '-1');
		});

		// Give #map CTA buttons a unique accessible name (same text as nav link but different href)
		const mapCTAs = document.querySelectorAll('a.fl-button[href="#map"]');
		mapCTAs.forEach(btn => {
			btn.setAttribute('aria-label', (btn.textContent.trim() || 'Find a Kiosk') + ' - jump to map');
		});

		// Give the WPFront Scroll Top button an accessible name (plugin leaves it blank)
		const scrollTopBtn = document.querySelector('#wpfront-scroll-top-container');
		if (scrollTopBtn) {
			scrollTopBtn.setAttribute('aria-label', 'Scroll to top');
		}

		// Give find my location tool content
		const mpfyFindMe = document.querySelector('.mpfy-map-current-location-icon');
		if (mpfyFindMe) {
			mpfyFindMe.setAttribute('aria-label', 'Find my location');
		}

		// Hide the Leaflet Control Locate stealth button from AT — Mapify intentionally
		// orphans this <a> in the DOM via StealthLocateControl, so it should not be
		// reachable by screen readers or keyboard navigation
		const leafletLocateBtn = document.querySelector('a.leaflet-bar-part.leaflet-bar-part-single');
		if (leafletLocateBtn) {
			leafletLocateBtn.setAttribute('aria-hidden', 'true');
			leafletLocateBtn.setAttribute('tabindex', '-1');
		}

		// Give zoom controls content
		const mpfyZoomIn = document.querySelector('.mpfy-zoom-in');
		if (mpfyZoomIn) mpfyZoomIn.innerText = 'Zoom in';

		const mpfyZoomOut = document.querySelector('.mpfy-zoom-out');
		if (mpfyZoomOut) mpfyZoomOut.innerText = 'Zoom out';

		// Make icon background transparent
		const mpfyTlIcon = document.querySelector('.mpfy-tl-i-icon');
		if (mpfyTlIcon) mpfyTlIcon.style.background = 'transparent';

		/* Keyboard Navigation */

		// Define focusable elements in order of desired appearance
		// We're displaying them flex: row-reverse; so we define the shape explicitly
		// Category filter is opt-in per site (Neumo Extensions > State Config)
		const settings = window.neumoA11y || {};
		const filterCandidate = settings.filterInTabOrder
			? document.querySelector('.mpfy-controls .mpfy-filter .selecter')
			: null;
		// A hidden filter can't take focus, so Tab would stall on the radius (AL, 2026-12-18)
		const filterSelecter = filterCandidate && filterCandidate.getClientRects().length
			? filterCandidate
			: null;
		const focusableElements = [
			document.querySelector('.mpfy-search-input'),
			document.querySelectorAll('.mpfy-search-radius .selecter')[1],
			filterSelecter,
			submitButton,
		].filter(el => el); // Filter out any null elements
		const numberOfFormElements = focusableElements.length;

		// Query all elements and concatenate them to the focusableElements array
		const accordionHeaders = Array.from(document.querySelectorAll('.mpfy-mll-l-heading'));
		if (accordionHeaders) focusableElements.push(...accordionHeaders);

		// Set tabindex to 0 for focusable elements
		focusableElements.forEach(el => el.setAttribute('tabindex', 0));

		// Opening one accordion item collapses the others, so every header's state is re-read
		function syncAccordionState() {
			accordionHeaders.forEach(h => {
				const isExpanded = h.closest('.mpfy-mll-location')?.classList.contains('active');
				h.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
			});
		}

		// Add role, aria-expanded and aria-controls to accordion headers
		accordionHeaders.forEach((header, index) => {
			header.setAttribute('role', 'button');
			header.setAttribute('aria-expanded', 'false');

			const content = header.closest('.mpfy-mll-location')?.querySelector('.mpfy-mll-l-content');
			if (content) {
				if (!content.id) content.id = 'mpfy-iti-accordion-content-' + index;
				header.setAttribute('aria-controls', content.id);
			}

			header.addEventListener('click', () => setTimeout(syncAccordionState, 50));

			// Strip interactive semantics from <a> elements inside the button
			// (role=button cannot contain links per ARIA spec)
			header.querySelectorAll('a').forEach(link => {
				link.setAttribute('role', 'presentation');
				link.setAttribute('tabindex', '-1');
			});
		});

		// Mapify's Selecter dropdown is a <div> of <span>s. Without roles NVDA stays in browse
		// mode, so arrow keys never reach it and the options read as plain text (AL, 2026-12-18).
		// Expose it as an ARIA 1.2 select-only combobox: combobox > listbox > option.
		function describeSelecter(selecter, label, key) {
			if (!selecter) return;
			selecter.setAttribute('role', 'combobox');
			selecter.setAttribute('aria-label', label);
			selecter.setAttribute('aria-haspopup', 'listbox');

			// The underlying <select> is visually hidden but still in the tree
			const hiddenSelect = selecter.querySelector('select');
			if (hiddenSelect) hiddenSelect.setAttribute('aria-hidden', 'true');

			const list = selecter.querySelector('.selecter-options');
			if (list) {
				if (!list.id) list.id = 'mpfy-iti-' + key + '-options';
				list.setAttribute('role', 'listbox');
				list.setAttribute('aria-label', label);
				selecter.setAttribute('aria-controls', list.id);
			}

			const items = Array.from(selecter.querySelectorAll('.selecter-item'));
			items.forEach((item, i) => {
				if (!item.id) item.id = 'mpfy-iti-' + key + '-option-' + i;
				item.setAttribute('role', 'option');
			});

			// Selecter moves the .selected class on arrow keys and clicks; mirror it
			function syncSelecter() {
				const isOpen = selecter.classList.contains('open');
				selecter.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
				const current = items.find(item => item.classList.contains('selected'));
				items.forEach(item => item.setAttribute('aria-selected', item === current ? 'true' : 'false'));
				// The options are display:none while closed, so only point at one when open
				if (isOpen && current) selecter.setAttribute('aria-activedescendant', current.id);
				else selecter.removeAttribute('aria-activedescendant');
			}
			syncSelecter();
			['click', 'keyup', 'focusout'].forEach(type => {
				selecter.addEventListener(type, () => setTimeout(syncSelecter, 50));
			});
			// Selecter fires change through jQuery, which native listeners don't hear
			if (hiddenSelect && window.jQuery) window.jQuery(hiddenSelect).on('change', syncSelecter);
		}

		describeSelecter(document.querySelectorAll('.mpfy-search-radius .selecter')[1], 'Search radius distance', 'radius');
		describeSelecter(filterSelecter, 'Filter locations by category', 'category');

		// Set tabindex to 0 for accordion buttons
		const accordionButtons = document.querySelectorAll('.mpfy-mll-l-buttons a');
		if (accordionButtons) accordionButtons.forEach(el => el.setAttribute('tabindex', 0));

		// Set tabindex to -1 for map container (receives programmatic focus only, not in tab order)
		const mapCanvas = document.querySelector('#mpfy-map-0');
		if (mapCanvas) mapCanvas.setAttribute('tabindex', -1);

		// Add role and label to the Leaflet canvas (Leaflet sets its own tabindex on this element)
		const mapCanvasEl = document.querySelector('#mpfy-canvas-0');
		if (mapCanvasEl) {
			mapCanvasEl.setAttribute('role', 'img');
			mapCanvasEl.setAttribute('aria-label', 'Interactive map');
		}

		// Set tabindex to -1 for map pins
		const mapPins = document.querySelectorAll('.leaflet-marker-icon');
		if (mapPins) mapPins.forEach(el => el.setAttribute('tabindex', -1));

		// Function to focus on the first accordion item
		function focusOnFirstAccordionItem() {
			if (focusableElements[numberOfFormElements]) {
				focusableElements[numberOfFormElements].focus();
			}
		}

		// Start listening for keys
		document.addEventListener('keydown', function (e) {
			// console.log('element in focus: ', document.activeElement);
			const activeElement = document.activeElement;
			const currentIndex = focusableElements.indexOf(activeElement);

			const pressingEnter = e.key === 'Enter';
			const pressingSpace = e.key === ' ';
			const pressingTab = e.key === 'Tab' && !e.shiftKey;
			const pressingTabAndShift = e.key === 'Tab' && e.shiftKey;
			const accordionExpanded = document.querySelector('.mpfy-mll-location.active');
			const leafletAttribution = document.querySelector('.leaflet-control-attribution a');
			const firstAccordionItem = document.querySelector('.mpfy-mll-list .mpfy-mll-location:not(.mpfy-mll-pagination-hidden):not(.mpfy-mll-filter-hidden) .mpfy-mll-l-heading');
			const focusedOnMapContainer = activeElement === mapCanvas
			const focusedOnAccordion = activeElement === accordionExpanded;
			const focusedOnFormElement = focusableElements.slice(0, numberOfFormElements).includes(activeElement);
			const focusedOnFirstFormElement = document.querySelector('.mpfy-search-input') === activeElement;
			const focusedOnSubmitButton = activeElement === submitButton;
			const focusedOnMap = activeElement === document.querySelector('#mpfy-canvas-0');

			// console.log('firstAccordionItem:', firstAccordionItem);

			// mpfy-mll
			const mapifyAccordionContainer = document.querySelector('.mpfy-mll');
			if (!mapifyAccordionContainer) return;
			const accordionHidden = mapifyAccordionContainer.style.display === 'none';
			// console.log('accordionHidden:', accordionHidden);

			// Add keyboard controls
			switch (true) {
				case pressingEnter && focusedOnFormElement:
					e.preventDefault();
					if (submitButton) submitButton.click();
					break;
				
				case pressingTab && focusedOnMapContainer:
					e.preventDefault();
					focusableElements[0].focus();
					break;
				
				case pressingTab && focusedOnSubmitButton && !accordionHidden:
					e.preventDefault();
					firstAccordionItem.focus();
					break;
				
				case pressingTab && focusedOnSubmitButton && accordionHidden:
					e.preventDefault();
					// If the accordion is hidden, we want to focus on the
					// Leaflet attribute so tabbing flows back to the page
					leafletAttribution.focus();
					break;

				case pressingTab && focusedOnFormElement:
					e.preventDefault();
					const nextIndex = (currentIndex + 1) % focusableElements.length;
					focusableElements[nextIndex].focus();
					break;

				case pressingTabAndShift && focusedOnFirstFormElement:
					e.preventDefault();
					mapCanvas.focus();
					break;

				case pressingTabAndShift && focusedOnFormElement:
					e.preventDefault();
					const prevIndex = (currentIndex - 1 + focusableElements.length) % focusableElements.length;
					focusableElements[prevIndex].focus();
					break;
				
				case accordionHeaders.includes(activeElement) && (pressingEnter || pressingSpace):
					e.preventDefault();
					activeElement.click();
					break;

				case pressingTab && focusedOnAccordion:
					e.preventDefault();
					const firstButton = accordionExpanded.querySelector('a');
					if (firstButton) firstButton.focus();
					break;

				case pressingTabAndShift && focusedOnMap:
					e.preventDefault();
					focusableElements[numberOfFormElements - 1].focus();
					break;

				default:
					break;
			}
		});

		// Remember what opened the popup so focus can go back to it on close
		let popupTrigger = null;
		let popupOpen = false;
		document.addEventListener('click', e => {
			const trigger = e.target.closest('[data-mapify-action="openPopup"], .leaflet-marker-icon');
			if (trigger) popupTrigger = trigger;
		}, true);

		// The popup is injected hidden and fades in, so focus() can fail on the first try
		function focusWhenVisible(el, tries = 10) {
			el.focus();
			if (document.activeElement !== el && tries > 0) {
				setTimeout(() => focusWhenVisible(el, tries - 1), 100);
			}
		}

		// Popup title and list title differ in dashes (WordPress texturizes one of them)
		const normalizeTitle = text => (text || '').replace(/[–—]/g, '-').replace(/\s+/g, ' ').trim();
		let lastPopupTitle = '';

		function returnFocusFromPopup() {
			const stillThere = popupTrigger && popupTrigger.isConnected && popupTrigger.offsetParent !== null;
			// Map pins have no accessible name, so a pin-opened popup returns to its list item instead
			const isPin = popupTrigger && popupTrigger.classList.contains('leaflet-marker-icon');
			if (stillThere && !isPin) {
				popupTrigger.focus();
				return;
			}
			const match = lastPopupTitle && accordionHeaders.find(h => h.offsetParent !== null
				&& normalizeTitle((h.querySelector('.mpfy-mll-l-title') || h).textContent) === lastPopupTitle);
			if (match) match.focus();
			else focusOnFirstAccordionItem();
		}

		// Escape closes the popup from anywhere inside it
		document.addEventListener('keydown', e => {
			if (!document.querySelector('.mpfy-p-popup-active')) return;
			const closeBtn = document.querySelector('.mpfy-p-popup-active .mpfy-p-close');
			if (!closeBtn) return;
			const pressingSpaceOnClose = e.key === ' ' && document.activeElement === closeBtn;
			if (e.key === 'Escape' || pressingSpaceOnClose) {
				e.preventDefault();
				closeBtn.click();
			}
		});

		// Watch for popup open (mouse clicks, not just keyboard) and fix a11y issues
		const popupObserver = new MutationObserver(() => {
			const popup = document.querySelector('.mpfy-p-popup-active');
			if (!popup) {
				if (popupOpen) {
					popupOpen = false;
					returnFocusFromPopup();
				}
				return;
			}

			const closeBtn = popup.querySelector('.mpfy-p-close');
			if (closeBtn && !closeBtn.getAttribute('aria-label')) {
				closeBtn.setAttribute('aria-label', 'Close');
				closeBtn.setAttribute('role', 'button');
			}

			// Downgrade h1 to h2 inside popup (page already has an h1)
			const popupH1 = popup.querySelector('.mpfy-title h1');
			if (popupH1) {
				const h2 = document.createElement('h2');
				while (popupH1.firstChild) h2.appendChild(popupH1.firstChild);
				Array.from(popupH1.attributes).forEach(attr => h2.setAttribute(attr.name, attr.value));
				popupH1.replaceWith(h2);
			}

			// Announce the popup as a dialog named by its title
			const popupTitle = popup.querySelector('.mpfy-title h2, .mpfy-title h1');
			if (popup.getAttribute('role') !== 'dialog') {
				popup.setAttribute('role', 'dialog');
				popup.setAttribute('aria-modal', 'true');
			}
			if (popupTitle) {
				lastPopupTitle = normalizeTitle(popupTitle.textContent);
				if (!popupTitle.id) popupTitle.id = 'mpfy-iti-popup-title';
				popup.removeAttribute('aria-label');
				popup.setAttribute('aria-labelledby', popupTitle.id);
			} else if (!popup.hasAttribute('aria-labelledby')) {
				popup.setAttribute('aria-label', 'Location details');
			}

			if (!popupOpen) {
				popupOpen = true;
				popup.setAttribute('tabindex', '-1');
				focusWhenVisible(popup);
			}
		});
		popupObserver.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] });

		/* Screen reader announcements */

		// Search and filter rebuild the list silently, so say how many locations are showing
		const statusRegion = document.createElement('div');
		statusRegion.id = 'mpfy-iti-status';
		statusRegion.className = 'mpfy-iti-sr-only';
		statusRegion.setAttribute('role', 'status');
		statusRegion.setAttribute('aria-live', 'polite');
		statusRegion.setAttribute('aria-atomic', 'true');
		document.body.appendChild(statusRegion);

		// Mapify can fire these during page setup; only announce after the user has done something
		let userHasInteracted = false;
		['click', 'keydown', 'change'].forEach(type => {
			document.addEventListener(type, () => { userHasInteracted = true; }, { once: true, capture: true });
		});

		function announceResultCount() {
			const list = document.querySelector('.mpfy-mll');
			if (!userHasInteracted || !list || list.style.display === 'none') return;
			const count = list.querySelectorAll('.mpfy-mll-location:not(.mpfy-mll-filter-hidden)').length;
			const message = count === 0
				? 'No locations found'
				: count + (count === 1 ? ' location found' : ' locations found');
			// Clear first so an identical result count is still announced
			statusRegion.textContent = '';
			setTimeout(() => { statusRegion.textContent = message; }, 100);
		}

		if (window.jQuery) {
			window.jQuery(document).on('mapify.search.ended mapify.filter.ended', announceResultCount);
		}

	}, mainTimeout)
});