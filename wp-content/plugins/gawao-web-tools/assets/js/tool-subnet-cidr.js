/**
 * Tool 10 (Phase 1B): IPv4 Subnet / CIDR Calculator & WireGuard AllowedIPs Split-Tunnel Calculator
 */
(function () {
	'use strict';

	function ipToInt(ip) {
		var parts = (ip || '').trim().split('.');
		if (parts.length !== 4) return null;
		var val = 0;
		for (var i = 0; i < 4; i++) {
			if (!/^\d+$/.test(parts[i])) return null;
			var n = parseInt(parts[i], 10);
			if (n < 0 || n > 255) return null;
			val = ((val << 8) | n) >>> 0;
		}
		return val >>> 0;
	}

	function intToIp(num) {
		return [
			(num >>> 24) & 255,
			(num >>> 16) & 255,
			(num >>> 8) & 255,
			num & 255
		].join('.');
	}

	function prefixToMask(prefix) {
		if (prefix <= 0) return 0;
		if (prefix >= 32) return 0xFFFFFFFF >>> 0;
		return (~((1 << (32 - prefix)) - 1)) >>> 0;
	}

	function parseCidr(str) {
		var m = (str || '').trim().match(/^(\d+\.\d+\.\d+\.\d+)\s*\/\s*(\d+)$/);
		if (!m) return null;
		var ip = ipToInt(m[1]);
		var p = parseInt(m[2], 10);
		if (ip === null || p < 0 || p > 32) return null;
		var mask = prefixToMask(p);
		var start = (ip & mask) >>> 0;
		var size = p === 0 ? 4294967296 : Math.pow(2, 32 - p);
		var end = (start + size - 1) >>> 0;
		return { start: start, end: end, prefix: p };
	}

	// Subtract one CIDR range [bStart, bEnd] from [aStart, aEnd] into minimal aligned CIDRs
	function subtractInterval(a, b) {
		if (b.end < a.start || b.start > a.end) return [a];
		if (b.start <= a.start && b.end >= a.end) return [];
		// Split a into two halves (prefix + 1)
		var nextP = a.prefix + 1;
		var halfSize = Math.pow(2, 32 - nextP);
		var left = { start: a.start, end: (a.start + halfSize - 1) >>> 0, prefix: nextP };
		var right = { start: (a.start + halfSize) >>> 0, end: a.end, prefix: nextP };
		return subtractInterval(left, b).concat(subtractInterval(right, b));
	}

	function init() {
		var root = document.getElementById('gwt-tool-subnet');
		if (!root) return;
		var WT = window.GawaoWT;

		// Tab 1: IPv4 Subnet Calculator
		var elIp = document.getElementById('gwt-sub-ip');
		var elCidr = document.getElementById('gwt-sub-cidr');
		var elNet = document.getElementById('gwt-sub-net');
		var elMask = document.getElementById('gwt-sub-mask');
		var elBcast = document.getElementById('gwt-sub-bcast');
		var elRange = document.getElementById('gwt-sub-range');
		var elHosts = document.getElementById('gwt-sub-hosts');
		var elScope = document.getElementById('gwt-sub-scope');
		var elBin = document.getElementById('gwt-sub-bin');

		function calcSubnet() {
			var ipInt = ipToInt(elIp.value);
			var p = parseInt(elCidr.value || '24', 10);
			if (ipInt === null) {
				elNet.textContent = 'Invalid IPv4';
				return;
			}
			var mask = prefixToMask(p);
			var wild = (~mask) >>> 0;
			var net = (ipInt & mask) >>> 0;
			var bcast = (net | wild) >>> 0;

			var firstHost = p >= 31 ? net : ((net + 1) >>> 0);
			var lastHost = p >= 31 ? bcast : ((bcast - 1) >>> 0);
			var usable = p === 32 ? 1 : (p === 31 ? 2 : Math.max(0, Math.pow(2, 32 - p) - 2));

			elNet.textContent = intToIp(net) + '/' + p;
			elMask.textContent = intToIp(mask) + ' (Wildcard: ' + intToIp(wild) + ')';
			elBcast.textContent = intToIp(bcast);
			elRange.textContent = intToIp(firstHost) + ' – ' + intToIp(lastHost);
			elHosts.textContent = WT.fmtNum(usable, 0);

			// RFC1918 / CGNAT detection
			var o1 = (ipInt >>> 24) & 255;
			var o2 = (ipInt >>> 16) & 255;
			var scope = 'Public Routable IPv4';
			if (o1 === 10 || (o1 === 172 && o2 >= 16 && o2 <= 31) || (o1 === 192 && o2 === 168)) {
				scope = 'Private LAN (RFC 1918)';
			} else if (o1 === 100 && o2 >= 64 && o2 <= 127) {
				scope = 'Carrier-Grade NAT / Tailscale (RFC 6598)';
			} else if (o1 === 127) {
				scope = 'Loopback (127.0.0.0/8)';
			}
			elScope.textContent = scope;

			var binStr = [0, 1, 2, 3].map(function (idx) {
				var oct = (ipInt >>> ((3 - idx) * 8)) & 255;
				return ('00000000' + oct.toString(2)).slice(-8);
			}).join('.');
			elBin.textContent = 'IP Binary:   ' + binStr + '\nNetwork Bits: ' + p + ' bits · Host Bits: ' + (32 - p) + ' bits';
		}

		[elIp, elCidr].forEach(function (el) {
			el.addEventListener('input', calcSubnet);
			el.addEventListener('change', calcSubnet);
		});

		// Tab 2: WireGuard AllowedIPs Split-Tunnel Calculator
		var wgAllow = document.getElementById('gwt-wg-allow');
		var wgExclude = document.getElementById('gwt-wg-exclude');
		var wgOut = document.getElementById('gwt-wg-out');
		var wgCount = document.getElementById('gwt-wg-count');

		function calcWireGuard() {
			var pool = [];
			(wgAllow.value || '0.0.0.0/0').split(/[\s,]+/).forEach(function (tok) {
				var c = parseCidr(tok);
				if (c) pool.push(c);
			});

			var excludes = [];
			(wgExclude.value || '').split(/[\s,]+/).forEach(function (tok) {
				var c = parseCidr(tok);
				if (c) excludes.push(c);
			});

			excludes.forEach(function (ex) {
				var nextPool = [];
				pool.forEach(function (item) {
					nextPool = nextPool.concat(subtractInterval(item, ex));
				});
				pool = nextPool;
			});

			var cidrs = pool.map(function (r) {
				return intToIp(r.start) + '/' + r.prefix;
			});
			wgCount.textContent = cidrs.length + ' CIDR blocks';
			wgOut.textContent = '[Peer]\n# Route traffic via WireGuard EXCEPT excluded LAN subnets:\nAllowedIPs = ' + cidrs.join(', ');
		}

		[wgAllow, wgExclude].forEach(function (el) {
			el.addEventListener('input', calcWireGuard);
		});

		calcSubnet();
		calcWireGuard();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
