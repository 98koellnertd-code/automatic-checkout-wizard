<?php
/**
 * Schlanker INWX-JSON-RPC-Client.
 *
 * Kapselt Login → (n× call) → Logout über das "domrobot"-Session-Cookie.
 * Wird von der Domain-Verfügbarkeitsprüfung (SFW_Rest) UND der Registrierung
 * (SFW_Provision) genutzt, damit der Transport nur an einer Stelle lebt.
 *
 * Solange SFW_INWX_OTE aktiv ist, spricht der Client das Testsystem
 * ote.inwx.com an (keine echten Kosten/Registrierungen).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SFW_Inwx {

	/** @var string Session-Cookie-Header nach erfolgreichem Login. */
	protected $cookie = '';

	/**
	 * Einloggen. Gibt true zurück oder WP_Error bei Konfig-/Transport-/API-Fehler.
	 *
	 * Hinweis: Code 1000 = OK. 1001 ("action pending") bedeutet hier ein Konto
	 * mit aktiver 2FA, das der API-Zugang (noch) nicht bedienen kann → für den
	 * API-Nutzer 2FA deaktiviert lassen.
	 */
	public function login() {
		$config = sfw_config();
		if ( empty( $config['inwx_user'] ) || empty( $config['inwx_pass'] ) ) {
			return new WP_Error( 'inwx_config', 'INWX-Zugangsdaten fehlen (SFW_INWX_USER/SFW_INWX_PASS).' );
		}

		$resp = $this->request( 'account.login', array(
			'user' => $config['inwx_user'],
			'pass' => $config['inwx_pass'],
		) );
		if ( is_wp_error( $resp ) ) {
			return $resp;
		}

		$body = json_decode( wp_remote_retrieve_body( $resp ), true );
		$code = isset( $body['code'] ) ? (int) $body['code'] : 0;
		if ( 1000 !== $code ) {
			return new WP_Error( 'inwx_login', 'INWX-Login fehlgeschlagen (Code ' . $code . ').' );
		}

		$this->cookie = $this->cookie_header( $resp );
		return true;
	}

	/** Best-effort-Logout; Fehler werden bewusst ignoriert. */
	public function logout() {
		if ( $this->cookie ) {
			$this->request( 'account.logout', array(), $this->cookie );
			$this->cookie = '';
		}
	}

	/**
	 * Einen JSON-RPC-Aufruf innerhalb der offenen Session absetzen, dekodieren
	 * und den Statuscode prüfen.
	 *
	 * Rückgabe: resData (array, ggf. leer) bei Erfolg, sonst WP_Error.
	 * Akzeptiert 1000 (OK) und 1001 ("erfolgreich, Aktion vorgemerkt" – z. B.
	 * bei asynchroner domain.create).
	 */
	public function call( $method, $params = array() ) {
		$resp = $this->request( $method, $params, $this->cookie );
		if ( is_wp_error( $resp ) ) {
			return $resp;
		}

		$body = json_decode( wp_remote_retrieve_body( $resp ), true );
		$code = isset( $body['code'] ) ? (int) $body['code'] : 0;
		if ( 1000 !== $code && 1001 !== $code ) {
			$msg = isset( $body['msg'] ) ? ': ' . $body['msg'] : '';
			return new WP_Error( 'inwx_api', sprintf( 'INWX %s fehlgeschlagen (Code %d%s).', $method, $code, $msg ) );
		}

		return isset( $body['resData'] ) ? $body['resData'] : array();
	}

	/**
	 * Roher JSON-RPC-POST. $cookie (optional) trägt die Login-Session weiter.
	 * Gibt die rohe wp_remote_post-Antwort zurück.
	 */
	protected function request( $method, $params, $cookie = '' ) {
		$config = sfw_config();
		// Korrekte API-Hosts sind api.domrobot.com (live) bzw.
		// api.ote.domrobot.com (OTE). Die *.inwx.com-Hosts existieren NICHT
		// und sind nicht auflösbar (cURL error 6).
		$base   = $config['inwx_ote']
			? 'https://api.ote.domrobot.com/jsonrpc/'
			: 'https://api.domrobot.com/jsonrpc/';

		$args = array(
			'timeout' => 20,
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode( array(
				'method' => $method,
				'params' => (object) $params,
			) ),
		);
		if ( $cookie ) {
			$args['headers']['Cookie'] = $cookie;
		}

		return wp_remote_post( $base, $args );
	}

	/**
	 * Session-Cookie(s) aus einer INWX-Antwort als "name=value; …"-String
	 * für Folge-Requests aufbereiten.
	 */
	protected function cookie_header( $response ) {
		$parts = array();
		foreach ( (array) wp_remote_retrieve_cookies( $response ) as $c ) {
			if ( $c instanceof WP_Http_Cookie ) {
				$parts[] = $c->name . '=' . $c->value;
			}
		}
		return implode( '; ', $parts );
	}
}
