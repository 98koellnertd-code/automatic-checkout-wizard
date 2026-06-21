<?php
/**
 * Wizard-Markup. Die Schritt-Inhalte für Paket-Cards und Demos werden per JS
 * aus SFW.packages / SFW.demos befüllt; der Rest ist statisches HTML.
 *
 * CSS-Prefix laut Vorgabe: body:not(.kubio-editor) .sfw-...
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<div class="sfw-wizard" id="sfw-wizard" data-step="1">

	<!-- Fortschritt -->
	<ol class="sfw-steps" aria-label="Bestellschritte">
		<li class="sfw-step is-active" data-step="1"><span>1</span> Paket</li>
		<li class="sfw-step" data-step="2"><span>2</span> Domain &amp; Account</li>
		<li class="sfw-step" data-step="3"><span>3</span> Design</li>
		<li class="sfw-step" data-step="4"><span>4</span> Bezahlen</li>
	</ol>

	<form class="sfw-form" id="sfw-form" novalidate>

		<!-- ============ SCHRITT 1: PAKET ============ -->
		<section class="sfw-panel is-active" data-panel="1">
			<h2 class="sfw-h2">Wähle dein Paket</h2>
			<p class="sfw-sub">Der erste Monat ist kostenlos. Keine MwSt. (§19 UStG).</p>
			<div class="sfw-cards" id="sfw-cards"><!-- per JS --></div>
		</section>

		<!-- ============ SCHRITT 2: DOMAIN + ACCOUNT ============ -->
		<section class="sfw-panel" data-panel="2">
			<h2 class="sfw-h2">Deine Domain &amp; dein Zugang</h2>

			<label class="sfw-label" for="sfw-domain">Wunsch-Domain</label>
			<div class="sfw-domain-row">
				<input class="sfw-input" type="text" id="sfw-domain" name="domain"
					placeholder="meinefirma.de" autocomplete="off" />
				<button type="button" class="sfw-btn-check" id="sfw-domain-check">Prüfen</button>
			</div>
			<p class="sfw-domain-status" id="sfw-domain-status" aria-live="polite"></p>

			<div class="sfw-grid2">
				<div>
					<label class="sfw-label" for="sfw-email">E-Mail (wird dein Login)</label>
					<input class="sfw-input" type="email" id="sfw-email" name="email" autocomplete="email" />
				</div>
				<div>
					<label class="sfw-label" for="sfw-pass">Passwort</label>
					<input class="sfw-input" type="password" id="sfw-pass" name="password" autocomplete="new-password" />
				</div>
				<div>
					<label class="sfw-label" for="sfw-company">Unternehmensname</label>
					<input class="sfw-input" type="text" id="sfw-company" name="company" />
				</div>
				<div>
					<label class="sfw-label" for="sfw-branche">Branche</label>
					<input class="sfw-input" type="text" id="sfw-branche" name="branche" placeholder="z. B. Friseur, Café…" />
				</div>
			</div>
		</section>

		<!-- ============ SCHRITT 3: DESIGN ============ -->
		<section class="sfw-panel" data-panel="3">
			<h2 class="sfw-h2">Design &amp; Inhalte</h2>

			<p class="sfw-info-banner">
				ℹ️ <strong>Alle Angaben auf dieser Seite sind optional.</strong>
				Ohne Angaben bauen wir deine Website fast identisch zur gewählten Demo.
				Lässt du einzelne Felder leer, setzen wir sinnvolle Platzhalter ein
				(z.&nbsp;B. „Mehrere Fachkräfte" statt einer konkreten Zahl) – nichts bleibt
				als „{Variable}" sichtbar.
			</p>

			<label class="sfw-label">Wähle deine Demo</label>
			<div class="sfw-demos" id="sfw-demos"><!-- per JS --></div>

			<!-- Unternehmensdaten -->
			<label class="sfw-label">Unternehmensdaten (optional)</label>
			<div class="sfw-vargrid" id="sfw-vargrid"><!-- per JS --></div>

			<!-- Farben -->
			<label class="sfw-label">Wunschfarben (optional – werden automatisch von der Demo übernommen)</label>
			<div class="sfw-colorgrid">
				<div class="sfw-colorfield">
					<input class="sfw-color" type="color" id="sfw-color-primary" name="color_primary" value="#0052CC" />
					<span>Primärfarbe</span>
				</div>
				<div class="sfw-colorfield">
					<input class="sfw-color" type="color" id="sfw-color-accent" name="color_accent" value="#FF5A4D" />
					<span>Akzentfarbe</span>
				</div>
				<div class="sfw-colorfield">
					<input class="sfw-color" type="color" id="sfw-color-bg" name="color_bg" value="#FFFFFF" />
					<span>Hintergrundfarbe</span>
				</div>
			</div>

			<!-- Logo & Bilder -->
			<div class="sfw-grid2">
				<div>
					<label class="sfw-label" for="sfw-logo">Logo (optional)</label>
					<input class="sfw-input" type="file" id="sfw-logo" name="logo" accept="image/*" />
					<p class="sfw-upload-status" id="sfw-logo-status"></p>
				</div>
				<div>
					<label class="sfw-label" for="sfw-images">Eigene Bilder (optional, mehrere möglich)</label>
					<input class="sfw-input" type="file" id="sfw-images" name="images" accept="image/*" multiple />
					<p class="sfw-upload-status" id="sfw-images-status"></p>
				</div>
			</div>
			<div class="sfw-gallery" id="sfw-gallery"><!-- per JS --></div>

			<!-- Texte -->
			<label class="sfw-label">Deine Texte (optional)</label>
			<div class="sfw-textgrid">
				<div>
					<label class="sfw-label sfw-label-sm" for="sfw-text-hero-headline">Begrüßung / Überschrift</label>
					<input class="sfw-input" type="text" id="sfw-text-hero-headline" name="text_hero_headline"
						placeholder="{company_name}" />
				</div>
				<div>
					<label class="sfw-label sfw-label-sm" for="sfw-text-hero-sub">Unterzeile</label>
					<input class="sfw-input" type="text" id="sfw-text-hero-sub" name="text_hero_sub"
						placeholder="{employee_count} Fachkräfte, ein Ziel: Ihr perfektes Ergebnis." />
				</div>
				<div>
					<label class="sfw-label sfw-label-sm" for="sfw-text-about">Über uns</label>
					<textarea class="sfw-input" id="sfw-text-about" name="text_about" rows="3"
						placeholder="Seit {founding_year} sorgt {company_name} in {city} für erstklassige Ergebnisse."></textarea>
				</div>
				<div>
					<label class="sfw-label sfw-label-sm" for="sfw-text-services">Leistungen</label>
					<textarea class="sfw-input" id="sfw-text-services" name="text_services" rows="3"
						placeholder="Beschreibe kurz deine wichtigsten Leistungen."></textarea>
				</div>
				<div>
					<label class="sfw-label sfw-label-sm" for="sfw-text-cta">Button-Text (Kontakt)</label>
					<input class="sfw-input" type="text" id="sfw-text-cta" name="text_cta"
						placeholder="Jetzt Kontakt aufnehmen" />
				</div>
			</div>

			<!-- Live-Vorschau -->
			<label class="sfw-label">Vorschau</label>
			<div class="sfw-preview" id="sfw-preview">
				<div class="sfw-preview-bar">
					<span class="sfw-dot"></span><span class="sfw-dot"></span><span class="sfw-dot"></span>
					<span class="sfw-preview-url" id="sfw-prev-url">deinefirma.de</span>
				</div>
				<div class="sfw-preview-header" id="sfw-prev-header">
					<img class="sfw-prev-logo" id="sfw-prev-logo" alt="Logo" style="display:none;" />
					<span class="sfw-prev-brand" id="sfw-prev-brand">Dein Firmenname</span>
					<span class="sfw-prev-burger">☰</span>
				</div>
				<div class="sfw-preview-hero" id="sfw-prev-hero">
					<h3 id="sfw-prev-headline">Dein Firmenname</h3>
					<p id="sfw-prev-sub">Hier erscheint dein Begrüßungstext.</p>
					<span class="sfw-preview-cta" id="sfw-prev-cta">Kontakt</span>
				</div>
				<div class="sfw-preview-section" id="sfw-prev-about-wrap">
					<h4>Über uns</h4>
					<p id="sfw-prev-about">Hier erscheint dein Über-uns-Text.</p>
				</div>
				<div class="sfw-preview-section" id="sfw-prev-services-wrap">
					<h4>Leistungen</h4>
					<p id="sfw-prev-services">Hier erscheinen deine Leistungen.</p>
					<div class="sfw-prev-gallery" id="sfw-prev-gallery"></div>
				</div>
				<div class="sfw-preview-footer" id="sfw-prev-footer">
					<span id="sfw-prev-footer-text">© Dein Firmenname</span>
				</div>
			</div>
		</section>

		<!-- ============ SCHRITT 4: BEZAHLEN ============ -->
		<section class="sfw-panel" data-panel="4">
			<h2 class="sfw-h2">Bestellübersicht &amp; Bezahlung</h2>
			<div class="sfw-summary" id="sfw-summary"><!-- per JS --></div>

			<label class="sfw-check">
				<input type="checkbox" id="sfw-widerruf" name="widerruf" />
				<span>Ich verlange ausdrücklich, dass mit der Leistung sofort begonnen wird, und
				bestätige, dass mein <strong>Widerrufsrecht mit vollständiger Vertragserfüllung erlischt</strong>.</span>
			</label>

			<p class="sfw-error" id="sfw-error" aria-live="assertive"></p>
		</section>

		<!-- Navigation -->
		<div class="sfw-nav">
			<button type="button" class="sfw-btn-back" id="sfw-back">Zurück</button>
			<button type="button" class="sfw-btn-next" id="sfw-next">Weiter</button>
			<button type="button" class="sfw-btn-pay" id="sfw-pay">Jetzt kostenpflichtig bestellen</button>
		</div>
	</form>
</div>
