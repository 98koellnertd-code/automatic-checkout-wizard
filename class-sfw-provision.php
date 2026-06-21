<?php
/**
 * Phase A der Bereitstellung (läuft sofort nach Zahlung, braucht kein DNS):
 *
 *   1) Cloudflare-Zone für die Domain anlegen  → NS-Paar zurück
 *   2) Domain bei INWX registrieren (domain.create) MIT diesen Cloudflare-NS
 *   3) Basis-DNS in Cloudflare setzen (A @ + www auf den IONOS-Origin, proxied)
 *
 * Bewusst best-effort: Jeder Teilschritt kann fehlschlagen, ohne die anderen
 * zu blockieren – Fehler landen gesammelt in result['errors'], damit Make
 * (Phase B/C) den Zustand sieht und ggf. nacharbeiten kann.
 *
 * Phase B (Cloudflare-Zone pollen bis "active" + SSL) und Phase C
 * (Kubio-Duplizierung/Inhalte) laufen separat über Make.com.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SFW_Provision {

	/**
	 * Kompletter Phase-A-Durchlauf für eine Domain.
	 *
	 * @param string $domain z. B. "meinefirma.de" (bereits validiert/normalisiert).
	 * @param array  $meta   Kundendaten aus dem Checkout (derzeit nicht zwingend,
	 *                       Platz für späteren Registrant-Kontakt aus Kundendaten).
	 * @return array { domain, cf_zone_id, nameservers[], registered, dns[], errors{} }
	 */
	public function provision_phase_a( $domain, $meta = array() ) {
		$state_key = 'sfw_prov_' . md5( $domain );
		$lock_key  = 'sfw_prov_lock_' . md5( $domain );

		// Schon vollständig erledigt? → gespeichertes Ergebnis zurück, ohne erneut
		// Domains zu registrieren. domain.create ist NICHT idempotent und kostet
		// Geld – ein Make-Retry darf hier nicht doppelt registrieren.
		$saved = get_option( $state_key );
		if ( is_array( $saved ) && ! empty( $saved['registered'] ) && empty( $saved['errors'] ) ) {
			$saved['idempotent'] = true;
			return $saved;
		}

		// Lock gegen parallele Doppel-Ausführung (z. B. zwei gleichzeitige
		// Make-Retries, während der erste Lauf noch mitten in der Kette steckt).
		if ( get_transient( $lock_key ) ) {
			return array(
				'domain' => $domain,
				'locked' => true,
				'errors' => array( 'locked' => 'Phase A läuft bereits für diese Domain.' ),
			);
		}
		set_transient( $lock_key, time(), 2 * MINUTE_IN_SECONDS );

		// Auf dem bisherigen (Teil-)Stand aufsetzen, damit ein Retry nur die noch
		// offenen Schritte nachholt. errors bei jedem Lauf frisch sammeln.
		$result = is_array( $saved ) ? $saved : array(
			'domain'      => $domain,
			'cf_zone_id'  => '',
			'nameservers' => array(),
			'registered'  => false,
			'dns'         => array(),
		);
		$result['errors'] = array();

		// 1) Cloudflare-Zone anlegen → Nameserver erhalten (überspringen, wenn
		//    aus einem früheren Lauf bereits vorhanden).
		if ( empty( $result['cf_zone_id'] ) || empty( $result['nameservers'] ) ) {
			$zone = $this->cloudflare_create_zone( $domain );
			if ( is_wp_error( $zone ) ) {
				// Ohne NS keine sinnvolle Registrierung → hier abbrechen (Stand
				// speichern, Lock lösen, Retry setzt später hier wieder an).
				$result['errors']['cloudflare_zone'] = $zone->get_error_message();
				return $this->finish( $state_key, $lock_key, $result );
			}
			$result['cf_zone_id']  = $zone['zone_id'];
			$result['nameservers'] = $zone['name_servers'];
		}

		// 2) Domain bei INWX registrieren – NUR wenn noch nicht geschehen.
		if ( empty( $result['registered'] ) ) {
			$reg = $this->inwx_domain_register( $domain, $result['nameservers'], $meta );
			if ( is_wp_error( $reg ) ) {
				$result['errors']['inwx_register'] = $reg->get_error_message();
			} else {
				$result['registered'] = true;
			}
		}

		// 3) Basis-DNS in Cloudflare (A @ + www) – NUR wenn noch nicht angelegt.
		if ( empty( $result['dns'] ) ) {
			$dns = $this->cloudflare_base_dns( $result['cf_zone_id'], $domain );
			if ( is_wp_error( $dns ) ) {
				$result['errors']['cloudflare_dns'] = $dns->get_error_message();
			} else {
				$result['dns'] = $dns;
			}
		}

		return $this->finish( $state_key, $lock_key, $result );
	}

	/**
	 * (Teil-)Stand persistieren, Lock lösen, Ergebnis zurückgeben. Der
	 * gespeicherte Stand macht Phase A wiederaufsetzbar: ein erneuter Aufruf
	 * holt nur die noch fehlenden Schritte nach.
	 */
	protected function finish( $state_key, $lock_key, $result ) {
		$result['updated'] = time();
		update_option( $state_key, $result, false ); // autoload=false
		delete_transient( $lock_key );
		return $result;
	}

	/* =====================================================================
	 * Cloudflare
	 * ================================================================== */

	/**
	 * Zone anlegen und { zone_id, name_servers } zurückgeben.
	 *
	 * Existiert die Zone bereits (z. B. Wiederholung nach Teil-Fehler), wird
	 * die vorhandene Zone geholt statt abzubrechen – Phase A bleibt idempotent.
	 */
	protected function cloudflare_create_zone( $domain ) {
		$config = sfw_config();
		if ( empty( $config['cf_api_token'] ) ) {
			return new WP_Error( 'cf_config', 'Cloudflare-API-Token fehlt (SFW_CF_API_TOKEN).' );
		}

		$body = array( 'name' => $domain, 'type' => 'full' );
		if ( ! empty( $config['cf_account_id'] ) ) {
			$body['account'] = array( 'id' => $config['cf_account_id'] );
		}

		$res = $this->cloudflare_request( 'POST', '/zones', $body );
		if ( is_wp_error( $res ) ) {
			// Evtl. schon vorhanden → vorhandene Zone holen.
			$existing = $this->cloudflare_find_zone( $domain );
			if ( is_wp_error( $existing ) ) {
				return $res; // ursprünglichen Anlegefehler zurückgeben
			}
			$res = $existing;
		}

		return array(
			'zone_id'      => isset( $res['id'] ) ? $res['id'] : '',
			'name_servers' => isset( $res['name_servers'] ) ? array_values( (array) $res['name_servers'] ) : array(),
		);
	}

	/** Vorhandene Zone per Namen suchen (für den Idempotenz-Fallback). */
	protected function cloudflare_find_zone( $domain ) {
		$res = $this->cloudflare_request( 'GET', '/zones?name=' . rawurlencode( $domain ) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( empty( $res[0] ) ) {
			return new WP_Error( 'cf_zone_missing', 'Cloudflare-Zone nicht gefunden.' );
		}
		return $res[0];
	}

	/**
	 * Basis-DNS-Records anlegen: A @ und A www auf den IONOS-Origin, proxied
	 * (Cloudflare-CDN + Edge-SSL). Gibt die angelegten Record-IDs zurück.
	 */
	protected function cloudflare_base_dns( $zone_id, $domain ) {
		$config = sfw_config();
		if ( empty( $config['origin_ip'] ) ) {
			return new WP_Error( 'cf_config', 'Origin-IP fehlt (SFW_ORIGIN_IP).' );
		}

		$records = array(
			array( 'type' => 'A', 'name' => $domain, 'content' => $config['origin_ip'], 'proxied' => true, 'ttl' => 1 ),
			array( 'type' => 'A', 'name' => 'www',   'content' => $config['origin_ip'], 'proxied' => true, 'ttl' => 1 ),
		);

		$created = array();
		foreach ( $records as $rec ) {
			$r = $this->cloudflare_request( 'POST', '/zones/' . $zone_id . '/dns_records', $rec );
			if ( is_wp_error( $r ) ) {
				return $r;
			}
			$created[] = isset( $r['id'] ) ? $r['id'] : '';
		}
		return $created;
	}

	/**
	 * Cloudflare-API-Aufruf. Gibt result (array) bei success=true zurück,
	 * sonst WP_Error mit der ersten Fehlermeldung der API.
	 */
	protected function cloudflare_request( $method, $path, $body = null ) {
		$config = sfw_config();

		$args = array(
			'method'  => $method,
			'timeout' => 20,
			'headers' => array(
				'Authorization' => 'Bearer ' . $config['cf_api_token'],
				'Content-Type'  => 'application/json',
			),
		);
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}

		$resp = wp_remote_request( 'https://api.cloudflare.com/client/v4' . $path, $args );
		if ( is_wp_error( $resp ) ) {
			return $resp;
		}

		$decoded = json_decode( wp_remote_retrieve_body( $resp ), true );
		if ( empty( $decoded['success'] ) ) {
			$msg = isset( $decoded['errors'][0]['message'] ) ? $decoded['errors'][0]['message'] : 'unbekannter Fehler';
			return new WP_Error( 'cf_api', 'Cloudflare-API-Fehler: ' . $msg );
		}

		return isset( $decoded['result'] ) ? $decoded['result'] : array();
	}

	/* =====================================================================
	 * INWX-Registrierung
	 * ================================================================== */

	/**
	 * Domain bei INWX registrieren (domain.create) mit den übergebenen
	 * Nameservern. Für alle Kontaktrollen wird vorerst ein vorab in INWX
	 * angelegtes Standard-Handle (SFW_INWX_CONTACT_ID) verwendet
	 * (Reseller-Muster). Ein späterer Registrant aus Kundendaten kann hier
	 * via contact.create ergänzt werden.
	 *
	 * @return array|WP_Error resData bei Erfolg, sonst WP_Error.
	 */
	protected function inwx_domain_register( $domain, $nameservers, $meta = array() ) {
		$config = sfw_config();
		if ( empty( $config['inwx_contact_id'] ) ) {
			return new WP_Error( 'inwx_config', 'INWX-Kontakt-Handle fehlt (SFW_INWX_CONTACT_ID).' );
		}
		if ( empty( $nameservers ) ) {
			return new WP_Error( 'inwx_ns', 'Keine Nameserver für domain.create.' );
		}

		$inwx  = new SFW_Inwx();
		$login = $inwx->login();
		if ( is_wp_error( $login ) ) {
			return $login;
		}

		$contact = (int) $config['inwx_contact_id'];
		$res = $inwx->call( 'domain.create', array(
			'domain'     => $domain,
			'period'     => $config['inwx_period'] . 'Y', // z. B. "1Y"
			'ns'         => array_values( (array) $nameservers ),
			'registrant' => $contact,
			'admin'      => $contact,
			'tech'       => $contact,
			'billing'    => $contact,
		) );

		$inwx->logout();
		return $res;
	}
}
