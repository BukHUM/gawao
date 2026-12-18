/**
 * Gawao Cookie Consent (GDPR, PDPA & Consent Mode v2) — Vanilla JS Frontend Engine
 * Zero jQuery · Zero PHP Set-Cookie · 100% Cloudflare Edge Cache Safe · WCAG 2.2 AA
 */
(function () {
	'use strict';

	var cfg = window.gawaoCookieConfig || {};
	var STORAGE_KEY = 'gawao_consent_v1';
	var COOKIE_MIRROR_NAME = 'gawao_consent_status';
	var lastFocusedEl = null;

	var SHRED_PATTERNS = {
		analytics: [/^_ga($|_)/i, /^_gid$/i, /^_gat/i, /^_clck$/i, /^_clsk$/i, /^CLID$/i, /^_hj/i, /^_pk_(id|ses)/i],
		marketing: [/^_gcl_/i, /^_fbp$/i, /^_fbc$/i, /^_ttp$/i, /^_tt_enable_cookie$/i, /^__lt__/i, /^muc_ads$/i, /^__hstc$/i, /^hubspotutk$/i, /^__hssc$/i, /^bcookie$/i, /^lidc$/i],
		functional: [/^intercom-/i, /^crisp-client/i, /^TawkConnectionTime$/i]
	};

	function isSearchBot() {
		if (!cfg.hideForBots) return false;
		var ua = navigator.userAgent || '';
		return /Googlebot|Bingbot|Slurp|DuckDuckBot|Baiduspider|YandexBot|Applebot|facebookexternalhit|Twitterbot|LinkedInBot|AhrefsBot|SemrushBot|Chrome-Lighthouse|PTST/i.test(ua);
	}

	function isGpcActive() {
		var gpc = !!(cfg.respectGpc && navigator.globalPrivacyControl === true);
		var dnt = !!(cfg.respectDnt && (navigator.doNotTrack === '1' || window.doNotTrack === '1'));
		return gpc || dnt;
	}

	function generateUuidV4() {
		if (window.crypto && typeof window.crypto.randomUUID === 'function') {
			return window.crypto.randomUUID();
		}
		var d = Date.now();
		return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
			var r = (d + Math.random() * 16) % 16 | 0;
			d = Math.floor(d / 16);
			return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
		});
	}

	function readStoredConsent() {
		try {
			if (!window.localStorage) return null;
			var raw = window.localStorage.getItem(STORAGE_KEY);
			if (!raw) return null;
			var parsed = JSON.parse(raw);
			if (!parsed || typeof parsed !== 'object' || !parsed.categories) return null;
			if (parsed.policy_version !== String(cfg.policyVersion || '1.0')) return null;
			if (parsed.expires_at && parsed.expires_at < Date.now()) return null;
			return parsed;
		} catch (e) {
			return null;
		}
	}

	function mirrorOptionalJsCookie(record) {
		if (!cfg.mirrorJsCookie) return;
		try {
			var maxAge = Math.max(1, parseInt(cfg.expiryDays || 180, 10)) * 86400;
			var val = [
				'nec:1',
				'fun:' + (record.categories.functional ? '1' : '0'),
				'ana:' + (record.categories.analytics ? '1' : '0'),
				'mkt:' + (record.categories.marketing ? '1' : '0'),
				'v:' + encodeURIComponent(record.policy_version)
			].join('|');
			var secure = window.location.protocol === 'https:' ? '; Secure' : '';
			document.cookie = COOKIE_MIRROR_NAME + '=' + val + '; Path=/; Max-Age=' + maxAge + '; SameSite=Lax' + secure;
		} catch (e) {}
	}

	function shredDisallowedCookies(categories) {
		if (!cfg.shredOnRevoke || !document.cookie) return;
		var pairs = document.cookie.split(';');
		var host = window.location.hostname;
		var hostParts = host.split('.');
		var rootDomain = hostParts.length >= 2 ? '.' + hostParts.slice(-2).join('.') : host;
		var domains = ['', host, '.' + host, rootDomain];
		var paths = ['/', window.location.pathname || '/'];

		['functional', 'analytics', 'marketing'].forEach(function (cat) {
			if (categories[cat]) return;
			var regexes = SHRED_PATTERNS[cat] || [];
			pairs.forEach(function (pair) {
				var name = pair.split('=')[0].trim();
				if (!name) return;
				var matched = regexes.some(function (rx) { return rx.test(name); });
				if (!matched) return;
				domains.forEach(function (dom) {
					paths.forEach(function (p) {
						var domPart = dom ? '; domain=' + dom : '';
						document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; Max-Age=0; path=' + p + domPart;
					});
				});
			});
		});
	}

	function pushConsentSignals(categories) {
		var fnState = categories.functional ? 'granted' : 'denied';
		var anState = categories.analytics ? 'granted' : 'denied';
		var mktState = categories.marketing ? 'granted' : 'denied';

		if (cfg.gcmEnabled) {
			window.dataLayer = window.dataLayer || [];
			window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
			window.gtag('consent', 'update', {
				'ad_storage': mktState,
				'ad_user_data': mktState,
				'ad_personalization': mktState,
				'analytics_storage': anState,
				'functionality_storage': fnState,
				'personalization_storage': fnState,
				'security_storage': 'granted'
			});
			window.dataLayer.push({
				'event': 'gawao_consent_updated',
				'gawao_consent_functional': categories.functional,
				'gawao_consent_analytics': categories.analytics,
				'gawao_consent_marketing': categories.marketing
			});
		}

		if (cfg.uetEnabled) {
			window.uetq = window.uetq || [];
			window.uetq.push('consent', 'update', { 'ad_storage': mktState });
		}

		if (cfg.wpConsentBridge && typeof window.wp_set_consent === 'function') {
			try {
				window.wp_set_consent('functional', categories.functional ? 'allow' : 'deny');
				window.wp_set_consent('preferences', categories.functional ? 'allow' : 'deny');
				window.wp_set_consent('statistics', categories.analytics ? 'allow' : 'deny');
				window.wp_set_consent('statistics-anonymous', 'allow');
				window.wp_set_consent('marketing', categories.marketing ? 'allow' : 'deny');
			} catch (e) {}
		}
	}

	function decodeBase64Utf8(b64) {
		try {
			var bin = window.atob(b64);
			var bytes = new Uint8Array(bin.length);
			for (var i = 0; i < bin.length; i++) {
				bytes[i] = bin.charCodeAt(i);
			}
			if (window.TextDecoder) {
				return new TextDecoder('utf-8').decode(bytes);
			}
			return decodeURIComponent(escape(bin));
		} catch (e) {
			return '';
		}
	}

	function unblockScriptsAndIframes(categories) {
		// 1. Unblock held `<script type="text/plain" data-gawao-consent="...">`
		var scripts = document.querySelectorAll('script[type="text/plain"][data-gawao-consent]');
		scripts.forEach(function (oldScript) {
			if (oldScript.getAttribute('data-gawao-executed') === '1') return;
			var cat = oldScript.getAttribute('data-gawao-consent') || 'marketing';
			if (cat !== 'necessary' && !categories[cat]) return;

			oldScript.setAttribute('data-gawao-executed', '1');
			var liveScript = document.createElement('script');
			Array.prototype.forEach.call(oldScript.attributes, function (attr) {
				if (attr.name === 'type' || attr.name.indexOf('data-gawao-') === 0) return;
				liveScript.setAttribute(attr.name, attr.value);
			});
			liveScript.type = 'text/javascript';
			if (oldScript.textContent) {
				liveScript.textContent = oldScript.textContent;
			}
			if (oldScript.parentNode) {
				oldScript.parentNode.insertBefore(liveScript, oldScript.nextSibling);
			}
		});

		// 2. Unblock held third-party embed placeholders
		var embeds = document.querySelectorAll('.gawao-cc-embed-placeholder[data-gawao-embed-cat]');
		embeds.forEach(function (box) {
			var cat = box.getAttribute('data-gawao-embed-cat') || 'functional';
			if (cat !== 'necessary' && !categories[cat]) return;
			restoreSingleIframePlaceholder(box);
		});
	}

	function restoreSingleIframePlaceholder(box) {
		if (!box || !box.parentNode) return;
		var b64 = box.getAttribute('data-gawao-iframe-b64') || '';
		var html = decodeBase64Utf8(b64);
		if (!html) return;
		var temp = document.createElement('div');
		temp.innerHTML = html;
		var iframe = temp.querySelector('iframe');
		if (iframe) {
			box.parentNode.replaceChild(iframe, box);
		}
	}

	function sendProofOfConsentBeacon(record, actionType) {
		if (!cfg.logEnabled || !cfg.logEndpoint) return;
		var payload = JSON.stringify({
			consent_id: record.consent_id,
			action_type: actionType,
			categories: record.categories,
			policy_version: record.policy_version,
			banner_lang: cfg.lang || 'en',
			gpc_signal: isGpcActive() ? 1 : 0
		});
		try {
			if (navigator.sendBeacon) {
				var blob = new Blob([payload], { type: 'application/json' });
				if (navigator.sendBeacon(cfg.logEndpoint, blob)) {
					return;
				}
			}
			if (window.fetch) {
				window.fetch(cfg.logEndpoint, {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: payload,
					keepalive: true,
					credentials: 'omit'
				}).catch(function () {});
			}
		} catch (e) {}
	}

	function formatTimestamp(ms) {
		if (!ms) return '--';
		try {
			return new Date(ms).toLocaleString();
		} catch (e) {
			return new Date(ms).toISOString();
		}
	}

	function syncUiWithConsent(record) {
		var cats = record ? record.categories : { necessary: true, functional: false, analytics: false, marketing: false };

		document.querySelectorAll('[data-gawao-cat]').forEach(function (el) {
			var c = el.getAttribute('data-gawao-cat');
			el.checked = !!cats[c];
		});
		document.querySelectorAll('[data-gawao-quick-cat]').forEach(function (el) {
			var c = el.getAttribute('data-gawao-quick-cat');
			el.checked = !!cats[c];
		});

		// Modal mini receipt
		var miniBox = document.getElementById('gawao-cc-modal-receipt');
		if (miniBox) {
			if (record && record.consent_id) {
				miniBox.hidden = false;
				var uEl = document.getElementById('gawao-cc-receipt-uuid');
				var vEl = document.getElementById('gawao-cc-receipt-ver');
				var dEl = document.getElementById('gawao-cc-receipt-date');
				if (uEl) uEl.textContent = record.consent_id;
				if (vEl) vEl.textContent = 'v' + record.policy_version;
				if (dEl) dEl.textContent = formatTimestamp(record.updated_at);
			} else {
				miniBox.hidden = true;
			}
		}

		// `[gawao_consent_receipt]` shortcode cards
		document.querySelectorAll('[data-gawao-receipt-box]').forEach(function (card) {
			var stEl = card.querySelector('[data-gawao-rc-status]');
			var idEl = card.querySelector('[data-gawao-rc-id]');
			var vrEl = card.querySelector('[data-gawao-rc-ver]');
			var dtEl = card.querySelector('[data-gawao-rc-date]');
			if (!record) {
				if (stEl) stEl.textContent = (cfg.i18n && cfg.i18n.receiptNone) || 'Strictly Necessary only';
				if (idEl) idEl.textContent = '--';
				if (vrEl) vrEl.textContent = 'v' + (cfg.policyVersion || '1.0');
				if (dtEl) dtEl.textContent = '--';
			} else {
				var activeList = ['Necessary'];
				if (cats.functional) activeList.push('Functional');
				if (cats.analytics) activeList.push('Analytics');
				if (cats.marketing) activeList.push('Marketing');
				if (stEl) stEl.textContent = activeList.join(', ');
				if (idEl) idEl.textContent = record.consent_id;
				if (vrEl) vrEl.textContent = 'v' + record.policy_version;
				if (dtEl) dtEl.textContent = formatTimestamp(record.updated_at);
			}
		});

		// Auto-fill DSAR form hidden receipt input
		document.querySelectorAll('input[data-gawao-dsar-receipt]').forEach(function (inp) {
			inp.value = (record && record.consent_id) ? record.consent_id : '';
		});
	}

	function showBanner(visible) {
		var banner = document.getElementById('gawao-cc-banner');
		var backdrop = document.getElementById('gawao-cc-banner-backdrop');
		var revisit = document.getElementById('gawao-cc-revisit');
		if (banner) banner.hidden = !visible;
		if (backdrop) backdrop.hidden = !visible;
		if (revisit) revisit.hidden = visible;
	}

	function openPreferencesModal(triggerEl) {
		var wrap = document.getElementById('gawao-cc-modal-wrap');
		if (!wrap) return;
		lastFocusedEl = triggerEl || document.activeElement;
		var gpcBox = document.getElementById('gawao-cc-gpc-banner');
		if (gpcBox) gpcBox.hidden = !isGpcActive();

		var current = readStoredConsent();
		syncUiWithConsent(current);

		wrap.hidden = false;
		document.documentElement.classList.add('gawao-cc-modal-open');
		var closeBtn = wrap.querySelector('.gawao-cc-close');
		if (closeBtn) closeBtn.focus();
	}

	function closePreferencesModal() {
		var wrap = document.getElementById('gawao-cc-modal-wrap');
		if (!wrap || wrap.hidden) return;
		wrap.hidden = true;
		document.documentElement.classList.remove('gawao-cc-modal-open');
		if (lastFocusedEl && typeof lastFocusedEl.focus === 'function') {
			try { lastFocusedEl.focus(); } catch (e) {}
		}
	}

	function saveConsentDecision(categories, actionType) {
		var prev = readStoredConsent();
		var hadOptionalBefore = !!(prev && prev.categories && (prev.categories.functional || prev.categories.analytics || prev.categories.marketing));
		var expDays = Math.max(1, parseInt(cfg.expiryDays || 180, 10));
		var now = Date.now();

		var cleanCats = {
			necessary: true,
			functional: !!categories.functional,
			analytics: !!categories.analytics,
			marketing: !!categories.marketing
		};

		var record = {
			consent_id: (prev && prev.consent_id) ? prev.consent_id : generateUuidV4(),
			policy_version: String(cfg.policyVersion || '1.0'),
			action_type: actionType,
			categories: cleanCats,
			updated_at: now,
			expires_at: now + (expDays * 86400 * 1000)
		};

		try {
			if (window.localStorage) {
				window.localStorage.setItem(STORAGE_KEY, JSON.stringify(record));
			}
		} catch (e) {}

		mirrorOptionalJsCookie(record);
		pushConsentSignals(cleanCats);
		unblockScriptsAndIframes(cleanCats);
		shredDisallowedCookies(cleanCats);
		syncUiWithConsent(record);
		closePreferencesModal();
		showBanner(false);
		sendProofOfConsentBeacon(record, actionType);

		try {
			document.dispatchEvent(new CustomEvent('gawao:consentUpdated', { detail: record }));
		} catch (e) {}

		var hasOptionalNow = !!(cleanCats.functional || cleanCats.analytics || cleanCats.marketing);
		if (cfg.reloadOnRevoke && hadOptionalBefore && !hasOptionalNow) {
			window.location.reload();
		}
	}

	function bindEvents() {
		document.addEventListener('click', function (e) {
			var target = e.target;
			if (!target || !target.closest) return;

			// 1. Embed placeholder "Load Once"
			var onceBtn = target.closest('.gawao-cc-embed-once');
			if (onceBtn) {
				e.preventDefault();
				restoreSingleIframePlaceholder(onceBtn.closest('.gawao-cc-embed-placeholder'));
				return;
			}

			// 2. Embed placeholder "Always Allow Category"
			var alwaysBtn = target.closest('.gawao-cc-embed-always');
			if (alwaysBtn) {
				e.preventDefault();
				var allowCat = alwaysBtn.getAttribute('data-allow-cat') || 'functional';
				var existing = readStoredConsent();
				var nextCats = existing && existing.categories
					? { necessary: true, functional: !!existing.categories.functional, analytics: !!existing.categories.analytics, marketing: !!existing.categories.marketing }
					: { necessary: true, functional: false, analytics: false, marketing: false };
				nextCats[allowCat] = true;
				saveConsentDecision(nextCats, 'custom');
				return;
			}

			// 3. Open modal via CSS class or `#cookie-settings` link
			var openerLink = target.closest('.gawao-open-cookie-settings, a[href="#cookie-settings"]');
			if (openerLink) {
				e.preventDefault();
				openPreferencesModal(openerLink);
				return;
			}

			// 4. Action buttons
			var actBtn = target.closest('[data-gawao-action]');
			if (!actBtn) return;
			var action = actBtn.getAttribute('data-gawao-action');

			if (action === 'accept-all') {
				e.preventDefault();
				// If quick-category chips were toggled on banner, check if user unchecked anything? No: "Accept All" always grants all 4 categories per GDPR clarity.
				saveConsentDecision({ necessary: true, functional: true, analytics: true, marketing: true }, 'accept_all');
			} else if (action === 'reject-all') {
				e.preventDefault();
				saveConsentDecision({ necessary: true, functional: false, analytics: false, marketing: false }, 'reject_all');
			} else if (action === 'withdraw-consent') {
				e.preventDefault();
				saveConsentDecision({ necessary: true, functional: false, analytics: false, marketing: false }, 'revoke');
			} else if (action === 'ccpa-opt-out') {
				e.preventDefault();
				var cur = readStoredConsent();
				var fnKeep = cur && cur.categories ? !!cur.categories.functional : true;
				saveConsentDecision({ necessary: true, functional: fnKeep, analytics: false, marketing: false }, 'reject_all');
				var dnsMsg = actBtn.parentNode ? actBtn.parentNode.querySelector('[data-gawao-dns-msg]') : null;
				if (dnsMsg) dnsMsg.hidden = false;
			} else if (action === 'open-modal') {
				e.preventDefault();
				// Sync any quick-category checkboxes on banner into modal toggles before opening
				var quickChecks = document.querySelectorAll('[data-gawao-quick-cat]');
				var anyQuickChecked = false;
				var quickState = {};
				quickChecks.forEach(function (qc) {
					var c = qc.getAttribute('data-gawao-quick-cat');
					quickState[c] = qc.checked;
					if (qc.checked) anyQuickChecked = true;
				});
				openPreferencesModal(actBtn);
				if (anyQuickChecked && !readStoredConsent()) {
					Object.keys(quickState).forEach(function (c) {
						var modalToggle = document.querySelector('[data-gawao-cat="' + c + '"]');
						if (modalToggle) modalToggle.checked = quickState[c];
					});
				}
			} else if (action === 'close-modal') {
				e.preventDefault();
				closePreferencesModal();
			} else if (action === 'save-custom') {
				e.preventDefault();
				var chosen = { necessary: true, functional: false, analytics: false, marketing: false };
				document.querySelectorAll('[data-gawao-cat]').forEach(function (inp) {
					var c = inp.getAttribute('data-gawao-cat');
					chosen[c] = !!inp.checked;
				});
				saveConsentDecision(chosen, 'custom');
			}
		});

		// Sync banner quick chips -> if user checks quick chips and wants to save, sync modal toggles
		document.addEventListener('change', function (e) {
			var t = e.target;
			if (!t) return;
			if (t.hasAttribute('data-gawao-quick-cat')) {
				var c = t.getAttribute('data-gawao-quick-cat');
				var mt = document.querySelector('[data-gawao-cat="' + c + '"]');
				if (mt) mt.checked = t.checked;
			} else if (t.hasAttribute('data-gawao-cat')) {
				var c2 = t.getAttribute('data-gawao-cat');
				var qt = document.querySelector('[data-gawao-quick-cat="' + c2 + '"]');
				if (qt) qt.checked = t.checked;
			}
		});

		// Escape key & Tab Focus Trap inside modal
		document.addEventListener('keydown', function (e) {
			var wrap = document.getElementById('gawao-cc-modal-wrap');
			if (!wrap || wrap.hidden) return;
			if (e.key === 'Escape') {
				e.preventDefault();
				closePreferencesModal();
				return;
			}
			if (e.key === 'Tab') {
				var focusables = wrap.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])');
				if (!focusables.length) return;
				var first = focusables[0];
				var last = focusables[focusables.length - 1];
				if (e.shiftKey && document.activeElement === first) {
					e.preventDefault();
					last.focus();
				} else if (!e.shiftKey && document.activeElement === last) {
					e.preventDefault();
					first.focus();
				}
			}
		});

		// DSAR Form AJAX Submission
		document.querySelectorAll('form[data-gawao-dsar-form]').forEach(function (form) {
			form.addEventListener('submit', function (e) {
				e.preventDefault();
				if (!cfg.dsarEndpoint || !window.fetch) return;
				var btn = form.querySelector('button[type="submit"]');
				var msgBox = form.querySelector('[data-gawao-dsar-msg]');
				if (btn) btn.disabled = true;
				if (msgBox) {
					msgBox.hidden = true;
					msgBox.className = 'gawao-cc-dsar-feedback';
				}

				var fd = new FormData(form);
				var body = {
					name: fd.get('name') || '',
					email: fd.get('email') || '',
					request_type: fd.get('request_type') || 'access',
					details: fd.get('details') || '',
					consent_receipt_id: fd.get('consent_receipt_id') || '',
					website_hp: fd.get('website_hp') || '',
					verify_confirm: !!fd.get('verify_confirm'),
					lang: form.getAttribute('data-lang') || cfg.lang || 'en'
				};

				window.fetch(cfg.dsarEndpoint, {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify(body),
					credentials: 'same-origin'
				})
					.then(function (r) { return r.json().then(function (d) { return { status: r.status, data: d }; }); })
					.then(function (res) {
						if (btn) btn.disabled = false;
						if (!msgBox) return;
						msgBox.hidden = false;
						if (res.data && res.data.ok) {
							msgBox.classList.add('is-success');
							msgBox.textContent = res.data.message || 'Submitted successfully.';
							form.reset();
						} else {
							msgBox.classList.add('is-error');
							msgBox.textContent = (res.data && res.data.message) ? res.data.message : 'Submission failed.';
						}
					})
					.catch(function () {
						if (btn) btn.disabled = false;
						if (msgBox) {
							msgBox.hidden = false;
							msgBox.classList.add('is-error');
							msgBox.textContent = 'Network error. Please try again.';
						}
					});
			});
		});
	}

	function init() {
		bindEvents();

		if (isSearchBot()) {
			return;
		}

		var stored = readStoredConsent();
		if (stored) {
			pushConsentSignals(stored.categories);
			unblockScriptsAndIframes(stored.categories);
			syncUiWithConsent(stored);
			showBanner(false);
			return;
		}

		// Automatic Global Privacy Control (GPC) opt-out without dark-pattern nagging
		if (isGpcActive()) {
			var gpcRecord = {
				consent_id: generateUuidV4(),
				policy_version: String(cfg.policyVersion || '1.0'),
				action_type: 'gpc_auto',
				categories: { necessary: true, functional: false, analytics: false, marketing: false },
				updated_at: Date.now(),
				expires_at: Date.now() + (Math.max(1, parseInt(cfg.expiryDays || 180, 10)) * 86400 * 1000)
			};
			try {
				if (window.localStorage) window.localStorage.setItem(STORAGE_KEY, JSON.stringify(gpcRecord));
			} catch (e) {}
			pushConsentSignals(gpcRecord.categories);
			syncUiWithConsent(gpcRecord);
			showBanner(false);
			sendProofOfConsentBeacon(gpcRecord, 'gpc_auto');
			return;
		}

		// CCPA Opt-Out mode allows default non-essential until user clicks Do Not Sell / Reject
		if (cfg.complianceMode === 'ccpa_optout' || cfg.complianceMode === 'notice_only') {
			unblockScriptsAndIframes({ necessary: true, functional: true, analytics: true, marketing: true });
		}

		syncUiWithConsent(null);
		showBanner(true);

		if (window.location.hash === '#cookie-settings') {
			openPreferencesModal(null);
		}
	}

	// Expose clean public JS API for theme/plugin developers
	window.GawaoCookieConsent = {
		openSettings: function () { openPreferencesModal(null); },
		getConsent: readStoredConsent,
		hasConsent: function (category) {
			if (category === 'necessary') return true;
			var c = readStoredConsent();
			return !!(c && c.categories && c.categories[category]);
		},
		acceptAll: function () {
			saveConsentDecision({ necessary: true, functional: true, analytics: true, marketing: true }, 'accept_all');
		},
		rejectAll: function () {
			saveConsentDecision({ necessary: true, functional: false, analytics: false, marketing: false }, 'reject_all');
		},
		withdraw: function () {
			saveConsentDecision({ necessary: true, functional: false, analytics: false, marketing: false }, 'revoke');
		}
	};

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
