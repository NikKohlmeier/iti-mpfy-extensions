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
			'Find a Self-Service DMV Kiosk',
			'mpfy-iti-search'
		);
		if (mpfySearchInput) mpfySearchInput.insertAdjacentElement('beforebegin', mpfySearchLabel);

		// Handle category (tag) filter
		const mpfyFilterLabel = createLabelWithAtts(
			'mpfy-iti-tag',
			'Filter by category'
		);
		const mpfySearchFilter = addIdAndTitleToElement(
			'.mpfy-tag-select',
			'Filter by category',
			'mpfy-iti-tag'
		);
		if (mpfySearchFilter) mpfySearchFilter.insertAdjacentElement('beforebegin', mpfyFilterLabel);			

		// Handle search radius
		const mpfySearchRadiusLabel = createLabelWithAtts(
			'mpfy-iti-search-radius',
			'Search radius'
		);
		const mpfySearchRadius = addIdAndTitleToElement(
			'[name="mpfy_search_radius_type"]',
			'Search radius',
			'mpfy-iti-search-radius'
		);
		if (mpfySearchRadius) mpfySearchRadius.insertAdjacentElement('beforebegin', mpfySearchRadiusLabel);

		// Add a title to the search radius (displayed)
		const mpfySearchRadiusDisplay = document.querySelector('[name="mpfy_search_radius"]');
		if (mpfySearchRadiusDisplay) mpfySearchRadiusDisplay.title = 'Search radius';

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
		const filterSelecter = settings.filterInTabOrder
			? document.querySelector('.mpfy-controls .mpfy-filter .selecter')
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

		// Add role and aria-expanded to accordion headers
		accordionHeaders.forEach(header => {
			header.setAttribute('role', 'button');
			header.setAttribute('aria-expanded', 'false');
			header.addEventListener('click', () => {
				setTimeout(() => {
					const isExpanded = header.closest('.mpfy-mll-location')?.classList.contains('active');
					header.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
				}, 50);
			});

			// Strip interactive semantics from <a> elements inside the button
			// (role=button cannot contain links per ARIA spec)
			header.querySelectorAll('a').forEach(link => {
				link.setAttribute('role', 'presentation');
				link.setAttribute('tabindex', '-1');
			});
		});

		// Add role and label to the custom selecter widget (a <div> with tabindex needs an explicit role)
		const selecterEl = document.querySelectorAll('.mpfy-search-radius .selecter')[1];
		if (selecterEl) {
			selecterEl.setAttribute('role', 'combobox');
			selecterEl.setAttribute('aria-label', 'Search radius distance');
			selecterEl.setAttribute('aria-expanded', 'false');

			// Hide the underlying <select> from AT (it's visually hidden but still in the tree)
			const hiddenSelect = selecterEl.querySelector('select');
			if (hiddenSelect) hiddenSelect.setAttribute('aria-hidden', 'true');

			// Track expanded state when selecter opens/closes
			selecterEl.addEventListener('click', () => {
				setTimeout(() => {
					const isOpen = selecterEl.classList.contains('open');
					selecterEl.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
				}, 50);
			});
		}

		if (filterSelecter) {
			filterSelecter.setAttribute('role', 'combobox');
			filterSelecter.setAttribute('aria-label', 'Filter locations by category');
			filterSelecter.setAttribute('aria-expanded', 'false');

			const hiddenFilterSelect = filterSelecter.querySelector('select');
			if (hiddenFilterSelect) hiddenFilterSelect.setAttribute('aria-hidden', 'true');

			filterSelecter.addEventListener('click', () => {
				setTimeout(() => {
					const isOpen = filterSelecter.classList.contains('open');
					filterSelecter.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
				}, 50);
			});
		}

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
			const pressingTab = e.key === 'Tab' && !e.shiftKey;
			const pressingTabAndShift = e.key === 'Tab' && e.shiftKey;
			const accordionExpanded = document.querySelector('.mpfy-mll-location.active');
			const moreDetailsButton = accordionExpanded ? accordionExpanded.querySelector('.mpfy-mll-l-buttons a[data-mapify-action="openPopup"]') : null;
			const leafletAttribution = document.querySelector('.leaflet-control-attribution a');
			const firstAccordionItem = document.querySelector('.mpfy-mll-list .mpfy-mll-location:not(.mpfy-mll-pagination-hidden):not(.mpfy-mll-filter-hidden) .mpfy-mll-l-heading');
			const focusedOnMapContainer = activeElement === mapCanvas
			const focusedOnAccordion = activeElement === accordionExpanded;
			const focusedOnFormElement = focusableElements.slice(0, numberOfFormElements).includes(activeElement);
			const focusedOnFirstFormElement = document.querySelector('.mpfy-search-input') === activeElement;
			const focusedOnSubmitButton = activeElement === submitButton;
			const focusedOnMap = activeElement === document.querySelector('#mpfy-canvas-0');
			const focusedOnMoreDetails = activeElement === moreDetailsButton;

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
				
				case accordionHeaders.includes(activeElement) && pressingEnter:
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

				case pressingEnter && focusedOnMoreDetails:
					// Wait for popup
					setTimeout(() => {
						const popup = document.querySelector('.mpfy-p-popup-active');
						if (popup) {
							popup.setAttribute('tabindex', 0);
							popup.focus();

							const exitButton = popup.querySelector('.mpfy-p-close');
							if (exitButton) {
								exitButton.setAttribute('aria-label', 'Close');
								exitButton.setAttribute('role', 'button');
							}
							// Add event listener to close the popup
							if (exitButton) {
								document.addEventListener('keydown', function (e) {
									const pressingEscape = e.key === 'Escape';
									const exitKeyboardClicked = document.activeElement === exitButton && e.key === 'Enter';

									if (pressingEscape) {
										exitButton.click();
										focusOnFirstAccordionItem();
									} else if (exitKeyboardClicked) {
										exitButton.click();
										focusOnFirstAccordionItem();
									}
								});
							}
						}
					}, 1200);
					break;

				default:
					break;
			}
		});

		// Watch for popup open (mouse clicks, not just keyboard) and fix a11y issues
		const popupObserver = new MutationObserver(() => {
			const popup = document.querySelector('.mpfy-p-popup-active');
			if (!popup) return;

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
		});
		popupObserver.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] });

	}, mainTimeout)
});