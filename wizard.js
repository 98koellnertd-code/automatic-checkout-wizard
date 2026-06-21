/* Site Forge Wizard – Frontend-Logik (Vanilla JS, kein jQuery nötig).
 * Erwartet globales SFW-Objekt aus wp_localize_script. */
(function () {
	'use strict';

	var root = document.getElementById('sfw-wizard');
	if (!root || typeof SFW === 'undefined') return;

	var state = {
		step: 1,
		package: null,
		domainOk: false,
		demo: null,
		logoUrl: '',
		imageUrls: []
	};

	var euro = function (cents) {
		return (cents / 100).toLocaleString('de-DE', { minimumFractionDigits: 2 }) + ' €';
	};

	/* ---------- Schritt 1: Paket-Cards rendern ---------- */
	function renderCards() {
		var wrap = document.getElementById('sfw-cards');
		wrap.innerHTML = '';
		Object.keys(SFW.packages).forEach(function (key) {
			var p = SFW.packages[key];
			var card = document.createElement('div');
			card.className = 'sfw-card' + (p.highlight ? ' is-highlight' : '');
			card.dataset.key = key;
			card.innerHTML =
				(p.highlight ? '<span class="sfw-card-badge">Beliebt</span>' : '') +
				'<div class="sfw-card-name">' + p.label + '</div>' +
				'<div class="sfw-card-price">' + euro(p.monthly_cents) + '<small>/Monat</small></div>' +
				'<div class="sfw-card-setup">+ ' + euro(p.setup_cents) + ' einmalig · 1. Monat gratis</div>' +
				'<ul>' + p.features.map(function (f) { return '<li>' + f + '</li>'; }).join('') + '</ul>';
			card.addEventListener('click', function () { selectPackage(key); });
			wrap.appendChild(card);
		});
	}

	function selectPackage(key) {
		state.package = key;
		document.querySelectorAll('.sfw-card').forEach(function (c) {
			c.classList.toggle('is-selected', c.dataset.key === key);
		});
	}

	/* ---------- Schritt 3: Unternehmens-Variablen rendern ---------- */
	function renderVariables() {
		var wrap = document.getElementById('sfw-vargrid');
		wrap.innerHTML = '';
		(SFW.variables || []).forEach(function (v) {
			var field = document.createElement('div');
			field.className = 'sfw-varfield';
			field.innerHTML =
				'<label for="sfw-var-' + v.id + '">' + v.label + '</label>' +
				'<input class="sfw-input" type="text" id="sfw-var-' + v.id + '" data-var="' + v.id + '" placeholder="' + v.placeholder + '" />';
			wrap.appendChild(field);
		});
	}

	// Liefert den eingegebenen Wert einer Variable, sonst den Fallback-Text
	// aus der Konfiguration (z. B. "Mehrere" statt "{employee_count}").
	function getVarValue(id) {
		if (id === 'company_name') {
			var company = document.getElementById('sfw-company');
			var val = company ? company.value.trim() : '';
			return val || 'Deine Firma';
		}
		var input = document.getElementById('sfw-var-' + id);
		var val = input ? input.value.trim() : '';
		if (val) return val;
		var def = (SFW.variables || []).find(function (v) { return v.id === id; });
		return def ? def.fallback : '';
	}

	// Ersetzt {variable} in einem Text durch den eingegebenen Wert oder Fallback.
	function substitute(text) {
		return (text || '').replace(/\{(\w+)\}/g, function (match, id) {
			return getVarValue(id);
		});
	}

	// Liefert den Text eines Feldes – eigene Eingabe, sonst der Platzhalter
	// (der selbst {variable}-Muster enthalten darf) mit Substitution.
	function getText(inputId) {
		var el = document.getElementById(inputId);
		if (!el) return '';
		var val = el.value.trim();
		if (val) return substitute(val);
		return substitute(el.getAttribute('placeholder') || '');
	}

	/* ---------- Schritt 3: Demos rendern + Theme anwenden ----------
	 * Kein Live-iframe mehr: die echten Demos laufen auf eigenen Domains und
	 * zeigen dort (weil wir als Admin eingeloggt sind) die Kubio-Editor-Leiste
	 * im iframe – das lässt sich von hier aus nicht unterdrücken. Stattdessen
	 * ein schnelles, immer saubere CSS-Mockup in den Demo-Farben + Link zur
	 * echten Live-Demo (öffnet in neuem Tab, ohne Editor-Kontext-Probleme). */
	function renderDemos() {
		var wrap = document.getElementById('sfw-demos');
		wrap.innerHTML = '';
		SFW.demos.forEach(function (d) {
			var t = d.theme || {};
			var primary = t.primary || '#0052CC';
			var accent = t.accent || '#FF5A4D';
			var bg = t.background || '#FFFFFF';
			var el = document.createElement('div');
			el.className = 'sfw-demo';
			el.dataset.id = d.id;
			el.innerHTML =
				'<div class="sfw-demo-mock" data-style="' + (t.style || '') + '" style="background:' + bg + '">' +
					'<div class="sfw-demo-mock-header"><span></span><span></span></div>' +
					'<div class="sfw-demo-mock-hero" style="background:linear-gradient(135deg,' + primary + ',' + shade(primary, -25) + ')">' +
						'<span class="sfw-demo-mock-line"></span>' +
						'<span class="sfw-demo-mock-line short"></span>' +
						'<span class="sfw-demo-mock-btn" style="background:' + accent + '"></span>' +
					'</div>' +
				'</div>' +
				'<div class="sfw-demo-label">' + d.label +
					' <a class="sfw-demo-live" href="' + d.url + '" target="_blank" rel="noopener" ' +
					'onclick="event.stopPropagation();">Live ansehen ↗</a></div>';
			el.addEventListener('click', function () {
				state.demo = d.id;
				document.querySelectorAll('.sfw-demo').forEach(function (x) {
					x.classList.toggle('is-selected', x.dataset.id === d.id);
				});
				applyDemoTheme(d);
				updatePreview();
			});
			wrap.appendChild(el);
		});
	}

	// Übernimmt Farben + Stil-Charakter (Schrift/Form) der gewählten Demo.
	// Der Kunde kann die Farben danach jederzeit überschreiben.
	function applyDemoTheme(demo) {
		if (!demo || !demo.theme) return;
		document.getElementById('sfw-color-primary').value = demo.theme.primary;
		document.getElementById('sfw-color-accent').value = demo.theme.accent;
		document.getElementById('sfw-color-bg').value = demo.theme.background;
		document.getElementById('sfw-preview').dataset.style = demo.theme.style || '';
	}

	/* ---------- Schritt 3: Datei-Uploads (Logo + Bilder) ---------- */
	function uploadFile(file) {
		var fd = new FormData();
		fd.append('file', file);
		return fetch(SFW.rest + 'upload', {
			method: 'POST',
			headers: { 'X-WP-Nonce': SFW.nonce },
			body: fd
		}).then(function (r) { return r.json(); }).then(function (res) {
			if (!res.url) throw new Error(res.error || 'Upload fehlgeschlagen.');
			return res.url;
		});
	}

	function bindUploads() {
		var logoInput = document.getElementById('sfw-logo');
		var logoStatus = document.getElementById('sfw-logo-status');
		logoInput.addEventListener('change', function () {
			var file = logoInput.files[0];
			if (!file) return;
			logoStatus.className = 'sfw-upload-status';
			logoStatus.textContent = 'Lade hoch …';
			uploadFile(file).then(function (url) {
				state.logoUrl = url;
				logoStatus.className = 'sfw-upload-status ok';
				logoStatus.textContent = '✓ Logo hochgeladen';
				updatePreview();
			}).catch(function (e) {
				logoStatus.className = 'sfw-upload-status err';
				logoStatus.textContent = e.message;
			});
		});

		var imgInput = document.getElementById('sfw-images');
		var imgStatus = document.getElementById('sfw-images-status');
		var gallery = document.getElementById('sfw-gallery');
		imgInput.addEventListener('change', function () {
			var files = Array.prototype.slice.call(imgInput.files);
			if (!files.length) return;
			imgStatus.className = 'sfw-upload-status';
			imgStatus.textContent = 'Lade ' + files.length + ' Bild(er) hoch …';
			Promise.all(files.map(function (file) {
				return uploadFile(file).then(function (url) {
					state.imageUrls.push(url);
					var img = document.createElement('img');
					img.src = url;
					gallery.appendChild(img);
				});
			})).then(function () {
				imgStatus.className = 'sfw-upload-status ok';
				imgStatus.textContent = '✓ ' + files.length + ' Bild(er) hochgeladen';
				updatePreview();
			}).catch(function (e) {
				imgStatus.className = 'sfw-upload-status err';
				imgStatus.textContent = e.message;
			});
		});
	}

	/* ---------- Live-Vorschau (Schritt 3) ---------- */
	function updatePreview() {
		var domain = document.getElementById('sfw-domain');
		var company = document.getElementById('sfw-company');

		document.getElementById('sfw-prev-url').textContent =
			(domain.value || 'deinefirma.de').replace(/^https?:\/\//, '');

		var companyName = company.value.trim() || 'Deine Firma';
		document.getElementById('sfw-prev-brand').textContent = companyName;
		document.getElementById('sfw-prev-footer-text').textContent =
			'© ' + companyName + ' · ' + new Date().getFullYear();

		document.getElementById('sfw-prev-headline').textContent = getText('sfw-text-hero-headline');
		document.getElementById('sfw-prev-sub').textContent = getText('sfw-text-hero-sub');
		document.getElementById('sfw-prev-about').textContent = getText('sfw-text-about');
		document.getElementById('sfw-prev-services').textContent = getText('sfw-text-services');
		document.getElementById('sfw-prev-cta').textContent =
			document.getElementById('sfw-text-cta').value.trim() || 'Jetzt Kontakt aufnehmen';

		var logo = document.getElementById('sfw-prev-logo');
		if (state.logoUrl) {
			logo.src = state.logoUrl;
			logo.style.display = 'inline-block';
		} else {
			logo.style.display = 'none';
		}

		var gallery = document.getElementById('sfw-prev-gallery');
		gallery.innerHTML = '';
		state.imageUrls.slice(0, 4).forEach(function (url) {
			var img = document.createElement('img');
			img.src = url;
			gallery.appendChild(img);
		});

		applyColors();
	}

	// Hex-Farbe abdunkeln/aufhellen
	function shade(hex, pct) {
		var n = parseInt(hex.slice(1), 16);
		var r = Math.max(0, Math.min(255, (n >> 16) + pct));
		var g = Math.max(0, Math.min(255, ((n >> 8) & 0xff) + pct));
		var b = Math.max(0, Math.min(255, (n & 0xff) + pct));
		return '#' + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1);
	}

	function applyColors() {
		var primary = document.getElementById('sfw-color-primary').value;
		var accent = document.getElementById('sfw-color-accent').value;
		var bg = document.getElementById('sfw-color-bg').value;

		document.getElementById('sfw-prev-hero').style.background =
			'linear-gradient(135deg,' + primary + ',' + shade(primary, -25) + ')';
		document.getElementById('sfw-prev-cta').style.background = accent;
		document.getElementById('sfw-prev-header').style.background = bg;
		document.querySelectorAll('.sfw-preview-section').forEach(function (s) {
			s.style.background = bg;
		});
		document.getElementById('sfw-prev-footer').style.background = shade(primary, -40);
		document.getElementById('sfw-prev-footer').style.color = '#fff';
	}

	function bindPreviewInputs() {
		var ids = [
			'sfw-domain', 'sfw-company', 'sfw-color-primary', 'sfw-color-accent', 'sfw-color-bg',
			'sfw-text-hero-headline', 'sfw-text-hero-sub', 'sfw-text-about', 'sfw-text-services', 'sfw-text-cta'
		];
		ids.forEach(function (id) {
			var el = document.getElementById(id);
			if (el) el.addEventListener('input', updatePreview);
		});
		document.addEventListener('input', function (e) {
			if (e.target && e.target.dataset && e.target.dataset.var) updatePreview();
		});
	}

	/* ---------- Schritt 2: Domain-Verfügbarkeit ---------- */
	function bindDomainCheck() {
		var btn = document.getElementById('sfw-domain-check');
		var input = document.getElementById('sfw-domain');
		var status = document.getElementById('sfw-domain-status');

		// Temporär: Domain-Check überspringen mit "test" als Domain
		input.addEventListener('input', function () {
			if (input.value.trim().toLowerCase() === 'test') {
				status.className = 'sfw-domain-status ok';
				status.textContent = '✓ Test-Modus aktiv';
				state.domainOk = true;
			}
		});

		btn.addEventListener('click', function () {
			var domain = input.value.trim();
			if (!domain) { return; }
			status.className = 'sfw-domain-status load';
			status.textContent = 'Prüfe Verfügbarkeit …';
			state.domainOk = false;

			fetch(SFW.rest + 'domain-check', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': SFW.nonce },
				body: JSON.stringify({ domain: domain })
			})
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (res.available === true) {
						status.className = 'sfw-domain-status ok';
						status.textContent = '✓ ' + res.message;
						state.domainOk = true;
					} else if (res.reason === 'api_error' || res.available === null) {
						status.className = 'sfw-domain-status load';
						status.textContent = '⚠ ' + res.message;
					} else {
						status.className = 'sfw-domain-status no';
						status.textContent = '✗ ' + (res.message || 'Nicht verfügbar.');
					}
				})
				.catch(function () {
					status.className = 'sfw-domain-status no';
					status.textContent = 'Prüfung fehlgeschlagen. Bitte erneut versuchen.';
				});
		});
	}

	/* ---------- Schritt 4: Zusammenfassung ---------- */
	function renderSummary() {
		var wrap = document.getElementById('sfw-summary');
		if (!state.package) { wrap.innerHTML = '<p>Bitte zuerst ein Paket wählen.</p>'; return; }
		var p = SFW.packages[state.package];
		wrap.innerHTML =
			'<div class="sfw-summary-row"><span>Paket ' + p.label + ' (mtl.)</span><strong>' + euro(p.monthly_cents) + '</strong></div>' +
			'<div class="sfw-summary-row"><span>Einrichtung (einmalig)</span><strong>' + euro(p.setup_cents) + '</strong></div>' +
			'<div class="sfw-summary-row"><span>1. Monat</span><strong>0,00 €</strong></div>' +
			'<div class="sfw-summary-row total"><span>Heute fällig</span><span>' + euro(p.setup_cents) + '</span></div>' +
			'<p class="sfw-summary-note">Danach ' + euro(p.monthly_cents) + '/Monat ab dem 2. Monat. ' +
			'Keine MwSt. gem. §19 UStG. Jederzeit kündbar.</p>';
	}

	/* ---------- Navigation zwischen Schritten ---------- */
	function goTo(step) {
		state.step = step;
		root.dataset.step = step;

		document.querySelectorAll('.sfw-panel').forEach(function (pn) {
			pn.classList.toggle('is-active', +pn.dataset.panel === step);
		});
		document.querySelectorAll('.sfw-step').forEach(function (s) {
			var n = +s.dataset.step;
			s.classList.toggle('is-active', n === step);
			s.classList.toggle('is-done', n < step);
		});

		document.getElementById('sfw-back').style.visibility = step === 1 ? 'hidden' : 'visible';
		document.getElementById('sfw-next').style.display = step === 4 ? 'none' : 'block';
		document.getElementById('sfw-pay').style.display = step === 4 ? 'block' : 'none';

		if (step === 3) updatePreview();
		if (step === 4) renderSummary();
		window.scrollTo({ top: root.offsetTop - 40, behavior: 'smooth' });
	}

	/* ---------- Inline-Fehlermeldung ---------- */
	function showError(msg) {
		var box = document.getElementById('sfw-inline-error');
		if (!box) {
			box = document.createElement('p');
			box.id = 'sfw-inline-error';
			box.style.cssText = 'color:#FF5A4D;font-weight:600;margin:12px 0 0;font-size:14px;';
			var nav = document.querySelector('.sfw-nav');
			nav.parentNode.insertBefore(box, nav);
		}
		box.textContent = msg;
		box.scrollIntoView({ behavior: 'smooth', block: 'center' });
	}

	function clearError() {
		var box = document.getElementById('sfw-inline-error');
		if (box) box.textContent = '';
	}

	/* ---------- Validierung pro Schritt ---------- */
	function validate(step) {
		var err = '';
		if (step === 1 && !state.package) err = 'Bitte wähle ein Paket.';
		if (step === 2) {
			if (!document.getElementById('sfw-domain').value.trim()) err = 'Bitte Wunsch-Domain eingeben.';
			else if (!state.domainOk) err = 'Bitte erst Domain-Verfügbarkeit prüfen.';
			else if (!/^[^@]+@[^@]+\.[^@]+$/.test(document.getElementById('sfw-email').value)) err = 'Bitte gültige E-Mail eingeben.';
			else if (document.getElementById('sfw-pass').value.length < 8) err = 'Passwort: mind. 8 Zeichen.';
			else if (!document.getElementById('sfw-company').value.trim()) err = 'Bitte Unternehmensname eingeben.';
		}
		if (step === 3 && !state.demo) err = 'Bitte eine Demo auswählen.';
		if (err) { showError(err); return false; }
		clearError();
		return true;
	}

	/* ---------- Bezahlen: Stripe Checkout ---------- */
	function pay() {
		var errBox = document.getElementById('sfw-error');
		errBox.textContent = '';
		if (!document.getElementById('sfw-widerruf').checked) {
			errBox.textContent = 'Bitte bestätige den Hinweis zum Widerrufsrecht.';
			return;
		}
		var btn = document.getElementById('sfw-pay');
		btn.disabled = true;
		btn.textContent = 'Weiterleitung zu Stripe …';

		var vars = {};
		(SFW.variables || []).forEach(function (v) {
			var input = document.getElementById('sfw-var-' + v.id);
			if (input && input.value.trim()) vars[v.id] = input.value.trim();
		});

		var payload = {
			package: state.package,
			domain: document.getElementById('sfw-domain').value.trim(),
			email: document.getElementById('sfw-email').value.trim(),
			password: document.getElementById('sfw-pass').value,
			company: document.getElementById('sfw-company').value.trim(),
			branche: document.getElementById('sfw-branche').value.trim(),
			demo: state.demo,
			color: document.getElementById('sfw-color-primary').value,
			colors: {
				primary: document.getElementById('sfw-color-primary').value,
				accent: document.getElementById('sfw-color-accent').value,
				background: document.getElementById('sfw-color-bg').value
			},
			vars: vars,
			texts: {
				hero_headline: document.getElementById('sfw-text-hero-headline').value.trim(),
				hero_sub: document.getElementById('sfw-text-hero-sub').value.trim(),
				about: document.getElementById('sfw-text-about').value.trim(),
				services: document.getElementById('sfw-text-services').value.trim(),
				cta_text: document.getElementById('sfw-text-cta').value.trim()
			},
			logo_url: state.logoUrl,
			image_urls: state.imageUrls,
			widerruf: true
		};

		fetch(SFW.rest + 'checkout', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': SFW.nonce },
			body: JSON.stringify(payload)
		})
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (res.url) { window.location.href = res.url; }
				else { throw new Error(res.error || 'Unbekannter Fehler'); }
			})
			.catch(function (e) {
				errBox.textContent = 'Fehler: ' + e.message;
				btn.disabled = false;
				btn.textContent = 'Jetzt kostenpflichtig bestellen';
			});
	}

	/* ---------- Init ---------- */
	renderCards();
	renderDemos();
	renderVariables();
	bindPreviewInputs();
	bindUploads();
	bindDomainCheck();

	document.getElementById('sfw-next').addEventListener('click', function () {
		if (validate(state.step)) goTo(Math.min(4, state.step + 1));
	});
	document.getElementById('sfw-back').addEventListener('click', function () {
		goTo(Math.max(1, state.step - 1));
	});
	document.getElementById('sfw-pay').addEventListener('click', pay);

	goTo(1);
})();
