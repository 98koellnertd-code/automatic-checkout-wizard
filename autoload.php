<?php
/**
 * Manueller Autoloader für Stripe PHP SDK (ohne Composer).
 * Nur nötig wenn du Weg B (FTP-Upload ohne Composer) gewählt hast.
 *
 * Voraussetzung: Stripe SDK liegt in vendor/stripe/stripe-php/
 * (also vendor/stripe/stripe-php/init.php muss existieren).
 */

$stripe_init = __DIR__ . '/stripe/stripe-php/init.php';

if ( file_exists( $stripe_init ) ) {
	require_once $stripe_init;
} else {
	// Fehler loggen statt White-Screen
	error_log( 'Site Forge Wizard: Stripe SDK fehlt. Bitte vendor/stripe/stripe-php/init.php prüfen.' );
}
