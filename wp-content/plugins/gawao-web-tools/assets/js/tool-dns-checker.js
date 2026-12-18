/**
 * Gawao Web Tools — Global DNS Propagation & Email Security Checker
 *
 * Hybrid 3-tier client-side engine:
 *  1. Globalping Distributed Physical Probes (`https://api.globalping.io/v1/measurements`) across 20 global cities
 *  2. Direct Browser DoH (`Cloudflare 1.1.1.1` + `Google Public DNS` with regional `edns_client_subnet`)
 *  3. Automatic WordPress REST DoH fallback (`/wp-json/gawao-wt/v1/dns-check`) if strict firewall blocks direct CORS
 *
 * @package Gawao_Web_Tools
 * @since 1.8.0
 */
(function () {
	'use strict';

	var DNS_TYPE_CODES = {
		1: 'A',
		2: 'NS',
		5: 'CNAME',
		6: 'SOA',
		12: 'PTR',
		15: 'MX',
		16: 'TXT',
		28: 'AAAA',
		33: 'SRV',
		257: 'CAA'
	};

	/**
	 * 20 Global DNS Probe Locations mapped to equirectangular coordinates (lat/lon -> 800x400 SVG viewBox)
	 * and regional EDNS Client Subnets (public ISP blocks per country) for fast geo-aware fallback.
	 */
	var PROBE_NODES = [
		{ id: 'th-bkk', code: 'TH', region: 'apac', city: 'Bangkok, Thailand', provider: 'NT / Thai ISP Node', country: 'TH', lat: 13.75, lon: 100.50, ecs: '1.46.0.0/24', mode: 'gp' },
		{ id: 'vn-sgn', code: 'VN', region: 'apac', city: 'Ho Chi Minh, Vietnam', provider: 'Viettel / VNPT', country: 'VN', lat: 10.82, lon: 106.63, ecs: '14.161.0.0/24', mode: 'gp' },
		{ id: 'tw-tpe', code: 'TW', region: 'apac', city: 'Taipei, Taiwan', provider: 'HiNet / Chunghwa', country: 'TW', lat: 25.03, lon: 121.56, ecs: '1.160.0.0/24', mode: 'gp' },
		{ id: 'sg-sin', code: 'SG', region: 'apac', city: 'Singapore', provider: 'Cloudflare Anycast', country: 'SG', lat: 1.35, lon: 103.82, ecs: '116.14.0.0/24', mode: 'cf' },
		{ id: 'jp-tyo', code: 'JP', region: 'apac', city: 'Tokyo, Japan', provider: 'NTT / IIJ Backbone', country: 'JP', lat: 35.68, lon: 139.69, ecs: '126.0.0.0/24', mode: 'gp' },
		{ id: 'kr-sel', code: 'KR', region: 'apac', city: 'Seoul, South Korea', provider: 'KT / SK Broadband', country: 'KR', lat: 37.56, lon: 126.97, ecs: '121.128.0.0/24', mode: 'ecs' },
		{ id: 'in-bom', code: 'IN', region: 'apac', city: 'Mumbai, India', provider: 'Reliance Jio / Tata', country: 'IN', lat: 19.07, lon: 72.87, ecs: '49.32.0.0/24', mode: 'gp' },
		{ id: 'au-syd', code: 'AU', region: 'apac', city: 'Sydney, Australia', provider: 'Telstra / Optus', country: 'AU', lat: -33.86, lon: 151.20, ecs: '1.128.0.0/24', mode: 'gp' },

		{ id: 'de-fra', code: 'DE', region: 'eu', city: 'Frankfurt, Germany', provider: 'Deutsche Telekom / DE-CIX', country: 'DE', lat: 50.11, lon: 8.68, ecs: '80.128.0.0/24', mode: 'gp' },
		{ id: 'fr-par', code: 'FR', region: 'eu', city: 'Paris, France', provider: 'Orange / Scaleway', country: 'FR', lat: 48.85, lon: 2.35, ecs: '80.12.0.0/24', mode: 'gp' },
		{ id: 'gb-lon', code: 'GB', region: 'eu', city: 'London, UK', provider: 'BT / LINX Node', country: 'GB', lat: 51.50, lon: -0.12, ecs: '81.128.0.0/24', mode: 'gp' },
		{ id: 'nl-ams', code: 'NL', region: 'eu', city: 'Amsterdam, Netherlands', provider: 'AMS-IX / KPN', country: 'NL', lat: 52.37, lon: 4.89, ecs: '145.128.0.0/24', mode: 'ecs' },
		{ id: 'ch-zrh', code: 'CH', region: 'eu', city: 'Zurich, Switzerland', provider: 'Switch / Swisscom', country: 'CH', lat: 47.37, lon: 8.54, ecs: '85.0.0.0/24', mode: 'ecs' },
		{ id: 'se-sto', code: 'SE', region: 'eu', city: 'Stockholm, Sweden', provider: 'Telia Carrier', country: 'SE', lat: 59.33, lon: 18.06, ecs: '78.64.0.0/24', mode: 'gp' },

		{ id: 'us-iad', code: 'US', region: 'amer', city: 'Ashburn, VA (US East)', provider: 'Google Public DNS', country: 'US', lat: 39.04, lon: -77.48, ecs: '', mode: 'gg' },
		{ id: 'us-lax', code: 'US', region: 'amer', city: 'Los Angeles, CA (US West)', provider: 'Level3 / Lumen', country: 'US', lat: 34.05, lon: -118.24, ecs: '4.2.2.0/24', mode: 'gp' },
		{ id: 'us-dfw', code: 'US', region: 'amer', city: 'Dallas, TX (US Central)', provider: 'AT&T / Cogent', country: 'US', lat: 32.77, lon: -96.79, ecs: '12.0.0.0/24', mode: 'ecs' },
		{ id: 'ca-yyz', code: 'CA', region: 'amer', city: 'Toronto, Canada', provider: 'Bell / Rogers', country: 'CA', lat: 43.65, lon: -79.38, ecs: '24.114.0.0/24', mode: 'gp' },
		{ id: 'br-gru', code: 'BR', region: 'amer', city: 'Sao Paulo, Brazil', provider: 'Claro / Vivo BR', country: 'BR', lat: -23.55, lon: -46.63, ecs: '177.0.0.0/24', mode: 'gp' },
		{ id: 'za-jnb', code: 'ZA', region: 'amer', city: 'Johannesburg, South Africa', provider: 'Liquid / Telkom SA', country: 'ZA', lat: -26.20, lon: 28.04, ecs: '41.0.0.0/24', mode: 'ecs' }
	];

	function projectLatLon(lat, lon) {
		var x = ((lon + 180) / 360) * 800;
		var y = ((90 - lat) / 180) * 390 + 6;
		return { x: Math.round(x * 10) / 10, y: Math.round(y * 10) / 10 };
	}

	function cleanInputDomain(raw, recordType) {
		var val = String(raw || '').trim();
		if (!val) return '';

		// Support direct IPv4 for PTR reverse lookup
		if (recordType === 'PTR' && /^\d{1,3}(\.\d{1,3}){3}$/.test(val)) {
			return val.split('.').reverse().join('.') + '.in-addr.arpa';
		}

		val = val.replace(/^[a-z]+:\/\//i, '').replace(/\/.*$/, '').replace(/:\d+$/, '').replace(/\.+$/, '').trim().toLowerCase();
		return val;
	}

	function normalizeRecordValue(val) {
		return String(val || '').trim().replace(/\.$/, '');
	}

	function escapeHtml(s) {
		return String(s || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function fetchWithTimeout(url, opts, timeoutMs) {
		var ctrl = new AbortController();
		var timer = setTimeout(function () { ctrl.abort(); }, timeoutMs || 6500);
		var merged = Object.assign({}, opts || {}, { signal: ctrl.signal });
		return fetch(url, merged).finally(function () { clearTimeout(timer); });
	}

	/**
	 * Query DoH JSON (Google / Cloudflare) with automatic WP REST fallback.
	 */
	function queryDoH(domain, type, provider, ecs) {
		var t0 = performance.now();
		var url;
		var headers = { 'Accept': 'application/dns-json' };

		if (provider === 'cf') {
			url = 'https://cloudflare-dns.com/dns-query?name=' + encodeURIComponent(domain) + '&type=' + encodeURIComponent(type);
		} else {
			url = 'https://dns.google/resolve?name=' + encodeURIComponent(domain) + '&type=' + encodeURIComponent(type);
			if (ecs) {
				url += '&edns_client_subnet=' + encodeURIComponent(ecs);
			}
		}

		return fetchWithTimeout(url, { headers: headers }, 5500)
			.then(function (r) {
				if (!r.ok) throw new Error('HTTP ' + r.status);
				return r.json();
			})
			.then(function (json) {
				return parseDoHJson(json, type, Math.round(performance.now() - t0));
			})
			.catch(function () {
				// Automatic WP REST Fallback if browser direct CORS blocked
				var cfg = window.GawaoWTConfig || {};
				if (!cfg.restUrl) throw new Error('Direct DoH unreachable');
				var fbUrl = cfg.restUrl + 'dns-check?name=' + encodeURIComponent(domain) + '&type=' + encodeURIComponent(type);
				if (ecs) fbUrl += '&ecs=' + encodeURIComponent(ecs);
				var t1 = performance.now();
				return fetchWithTimeout(fbUrl, {}, 6500)
					.then(function (r) { return r.json(); })
					.then(function (res) {
						if (!res || !res.ok || !res.data) throw new Error('Fallback error');
						return parseDoHJson(res.data, type, res.ms || Math.round(performance.now() - t1));
					});
			});
	}

	function parseDoHJson(json, requestedType, ms) {
		var status = typeof json.Status === 'number' ? json.Status : 0;
		var ad = !!json.AD;
		var answers = [];
		var minTtl = null;

		if (Array.isArray(json.Answer)) {
			json.Answer.forEach(function (ans) {
				var rType = typeof ans.type === 'number' ? (DNS_TYPE_CODES[ans.type] || String(ans.type)) : String(ans.type || '').toUpperCase();
				if (rType === requestedType || (requestedType === 'A' && rType === 'A') || (requestedType !== 'CNAME' && rType === requestedType)) {
					answers.push(normalizeRecordValue(ans.data));
					if (typeof ans.TTL === 'number') {
						minTtl = minTtl === null ? ans.TTL : Math.min(minTtl, ans.TTL);
					}
				} else if (requestedType === 'CNAME' && rType === 'CNAME') {
					answers.push(normalizeRecordValue(ans.data));
					if (typeof ans.TTL === 'number') minTtl = ans.TTL;
				}
			});
			// If CNAME chain returned without final record match for CNAME query or vice versa
			if (answers.length === 0 && requestedType === 'CNAME') {
				json.Answer.forEach(function (ans) {
					var rType = DNS_TYPE_CODES[ans.type] || '';
					if (rType === 'CNAME') answers.push(normalizeRecordValue(ans.data));
				});
			}
		}

		return {
			ok: status === 0 && answers.length > 0,
			status: status,
			ad: ad,
			answers: answers,
			ttl: minTtl,
			ms: Math.max(1, ms || 12)
		};
	}

	/**
	 * Query Globalping real physical probes across 12 countries in a single batch measurement!
	 */
	function runGlobalpingBatch(domain, type, gpNodes, onNodeResult) {
		var locations = gpNodes.map(function (n) {
			return { country: n.country };
		});

		return fetchWithTimeout(
			'https://api.globalping.io/v1/measurements',
			{
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'Accept': 'application/json'
				},
				body: JSON.stringify({
					type: 'dns',
					target: domain,
					locations: locations,
					measurementOptions: {
						query: { type: type }
					}
				})
			},
			5000
		)
			.then(function (r) {
				if (!r.ok) throw new Error('Globalping HTTP ' + r.status);
				return r.json();
			})
			.then(function (created) {
				if (!created || !created.id) throw new Error('No measurement id');
				var measId = created.id;
				var delivered = {};

				function poll(attempt) {
					return new Promise(function (resolve) {
						setTimeout(resolve, attempt === 0 ? 750 : 950);
					})
						.then(function () {
							return fetchWithTimeout('https://api.globalping.io/v1/measurements/' + encodeURIComponent(measId), {
								headers: { 'Accept': 'application/json' }
							}, 4500);
						})
						.then(function (r) { return r.json(); })
						.then(function (data) {
							if (data && Array.isArray(data.results)) {
								data.results.forEach(function (item, idx) {
									var node = gpNodes[idx];
									if (!node || delivered[node.id]) return;
									if (item.result && item.result.status === 'finished') {
										delivered[node.id] = true;
										var rawAns = Array.isArray(item.result.answers) ? item.result.answers : [];
										var matched = [];
										var minTtl = null;
										rawAns.forEach(function (a) {
											if (String(a.type || '').toUpperCase() === type) {
												matched.push(normalizeRecordValue(a.value));
												if (typeof a.ttl === 'number') {
													minTtl = minTtl === null ? a.ttl : Math.min(minTtl, a.ttl);
												}
											}
										});
										var netLabel = (item.probe && item.probe.network) ? item.probe.network : node.provider;
										var cityLabel = (item.probe && item.probe.city) ? (item.probe.city + ', ' + node.code) : node.city;
										var ms = (item.result.timings && item.result.timings.total) ? Math.round(item.result.timings.total) : 38;
										onNodeResult(node.id, {
											ok: matched.length > 0,
											status: item.result.statusCode || 0,
											answers: matched,
											ttl: minTtl,
											ms: ms,
											providerLive: netLabel,
											cityLive: cityLabel
										});
									}
								});
							}
							if (data && data.status !== 'in-progress') {
								return delivered;
							}
							if (attempt >= 3) {
								return delivered;
							}
							return poll(attempt + 1);
						});
				}

				return poll(0);
			});
	}

	/**
	 * Build crisp geographic SVG World Map (800x400 equirectangular projection with clean continent silhouettes + grid).
	 */
	function renderWorldMapSvg(container, onPinClick) {
		var svgNs = 'http://www.w3.org/2000/svg';
		// Crisp stylized equirectangular continent paths (North America, South America, Europe, Africa, Asia, SE Asia/Japan/TW, Australia)
		var continents = [
			// North America & Greenland
			'M 48,68 L 96,56 L 146,54 L 194,64 L 236,88 L 242,118 L 214,142 L 196,174 L 176,184 L 154,166 L 136,144 L 116,122 L 96,96 L 62,88 Z',
			'M 250,36 L 296,32 L 308,54 L 278,70 L 252,58 Z',
			// Central & South America
			'M 186,186 L 214,196 L 252,208 L 284,234 L 276,274 L 252,318 L 230,356 L 216,348 L 216,298 L 204,250 L 192,216 Z',
			// Europe & UK/Scandinavia
			'M 380,78 L 392,80 L 390,98 L 378,96 Z',
			'M 412,50 L 444,44 L 458,64 L 442,84 L 418,80 Z',
			'M 386,98 L 424,88 L 468,86 L 486,106 L 466,128 L 434,132 L 408,130 L 386,118 Z',
			// Africa
			'M 382,138 L 432,136 L 474,148 L 502,184 L 490,232 L 468,288 L 446,308 L 428,286 L 420,236 L 392,204 L 374,174 Z',
			// Eurasia & Middle East & India & East Asia
			'M 472,58 L 556,48 L 656,52 L 736,68 L 742,96 L 702,118 L 684,152 L 656,178 L 626,186 L 604,168 L 580,196 L 560,170 L 528,166 L 498,154 L 478,128 L 474,92 Z',
			// Japan, Taiwan, Philippines, SE Asia Maritime
			'M 706,116 L 718,122 L 712,144 L 698,138 Z',
			'M 668,156 L 675,158 L 673,167 L 666,164 Z',
			'M 622,190 L 652,198 L 672,216 L 642,226 L 614,214 Z',
			// Australia & New Zealand
			'M 642,256 L 698,250 L 728,274 L 722,312 L 684,322 L 644,304 Z',
			'M 744,318 L 758,324 L 750,342 L 738,334 Z'
		];

		var gridLines = '';
		for (var gx = 100; gx < 800; gx += 100) {
			gridLines += '<line x1="' + gx + '" y1="0" x2="' + gx + '" y2="400" class="gwt-dns-map-grid" />';
		}
		for (var gy = 80; gy < 400; gy += 80) {
			gridLines += '<line x1="0" y1="' + gy + '" x2="800" y2="' + gy + '" class="gwt-dns-map-grid" />';
		}

		var pathsHtml = continents.map(function (d) {
			return '<path d="' + d + '" class="gwt-dns-map-land" />';
		}).join('');

		var pinsHtml = PROBE_NODES.map(function (node) {
			var pt = projectLatLon(node.lat, node.lon);
			return (
				'<g class="gwt-dns-pin is-idle" data-pin-id="' + node.id + '" transform="translate(' + pt.x + ',' + pt.y + ')" tabindex="0" role="button" aria-label="' + escapeHtml(node.city) + '">' +
				'<circle r="10" class="gwt-dns-pin-halo" />' +
				'<circle r="5.2" class="gwt-dns-pin-dot" />' +
				'<title>' + escapeHtml(node.city + ' (' + node.provider + ')') + '</title>' +
				'</g>'
			);
		}).join('');

		container.innerHTML =
			'<svg viewBox="0 0 800 400" class="gwt-dns-svg" role="img" aria-label="Global DNS Propagation Map">' +
			gridLines +
			pathsHtml +
			pinsHtml +
			'</svg>';

		container.querySelectorAll('[data-pin-id]').forEach(function (pin) {
			pin.addEventListener('click', function () {
				var pid = pin.getAttribute('data-pin-id');
				if (onPinClick) onPinClick(pid);
			});
			pin.addEventListener('mouseenter', function () {
				var pid = pin.getAttribute('data-pin-id');
				if (onPinClick) onPinClick(pid, true);
			});
		});
	}

	function initDnsChecker(root) {
		var i18n = {};
		try {
			i18n = JSON.parse(root.getAttribute('data-dns-i18n') || '{}');
		} catch (e) {}

		var domainInput = root.querySelector('[data-dns-domain]');
		var expectedInput = root.querySelector('[data-dns-expected]');
		var typeInput = root.querySelector('[data-dns-type]');
		var typeBtns = root.querySelectorAll('[data-dns-type-btn]');
		var checkBtn = root.querySelector('[data-dns-run]');
		var copyBtn = root.querySelector('[data-dns-copy]');
		var regionBtns = root.querySelectorAll('[data-dns-region]');
		var rowsTbody = root.querySelector('[data-dns-tbody]');
		var mapBox = root.querySelector('[data-dns-map]');
		var pinDetail = root.querySelector('[data-dns-pin-detail]');
		var consensusBox = root.querySelector('[data-dns-consensus]');

		var kpiProp = root.querySelector('[data-dns-kpi-prop]');
		var kpiPrimary = root.querySelector('[data-dns-kpi-primary]');
		var kpiLatency = root.querySelector('[data-dns-kpi-latency]');
		var kpiDnssec = root.querySelector('[data-dns-kpi-dnssec]');

		// Audit Tab Elements
		var auditDomainInput = root.querySelector('[data-audit-domain]');
		var auditRunBtn = root.querySelector('[data-audit-run]');
		var auditTbody = root.querySelector('[data-audit-tbody]');

		var activeRegion = 'all';
		var currentResults = {};
		var runToken = 0;

		function renderInitialRows() {
			rowsTbody.innerHTML = PROBE_NODES.map(function (n) {
				return (
					'<tr data-node-row="' + n.id + '" data-node-region="' + n.region + '">' +
					'<td class="gwt-dns-loc-cell">' +
					'<span class="gwt-dns-cc">' + escapeHtml(n.code) + '</span>' +
					'<div class="gwt-dns-loc-meta">' +
					'<strong data-node-city>' + escapeHtml(n.city) + '</strong>' +
					'<small data-node-prov>' + escapeHtml(n.provider) + '</small>' +
					'</div>' +
					'</td>' +
					'<td class="gwt-dns-ans-cell" data-node-ans><span class="gwt-muted">' + escapeHtml(i18n.ready || 'Ready') + '</span></td>' +
					'<td class="gwt-dns-stat-cell" data-node-stat><span class="gwt-dns-badge is-idle">&middot;</span></td>' +
					'</tr>'
				);
			}).join('');
			applyRegionFilter();
		}

		function applyRegionFilter() {
			rowsTbody.querySelectorAll('[data-node-row]').forEach(function (tr) {
				var reg = tr.getAttribute('data-node-region');
				tr.hidden = (activeRegion !== 'all' && reg !== activeRegion);
			});
		}

		function showPinDetail(nodeId, hoverOnly) {
			var node = PROBE_NODES.find(function (n) { return n.id === nodeId; });
			if (!node || !pinDetail) return;
			var res = currentResults[nodeId];
			var ansText = res ? (res.answers && res.answers.length ? res.answers.join(', ') : (i18n.no_record || 'No record')) : (i18n.ready || 'Ready');
			var metaText = res && res.ms ? ('TTL ' + (res.ttl !== null ? res.ttl + 's' : '-') + ' · ' + res.ms + ' ms') : node.provider;

			pinDetail.innerHTML =
				'<strong>' + escapeHtml(res && res.cityLive ? res.cityLive : node.city) + '</strong>' +
				'<span class="gwt-dns-pin-ans">' + escapeHtml(ansText) + '</span>' +
				'<small>' + escapeHtml(metaText) + '</small>';

			if (!hoverOnly) {
				var row = rowsTbody.querySelector('[data-node-row="' + nodeId + '"]');
				if (row && !row.hidden) {
					row.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
				}
			}
		}

		renderWorldMapSvg(mapBox, showPinDetail);
		renderInitialRows();

		// Quick Type Pill Sync
		typeBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var t = btn.getAttribute('data-dns-type-btn');
				typeInput.value = t;
				typeBtns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
				if (domainInput.value.trim()) {
					runPropagationCheck();
				}
			});
		});

		typeInput.addEventListener('change', function () {
			var val = typeInput.value;
			typeBtns.forEach(function (b) {
				b.classList.toggle('is-active', b.getAttribute('data-dns-type-btn') === val);
			});
		});

		regionBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				activeRegion = btn.getAttribute('data-dns-region') || 'all';
				regionBtns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
				applyRegionFilter();
			});
		});

		function updateNodeUI(nodeId, res, expectedVal) {
			currentResults[nodeId] = res;
			var row = rowsTbody.querySelector('[data-node-row="' + nodeId + '"]');
			var pin = mapBox.querySelector('[data-pin-id="' + nodeId + '"]');

			var isResolved = !!(res && res.ok && res.answers && res.answers.length > 0);
			var matchesExpected = true;
			if (isResolved && expectedVal) {
				var expLower = expectedVal.toLowerCase();
				matchesExpected = res.answers.some(function (a) {
					return a.toLowerCase().indexOf(expLower) !== -1;
				});
			}

			var stateClass = !isResolved ? 'is-fail' : (matchesExpected ? 'is-ok' : 'is-warn');

			if (pin) {
				pin.setAttribute('class', 'gwt-dns-pin ' + stateClass);
			}

			if (row) {
				if (res.cityLive) {
					var cEl = row.querySelector('[data-node-city]');
					if (cEl) cEl.textContent = res.cityLive;
				}
				if (res.providerLive) {
					var pEl = row.querySelector('[data-node-prov]');
					if (pEl) pEl.textContent = res.providerLive;
				}
				var ansCell = row.querySelector('[data-node-ans]');
				var statCell = row.querySelector('[data-node-stat]');

				if (isResolved) {
					var lines = res.answers.map(function (a) {
						return '<code class="gwt-dns-val">' + escapeHtml(a) + '</code>';
					}).join('');
					var ttlPart = res.ttl !== null && res.ttl !== undefined ? '<span class="gwt-dns-ttl">TTL ' + res.ttl + 's</span>' : '';
					ansCell.innerHTML = '<div class="gwt-dns-ans-wrap">' + lines + ttlPart + '</div>';
				} else {
					ansCell.innerHTML = '<span class="gwt-dns-nx">' + escapeHtml(i18n.no_record || 'No record / NXDOMAIN') + '</span>';
				}

				var iconSym = stateClass === 'is-ok' ? '&#10003;' : (stateClass === 'is-warn' ? '!' : '&#10005;');
				statCell.innerHTML =
					'<span class="gwt-dns-badge ' + stateClass + '">' + iconSym + '</span>' +
					'<small class="gwt-dns-ms">' + (res.ms || 0) + ' ms</small>';
			}

			refreshSummaryKpis(expectedVal);
		}

		function refreshSummaryKpis(expectedVal) {
			var keys = Object.keys(currentResults);
			var totalNodes = PROBE_NODES.length;
			var okCount = 0;
			var sumMs = 0;
			var ttlSample = null;
			var anyAd = false;
			var freq = {};

			keys.forEach(function (k) {
				var r = currentResults[k];
				if (!r) return;
				sumMs += (r.ms || 0);
				if (r.ad) anyAd = true;
				if (r.ok && r.answers && r.answers.length) {
					var expOk = true;
					if (expectedVal) {
						var expL = expectedVal.toLowerCase();
						expOk = r.answers.some(function (a) { return a.toLowerCase().indexOf(expL) !== -1; });
					}
					if (expOk) okCount++;
					if (ttlSample === null && r.ttl !== null) ttlSample = r.ttl;
					var joined = r.answers.slice().sort().join(', ');
					freq[joined] = (freq[joined] || 0) + 1;
				}
			});

			var pct = keys.length ? Math.round((okCount / totalNodes) * 100) : 0;
			if (kpiProp) {
				kpiProp.textContent = okCount + ' / ' + totalNodes + ' (' + pct + '%)';
			}

			var sortedVals = Object.keys(freq).sort(function (a, b) { return freq[b] - freq[a]; });
			if (kpiPrimary) {
				kpiPrimary.textContent = sortedVals.length ? sortedVals[0].split(',')[0] : '-';
			}

			if (kpiLatency) {
				var avgMs = keys.length ? Math.round(sumMs / keys.length) : 0;
				kpiLatency.textContent = (ttlSample !== null ? 'TTL ' + ttlSample + 's · ' : '') + avgMs + ' ms';
			}

			if (kpiDnssec) {
				kpiDnssec.textContent = anyAd ? (i18n.dnssec_on || 'Signed (Valid AD)') : (i18n.dnssec_off || 'Unsigned');
			}

			if (consensusBox) {
				if (sortedVals.length === 0) {
					consensusBox.innerHTML = '';
				} else {
					consensusBox.innerHTML = sortedVals.slice(0, 3).map(function (val) {
						var cnt = freq[val];
						var share = Math.round((cnt / totalNodes) * 100);
						return (
							'<div class="gwt-dns-cons-item">' +
							'<div class="gwt-dns-cons-top"><code>' + escapeHtml(val) + '</code><strong>' + cnt + '/' + totalNodes + ' (' + share + '%)</strong></div>' +
							'<div class="gwt-dns-cons-bar"><span style="width:' + share + '%"></span></div>' +
							'</div>'
						);
					}).join('');
				}
			}
		}

		function runPropagationCheck() {
			var rType = (typeInput.value || 'A').toUpperCase();
			var domain = cleanInputDomain(domainInput.value, rType);
			if (!domain || domain.indexOf('.') === -1) {
				domainInput.focus();
				return;
			}
			if (rType !== 'PTR') {
				domainInput.value = domain;
			}
			if (auditDomainInput && !auditDomainInput.value.trim() && rType !== 'PTR') {
				auditDomainInput.value = domain;
			}

			var expectedVal = expectedInput ? expectedInput.value.trim() : '';
			var myToken = ++runToken;
			currentResults = {};

			checkBtn.disabled = true;
			PROBE_NODES.forEach(function (n) {
				var pin = mapBox.querySelector('[data-pin-id="' + n.id + '"]');
				if (pin) pin.setAttribute('class', 'gwt-dns-pin is-loading');
				var row = rowsTbody.querySelector('[data-node-row="' + n.id + '"]');
				if (row) {
					row.querySelector('[data-node-ans]').innerHTML = '<span class="gwt-muted">' + escapeHtml(i18n.checking || 'Querying...') + '</span>';
					row.querySelector('[data-node-stat]').innerHTML = '<span class="gwt-dns-badge is-loading">&hellip;</span>';
				}
			});

			var directNodes = PROBE_NODES.filter(function (n) { return n.mode !== 'gp'; });
			var gpNodes = PROBE_NODES.filter(function (n) { return n.mode === 'gp'; });

			// 1. Fire immediate DoH + ECS queries
			var directPromises = directNodes.map(function (node) {
				var prov = node.mode === 'cf' ? 'cf' : 'gg';
				return queryDoH(domain, rType, prov, node.ecs)
					.then(function (res) {
						if (myToken !== runToken) return;
						updateNodeUI(node.id, res, expectedVal);
					})
					.catch(function () {
						if (myToken !== runToken) return;
						updateNodeUI(node.id, { ok: false, answers: [], ttl: null, ms: 0 }, expectedVal);
					});
			});

			// 2. Fire Globalping batch across physical probes, and gracefully fill any missing probe via regional ECS DoH
			var gpPromise = runGlobalpingBatch(domain, rType, gpNodes, function (nodeId, res) {
				if (myToken !== runToken) return;
				updateNodeUI(nodeId, res, expectedVal);
			})
				.catch(function () {
					return {};
				})
				.then(function (deliveredMap) {
					if (myToken !== runToken) return;
					var missing = gpNodes.filter(function (n) { return !deliveredMap || !deliveredMap[n.id]; });
					return Promise.all(
						missing.map(function (node) {
							return queryDoH(domain, rType, 'gg', node.ecs)
								.then(function (res) {
									if (myToken !== runToken) return;
									updateNodeUI(node.id, res, expectedVal);
								})
								.catch(function () {
									if (myToken !== runToken) return;
									updateNodeUI(node.id, { ok: false, answers: [], ttl: null, ms: 0 }, expectedVal);
								});
						})
					);
				});

			Promise.all([Promise.all(directPromises), gpPromise]).finally(function () {
				if (myToken === runToken) {
					checkBtn.disabled = false;
					showPinDetail('th-bkk', true);
				}
			});
		}

		checkBtn.addEventListener('click', runPropagationCheck);
		domainInput.addEventListener('keydown', function (e) {
			if (e.key === 'Enter') {
				e.preventDefault();
				runPropagationCheck();
			}
		});

		if (copyBtn) {
			copyBtn.addEventListener('click', function () {
				var rType = (typeInput.value || 'A').toUpperCase();
				var domain = domainInput.value.trim() || 'example.com';
				var lines = ['DNS Propagation Report: ' + domain + ' (' + rType + ')'];
				PROBE_NODES.forEach(function (n) {
					var r = currentResults[n.id];
					var ans = r && r.ok ? r.answers.join(', ') : 'NXDOMAIN';
					lines.push('[' + n.code + '] ' + n.city + ': ' + ans + (r && r.ttl ? ' (TTL ' + r.ttl + 's)' : ''));
				});
				if (window.GawaoWT && window.GawaoWT.copyText) {
					window.GawaoWT.copyText(lines.join('\n'), copyBtn);
				}
			});
		}

		// Tab 2: 1-Click Email & Domain DNS Security Audit
		function runDomainAudit() {
			if (!auditDomainInput || !auditTbody) return;
			var domain = cleanInputDomain(auditDomainInput.value, 'A').replace(/^www\./, '');
			if (!domain || domain.indexOf('.') === -1) {
				auditDomainInput.focus();
				return;
			}
			auditDomainInput.value = domain;
			auditRunBtn.disabled = true;
			auditTbody.innerHTML = '<tr><td colspan="4" class="gwt-muted" style="padding:18px;">' + escapeHtml(i18n.checking || 'Auditing DNS records...') + '</td></tr>';

			Promise.all([
				queryDoH(domain, 'NS', 'cf', ''),
				queryDoH(domain, 'A', 'cf', ''),
				queryDoH(domain, 'AAAA', 'cf', ''),
				queryDoH(domain, 'MX', 'cf', ''),
				queryDoH(domain, 'TXT', 'cf', ''),
				queryDoH('_dmarc.' + domain, 'TXT', 'cf', ''),
				queryDoH(domain, 'CAA', 'cf', '')
			])
				.then(function (arr) {
					var nsRes = arr[0], aRes = arr[1], aaaaRes = arr[2], mxRes = arr[3], txtRes = arr[4], dmarcRes = arr[5], caaRes = arr[6];
					var rows = [];

					// 1. Nameservers & DNSSEC
					var nsCnt = nsRes.answers.length;
					rows.push({
						check: 'NS & DNSSEC',
						state: nsCnt >= 2 ? 'is-ok' : 'is-warn',
						badge: nsCnt >= 2 ? 'PASS' : 'WARN',
						record: nsCnt ? nsRes.answers.join('\n') : (i18n.missing || 'Missing'),
						note: (nsCnt >= 2 ? (i18n.aud_ns_ok || 'Redundant authoritative nameservers configured.') : (i18n.aud_ns_warn || 'At least 2 nameservers are recommended.')) +
							' · DNSSEC: ' + (aRes.ad || nsRes.ad ? (i18n.dnssec_on || 'Signed') : (i18n.dnssec_off || 'Unsigned'))
					});

					// 2. Web IPv4 + IPv6
					var webIps = aRes.answers.concat(aaaaRes.answers);
					rows.push({
						check: 'Web (A / AAAA)',
						state: aRes.answers.length ? 'is-ok' : 'is-fail',
						badge: aRes.answers.length ? (aaaaRes.answers.length ? 'DUAL-STACK' : 'IPv4 OK') : 'MISSING',
						record: webIps.length ? webIps.join('\n') : (i18n.missing || 'No A/AAAA record'),
						note: aaaaRes.answers.length ? (i18n.aud_v6_ok || 'Both IPv4 and IPv6 (Dual-Stack) are active.') : (i18n.aud_v6_tip || 'IPv4 active; adding AAAA enables modern IPv6 reachability.')
					});

					// 3. MX
					rows.push({
						check: 'Mail (MX)',
						state: mxRes.answers.length ? 'is-ok' : 'is-warn',
						badge: mxRes.answers.length ? 'PASS' : 'NONE',
						record: mxRes.answers.length ? mxRes.answers.join('\n') : (i18n.missing || 'No MX records'),
						note: mxRes.answers.length ? (i18n.aud_mx_ok || 'Mail exchange servers detected.') : (i18n.aud_mx_none || 'No inbound mail server configured for this apex domain.')
					});

					// 4. SPF
					var spfList = txtRes.answers.map(function (t) { return t.replace(/^"|"$/g, ''); }).filter(function (t) { return /^v=spf1\b/i.test(t); });
					var spfState = 'is-fail', spfBadge = 'MISSING', spfNote = i18n.aud_spf_miss || 'Missing SPF TXT record — anyone can spoof emails from your domain.';
					if (spfList.length > 1) {
						spfState = 'is-fail';
						spfBadge = 'DUPLICATE';
						spfNote = i18n.aud_spf_dup || 'Multiple v=spf1 records cause RFC 7208 PermError! Merge into 1 record.';
					} else if (spfList.length === 1) {
						var spf = spfList[0];
						if (/\+all\b/i.test(spf)) {
							spfState = 'is-fail';
							spfBadge = 'INSECURE +all';
							spfNote = i18n.aud_spf_plus || 'Critical risk: +all authorizes every server on Earth to send as your domain!';
						} else if (/-all\b/i.test(spf) || /~all\b/i.test(spf)) {
							spfState = 'is-ok';
							spfBadge = /-all\b/i.test(spf) ? 'STRICT (-all)' : 'SOFTFAIL (~all)';
							spfNote = i18n.aud_spf_ok || 'Valid SPF policy restricting unauthorized senders.';
						} else {
							spfState = 'is-warn';
							spfBadge = 'NEUTRAL';
							spfNote = i18n.aud_spf_ok || 'SPF present; consider ending with ~all or -all.';
						}
					}
					rows.push({
						check: 'SPF (TXT)',
						state: spfState,
						badge: spfBadge,
						record: spfList.length ? spfList.join('\n') : (i18n.missing || 'No v=spf1 record'),
						note: spfNote
					});

					// 5. DMARC
					var dmarcList = dmarcRes.answers.map(function (t) { return t.replace(/^"|"$/g, ''); }).filter(function (t) { return /^v=DMARC1\b/i.test(t); });
					var dmState = 'is-fail', dmBadge = 'MISSING', dmNote = i18n.aud_dm_miss || 'Missing _dmarc TXT record (required by Gmail & Yahoo bulk sender rules).';
					if (dmarcList.length >= 1) {
						var dm = dmarcList[0];
						if (/p=(reject|quarantine)/i.test(dm)) {
							dmState = 'is-ok';
							dmBadge = /p=reject/i.test(dm) ? 'ENFORCED (reject)' : 'QUARANTINE';
							dmNote = i18n.aud_dm_ok || 'Strong DMARC anti-spoofing enforcement active.';
						} else {
							dmState = 'is-warn';
							dmBadge = 'MONITOR (p=none)';
							dmNote = i18n.aud_dm_none || 'DMARC is in monitoring mode (p=none); upgrade to quarantine/reject once verified.';
						}
					}
					rows.push({
						check: 'DMARC (_dmarc)',
						state: dmState,
						badge: dmBadge,
						record: dmarcList.length ? dmarcList.join('\n') : (i18n.missing || 'No _dmarc record'),
						note: dmNote
					});

					// 6. CAA
					rows.push({
						check: 'SSL Lock (CAA)',
						state: caaRes.answers.length ? 'is-ok' : 'is-warn',
						badge: caaRes.answers.length ? 'RESTRICTED' : 'OPTIONAL',
						record: caaRes.answers.length ? caaRes.answers.join('\n') : (i18n.aud_caa_none_val || 'Any CA permitted'),
						note: caaRes.answers.length ? (i18n.aud_caa_ok || 'CAA restricts which Certificate Authorities can issue TLS certs.') : (i18n.aud_caa_tip || 'Optional: Add CAA record to restrict unauthorized SSL certificate issuance.')
					});

					auditTbody.innerHTML = rows.map(function (r) {
						return (
							'<tr>' +
							'<td><strong>' + escapeHtml(r.check) + '</strong></td>' +
							'<td><span class="gwt-dns-badge is-pill ' + r.state + '">' + escapeHtml(r.badge) + '</span></td>' +
							'<td><pre class="gwt-dns-raw">' + escapeHtml(r.record) + '</pre></td>' +
							'<td class="gwt-dns-note">' + escapeHtml(r.note) + '</td>' +
							'</tr>'
						);
					}).join('');
				})
				.finally(function () {
					auditRunBtn.disabled = false;
				});
		}

		if (auditRunBtn && auditDomainInput) {
			auditRunBtn.addEventListener('click', runDomainAudit);
			auditDomainInput.addEventListener('keydown', function (e) {
				if (e.key === 'Enter') {
					e.preventDefault();
					runDomainAudit();
				}
			});
		}

		// Auto-run a clean initial demo on gawao.com so the map & table look alive immediately!
		if (domainInput && !domainInput.value.trim()) {
			domainInput.value = 'gawao.com';
			runPropagationCheck();
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('[data-gwt-tool="dns-propagation-checker"]').forEach(initDnsChecker);
	});
})();
