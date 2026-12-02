<?php
/**
 * Module « Alerte de recherche » (search_alert).
 *
 * Le plugin WP Immo Sync sait transmettre une recherche à Whise / Omnicasa
 * (source « searchForm » sur admin-ajax.php?action=wpis_createContact) mais ne
 * fournit ni formulaire ni shortcode pour ce cas, et ce point d'entrée n'envoie
 * aucun e-mail. Ce fichier comble ces manques côté thème, sans modifier le plugin :
 *
 * - shortcode [wpis-form-search] : formulaire de critères + coordonnées, calqué sur
 *   les formulaires du plugin (mêmes classes, mêmes attributs style / list-id /
 *   submit), prérempli depuis les filtres de la recherche (?wpis_*) s'il y en a ;
 * - traitement de wpis_createContact (priorité 5, avant le plugin) pour la source
 *   searchForm : contrôles anti-spam (mêmes principes que le plugin), envoi au
 *   logiciel via ImmosyncClient::createContact(), puis e-mails d'accusé de réception
 *   (visiteur) et de notification (agence) avec les gabarits e-mail du plugin ;
 * - encart « Sauvegarder ma recherche » dans les résultats de la recherche.
 *
 * Les autres sources (contactForm, estateForm…) ne sont pas touchées : le plugin
 * les traite comme avant.
 *
 * @package HelloImmoSync
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Référentiels (valeurs attendues par le logiciel)
 * ---------------------------------------------------------------------- */

/**
 * Types de transaction acceptés par le logiciel => libellé.
 *
 * @return array<string,string>
 */
function wpis_search_alert_purposes() {
	return (array) apply_filters(
		'wpis_search_alert_purposes',
		array(
			'sell' => __( 'Acheter', 'hello-immosync' ),
			'rent' => __( 'Louer', 'hello-immosync' ),
		)
	);
}

/**
 * Types de bien acceptés par le logiciel => libellé.
 *
 * @return array<string,string>
 */
function wpis_search_alert_categories() {
	return (array) apply_filters(
		'wpis_search_alert_categories',
		array(
			'house'      => __( 'Maison', 'hello-immosync' ),
			'apartment'  => __( 'Appartement', 'hello-immosync' ),
			'field'      => __( 'Terrain', 'hello-immosync' ),
			'office'     => __( 'Bureau', 'hello-immosync' ),
			'shop'       => __( 'Commerce', 'hello-immosync' ),
			'industrial' => __( 'Industriel', 'hello-immosync' ),
			'garage'     => __( 'Garage / parking', 'hello-immosync' ),
		)
	);
}

/**
 * Convertit le libellé d'opération du site (« À vendre », « À louer ») en valeur logiciel.
 *
 * @param string $label Libellé (wpis_purpose_label).
 * @return string 'sell'|'rent'|''
 */
function wpis_search_alert_map_purpose( $label ) {
	$label = strtolower( remove_accents( (string) $label ) );
	if ( '' === $label ) {
		return '';
	}
	$value = '';
	if ( false !== strpos( $label, 'lou' ) || false !== strpos( $label, 'loc' ) || false !== strpos( $label, 'rent' ) ) {
		$value = 'rent';
	} elseif ( false !== strpos( $label, 'vend' ) || false !== strpos( $label, 'vent' ) || false !== strpos( $label, 'sale' ) || false !== strpos( $label, 'sell' ) ) {
		$value = 'sell';
	}
	return (string) apply_filters( 'wpis_search_alert_map_purpose', $value, $label );
}

/**
 * Convertit un libellé de type de bien du site (wpis_category_label) en valeur logiciel.
 *
 * @param string $label Libellé (« Maison », « Appartement »…).
 * @return string Clé de wpis_search_alert_categories() ou ''.
 */
function wpis_search_alert_map_category( $label ) {
	$label = strtolower( remove_accents( (string) $label ) );
	if ( '' === $label ) {
		return '';
	}

	$map = (array) apply_filters(
		'wpis_search_alert_category_map',
		array(
			'apartment'  => array( 'appartement', 'apartment', 'flat', 'studio', 'duplex', 'triplex', 'loft', 'penthouse', 'kot' ),
			'house'      => array( 'maison', 'house', 'villa', 'fermette', 'bungalow', 'chalet', 'immeuble', 'manoir', 'chateau' ),
			'field'      => array( 'terrain', 'field', 'land', 'grond' ),
			'office'     => array( 'bureau', 'office' ),
			'shop'       => array( 'commerce', 'commercial', 'shop', 'horeca', 'magasin' ),
			'industrial' => array( 'industri', 'entrepot', 'atelier' ),
			'garage'     => array( 'garage', 'parking', 'box' ),
		)
	);

	foreach ( $map as $value => $needles ) {
		foreach ( (array) $needles as $needle ) {
			if ( false !== strpos( $label, (string) $needle ) ) {
				return (string) $value;
			}
		}
	}
	return '';
}

/**
 * Codes postaux des biens publiés d'une ville (pour la zone de recherche).
 *
 * @param string $city Ville (wpis_address_city).
 * @return string[]
 */
function wpis_search_alert_city_zips( $city ) {
	global $wpdb;

	$city = trim( (string) $city );
	if ( '' === $city ) {
		return array();
	}

	$zips = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT zip.meta_value
			 FROM {$wpdb->postmeta} zip
			 INNER JOIN {$wpdb->postmeta} city ON city.post_id = zip.post_id AND city.meta_key = 'wpis_address_city'
			 INNER JOIN {$wpdb->posts} p ON p.ID = zip.post_id
			 WHERE zip.meta_key = 'wpis_address_zip'
			   AND zip.meta_value <> ''
			   AND city.meta_value = %s
			   AND p.post_type = 'wpis_estates'",
			$city
		)
	);

	return array_values( array_unique( array_filter( array_map( 'trim', (array) $zips ) ) ) );
}

/**
 * Villes proposées dans le formulaire, avec leurs codes postaux : « Ville » => [zips].
 *
 * @return array<string,string[]>
 */
function wpis_search_alert_cities() {
	$cached = get_transient( 'wpis_search_alert_cities' );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$options = function_exists( 'wpis_get_filter_options' ) ? wpis_get_filter_options() : array();
	$cities  = array();
	foreach ( isset( $options['cities'] ) ? (array) $options['cities'] : array() as $city ) {
		$zips = wpis_search_alert_city_zips( $city );
		if ( $zips ) {
			$cities[ $city ] = $zips;
		}
	}

	/**
	 * Villes (et codes postaux) proposées dans le formulaire d'alerte.
	 *
	 * @param array<string,string[]> $cities « Ville » => codes postaux.
	 */
	$cities = (array) apply_filters( 'wpis_search_alert_cities', $cities );
	set_transient( 'wpis_search_alert_cities', $cities, DAY_IN_SECONDS );
	return $cities;
}

add_action( 'save_post_wpis_estates', 'wpis_flush_search_alert_cities' );
add_action( 'deleted_post', 'wpis_flush_search_alert_cities' );
/**
 * Vide le cache des villes du formulaire.
 *
 * @return void
 */
function wpis_flush_search_alert_cities() {
	delete_transient( 'wpis_search_alert_cities' );
}

/* -------------------------------------------------------------------------
 * Page « Critères de recherche » + encart dans les résultats
 * ---------------------------------------------------------------------- */

/**
 * URL de la page qui contient le formulaire d'alerte : page au gabarit
 * « Critères de recherche », sinon page dont le contenu contient le shortcode
 * parmi les slugs usuels. Filtrable (wpis_search_alert_url).
 *
 * @param array<string,string> $filters Filtres de recherche à transmettre (préremplissage).
 * @return string '' si aucune page.
 */
function wpis_get_search_alert_url( $filters = array() ) {
	static $base = null;

	if ( null === $base ) {
		$base  = '';
		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => 'template-search-alert.php', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		if ( $pages ) {
			$base = get_permalink( $pages[0] );
		} else {
			foreach ( array( 'criteres-de-recherche', 'alerte-recherche', 'alerte', 'recherche-sur-mesure', 'services/recherche-sur-mesure' ) as $slug ) {
				$page = get_page_by_path( $slug );
				if ( $page && 'publish' === $page->post_status && has_shortcode( $page->post_content, 'wpis-form-search' ) ) {
					$base = get_permalink( $page );
					break;
				}
			}
		}
		$base = (string) apply_filters( 'wpis_search_alert_url', $base );
	}

	if ( '' === $base ) {
		return '';
	}

	$args = function_exists( 'wpis_filters_to_query_args' ) ? wpis_filters_to_query_args( $filters ) : array();
	unset( $args['wpis_sort'] );
	return $args ? add_query_arg( array_map( 'rawurlencode', $args ), $base ) : $base;
}

/**
 * Indique si des critères de recherche sont actifs (hors tri).
 *
 * @param array<string,string> $filters Filtres assainis.
 * @return bool
 */
function wpis_search_alert_has_criteria( $filters ) {
	foreach ( (array) $filters as $key => $value ) {
		if ( 'sort' !== $key && '' !== (string) $value ) {
			return true;
		}
	}
	return false;
}

/* -------------------------------------------------------------------------
 * Shortcode [wpis-form-search]
 * ---------------------------------------------------------------------- */

add_action( 'init', 'wpis_register_search_alert_shortcode' );
/**
 * Enregistre le shortcode du formulaire d'alerte.
 *
 * @return void
 */
function wpis_register_search_alert_shortcode() {
	add_shortcode( 'wpis-form-search', 'wpis_render_search_alert_shortcode' );
}

/**
 * Rendu du shortcode [wpis-form-search style="on|off" list-id="" submit=""].
 *
 * @param array|string $atts Attributs.
 * @return string
 */
function wpis_render_search_alert_shortcode( $atts ) {
	if ( ! wpis_module_enabled( 'search_alert' ) ) {
		return '';
	}

	$atts = shortcode_atts(
		array(
			'style'   => 'off',
			'list-id' => '',
			'submit'  => '',
		),
		$atts,
		'wpis-form-search'
	);

	wpis_enqueue_search_alert_script();

	ob_start();
	get_template_part(
		'template-parts/search/alert-form',
		null,
		array(
			'list_id' => sanitize_text_field( (string) $atts['list-id'] ),
			'submit'  => '' !== $atts['submit'] ? sanitize_text_field( (string) $atts['submit'] ) : __( 'Créer mon alerte', 'hello-immosync' ),
			'filters' => function_exists( 'wpis_current_filters' ) ? wpis_current_filters() : array(),
		)
	);
	return (string) ob_get_clean();
}

/**
 * Charge le script du formulaire d'alerte et lui passe sa configuration.
 *
 * @return void
 */
function wpis_enqueue_search_alert_script() {
	if ( wp_script_is( 'wpis-search-alert', 'enqueued' ) ) {
		return;
	}

	$rel  = '/assets/js/search-alert.js';
	$path = HELLO_IMMOSYNC_DIR . $rel;
	if ( ! file_exists( $path ) ) {
		return;
	}

	wp_enqueue_script( 'wpis-search-alert', HELLO_IMMOSYNC_URI . $rel, array(), (string) filemtime( $path ), true );
	wp_localize_script(
		'wpis-search-alert',
		'WPISSearchAlert',
		array(
			'endpoint' => esc_url_raw( admin_url( 'admin-ajax.php?action=wpis_createContact' ) ),
			'cities'   => wpis_search_alert_cities(),
			'i18n'     => array(
				'sending' => __( 'Envoi en cours…', 'hello-immosync' ),
				'success' => __( 'Votre alerte est enregistrée. Nous vous contacterons dès qu’un bien correspond à vos critères.', 'hello-immosync' ),
				'error'   => __( 'L’envoi n’a pas abouti. Veuillez réessayer ou nous contacter directement.', 'hello-immosync' ),
				'missing' => __( 'Veuillez compléter les champs obligatoires.', 'hello-immosync' ),
			),
		)
	);
}

/* -------------------------------------------------------------------------
 * Traitement : admin-ajax.php?action=wpis_createContact, source searchForm
 * ---------------------------------------------------------------------- */

// Priorité 5 : avant le plugin (priorité 10, qui termine la requête). Le plugin
// déclare l'action connectée avec une espace (« wp_ajax_wpis_ createContact ») :
// sans ce point d'entrée, un visiteur connecté ne serait jamais traité.
add_action( 'wp_ajax_nopriv_wpis_createContact', 'wpis_handle_search_alert', 5 );
add_action( 'wp_ajax_wpis_createContact', 'wpis_handle_search_alert', 5 );

/**
 * Traite une alerte de recherche (source searchForm). Les autres sources sont
 * laissées au plugin.
 *
 * @return void
 */
function wpis_handle_search_alert() {
	$raw     = file_get_contents( 'php://input' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$payload = json_decode( (string) $raw, true );

	if ( ! is_array( $payload ) || ! isset( $payload['source'] ) || 'searchForm' !== $payload['source'] ) {
		return; // Pas une alerte de recherche : le plugin prend le relais.
	}

	if ( ! wpis_module_enabled( 'search_alert' ) ) {
		wp_send_json( array( 'success' => false, 'message' => 'disabled' ), 403 );
	}

	$result = wpis_process_search_alert( $payload );
	wp_send_json( $result['body'], $result['status'] );
}

/**
 * Contrôle, transmet au logiciel et notifie. Séparé du point d'entrée pour être testable.
 *
 * @param array $payload Données reçues (JSON décodé).
 * @return array{status:int,body:array}
 */
function wpis_process_search_alert( $payload ) {
	$ip_key = 'wpis_sa_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

	// 1. Pot de miel : réponse de succès silencieuse, rien n'est transmis (comme le plugin).
	if ( isset( $payload['website'] ) && '' !== trim( (string) $payload['website'] ) ) {
		set_transient( $ip_key, 1, MINUTE_IN_SECONDS );
		return array( 'status' => 200, 'body' => array( 'success' => true ) );
	}

	// 2. Envoi trop rapide après l'affichage (horodatage signé dans le formulaire).
	$ts  = isset( $payload['_wpis_ts'] ) ? (string) $payload['_wpis_ts'] : '';
	$sig = isset( $payload['_wpis_sig'] ) ? (string) $payload['_wpis_sig'] : '';
	if ( '' === $ts || ! hash_equals( wp_hash( 'wpis_search_alert|' . $ts ), $sig ) ) {
		return wpis_search_alert_error( 'expired', __( 'Le formulaire a expiré, veuillez recharger la page.', 'hello-immosync' ) );
	}
	if ( time() - (int) $ts < (int) apply_filters( 'wpis_search_alert_min_seconds', 4 ) ) {
		return wpis_search_alert_error( 'fast', __( 'Veuillez patienter quelques secondes avant d’envoyer.', 'hello-immosync' ) );
	}

	// 3. Un envoi par minute et par adresse IP.
	if ( get_transient( $ip_key ) ) {
		return wpis_search_alert_error( 'rate', __( 'Veuillez patienter une minute avant un nouvel envoi.', 'hello-immosync' ), 429 );
	}

	// 4. Champs.
	$text = static function ( $key, $max = 100 ) use ( $payload ) {
		$val = isset( $payload[ $key ] ) && is_scalar( $payload[ $key ] ) ? sanitize_text_field( (string) $payload[ $key ] ) : '';
		return function_exists( 'mb_substr' ) ? mb_substr( $val, 0, $max ) : substr( $val, 0, $max );
	};

	$firstname = $text( 'firstname', 30 );
	$lastname  = $text( 'lastname', 30 );
	$email     = sanitize_email( $text( 'email', 100 ) );
	$phone     = $text( 'phone', 30 );
	$gender    = in_array( $text( 'gender' ), array( 'male', 'female', 'couple', 'other' ), true ) ? $text( 'gender' ) : null;
	$comment   = isset( $payload['comment'] ) && is_scalar( $payload['comment'] ) ? sanitize_textarea_field( (string) $payload['comment'] ) : '';
	$comment   = function_exists( 'mb_substr' ) ? mb_substr( $comment, 0, 1000 ) : substr( $comment, 0, 1000 );
	$agreement = ! empty( $payload['agreement'] );

	$search   = isset( $payload['search'] ) && is_array( $payload['search'] ) ? $payload['search'] : array();
	$purpose  = isset( $search['purpose'] ) && array_key_exists( (string) $search['purpose'], wpis_search_alert_purposes() ) ? (string) $search['purpose'] : '';
	$category = isset( $search['category'] ) && array_key_exists( (string) $search['category'], wpis_search_alert_categories() ) ? (string) $search['category'] : null;
	$range    = isset( $search['priceRange'] ) && is_array( $search['priceRange'] ) ? array_values( $search['priceRange'] ) : array();
	$price    = array(
		isset( $range[0] ) && is_numeric( $range[0] ) && (int) $range[0] > 0 ? (int) $range[0] : null,
		isset( $range[1] ) && is_numeric( $range[1] ) && (int) $range[1] > 0 ? (int) $range[1] : null,
	);
	$rooms    = isset( $search['rooms'] ) && is_numeric( $search['rooms'] ) && (int) $search['rooms'] > 0 ? (string) (int) $search['rooms'] : null;
	$area_min = isset( $search['areaMin'] ) && is_numeric( $search['areaMin'] ) && (int) $search['areaMin'] > 0 ? (int) $search['areaMin'] : null;
	$area_max = isset( $search['areaMax'] ) && is_numeric( $search['areaMax'] ) && (int) $search['areaMax'] > 0 ? (int) $search['areaMax'] : null;
	$zips     = array();
	foreach ( isset( $search['zips'] ) && is_array( $search['zips'] ) ? $search['zips'] : array() as $zip ) {
		$zip = preg_replace( '/\D/', '', (string) $zip );
		if ( '' !== $zip && strlen( $zip ) <= 6 ) {
			$zips[] = (int) $zip;
		}
	}
	$zips = array_slice( array_values( array_unique( $zips ) ), 0, 25 );

	$errors = array();
	if ( '' === $firstname ) {
		$errors[] = 'firstname';
	}
	if ( '' === $lastname ) {
		$errors[] = 'lastname';
	}
	if ( ! is_email( $email ) ) {
		$errors[] = 'email';
	}
	if ( '' === $purpose ) {
		$errors[] = 'purpose';
	}
	if ( ! $agreement ) {
		$errors[] = 'agreement';
	}
	if ( $errors ) {
		return array(
			'status' => 422,
			'body'   => array(
				'success' => false,
				'code'    => 'invalid',
				'fields'  => $errors,
				'message' => __( 'Veuillez compléter les champs obligatoires.', 'hello-immosync' ),
			),
		);
	}

	// Même garde-fou que le plugin : prénom = nom → probable robot.
	if ( strtolower( remove_accents( $firstname ) ) === strtolower( remove_accents( $lastname ) ) ) {
		set_transient( $ip_key, 1, MINUTE_IN_SECONDS );
		return wpis_search_alert_error( 'similar', __( 'Veuillez vérifier le prénom et le nom.', 'hello-immosync' ) );
	}

	set_transient( $ip_key, 1, MINUTE_IN_SECONDS );

	$data = array(
		'source'        => 'searchForm',
		'officeId'      => isset( $payload['officeId'] ) && is_scalar( $payload['officeId'] ) && '' !== (string) $payload['officeId'] ? sanitize_text_field( (string) $payload['officeId'] ) : null,
		'firstname'     => $firstname,
		'lastname'      => $lastname,
		'gender'        => $gender,
		'phone'         => $phone,
		'email'         => $email,
		'language'      => substr( get_locale(), 0, 2 ),
		'agreement'     => true,
		'addressStreet' => '',
		'addressNumber' => '',
		'addressZip'    => '',
		'addressCity'   => '',
		'addressBox'    => '',
		'comment'       => $comment,
		'search'        => array(
			'purpose'    => $purpose,
			'category'   => $category,
			'priceRange' => $price,
			'rooms'      => $rooms,
			'zips'       => $zips,
			'areaMin'    => $area_min,
			'areaMax'    => $area_max,
		),
	);
	$list_id = $text( 'listId', 20 );
	if ( '' !== $list_id && '-1' !== $list_id ) {
		$data['listId'] = $list_id;
	}

	/**
	 * Données transmises au logiciel pour une alerte de recherche.
	 *
	 * @param array $data    Données normalisées.
	 * @param array $payload Données brutes reçues.
	 */
	$data = (array) apply_filters( 'wpis_search_alert_payload', $data, $payload );

	// 5. Transmission au logiciel (Whise / Omnicasa) par le client du plugin.
	$synced  = false;
	$message = '';

	/**
	 * Court-circuite la transmission au logiciel (tests, mode essai) : renvoyer
	 * un objet/tableau {success:bool, message?:string} au lieu de null.
	 *
	 * @param null|array|object $pre  Résultat simulé, null = transmission réelle.
	 * @param array             $data Données à transmettre.
	 */
	$pre = apply_filters( 'wpis_search_alert_pre_sync', null, $data );
	if ( null !== $pre ) {
		$pre     = (object) $pre;
		$synced  = ! empty( $pre->success );
		$message = isset( $pre->message ) ? (string) $pre->message : '';
	} elseif ( class_exists( '\WPIS\ImmosyncClient' ) ) {
		$response = \WPIS\ImmosyncClient::init()->createContact( json_decode( wp_json_encode( $data ) ) );
		$response = (object) $response;
		$synced   = ! empty( $response->success ) && true === $response->success;
		$message  = isset( $response->message ) && is_string( $response->message ) ? $response->message : '';
	} else {
		$message = 'WP Immo Sync inactive';
	}

	// 6. E-mails : accusé de réception au visiteur, notification à l'agence (toujours,
	//    pour qu'aucune demande ne soit perdue, même si la synchronisation a échoué).
	$source_url = isset( $payload['url'] ) && is_string( $payload['url'] ) ? esc_url_raw( $payload['url'] ) : '';
	$mails      = wpis_search_alert_send_emails( $data, $synced, $message, $source_url );

	/**
	 * Après le traitement d'une alerte de recherche.
	 *
	 * @param array $data   Données transmises.
	 * @param bool  $synced Transmission au logiciel réussie.
	 * @param array $mails  Résultat des envois ['visitor' => bool, 'agency' => bool].
	 */
	do_action( 'wpis_search_alert_processed', $data, $synced, $mails );

	if ( ! $synced && ! $mails['agency'] ) {
		return wpis_search_alert_error( 'failed', __( 'L’envoi n’a pas abouti. Veuillez réessayer ou nous contacter directement.', 'hello-immosync' ), 500 );
	}

	return array(
		'status' => 200,
		'body'   => array(
			'success' => true,
			'synced'  => $synced,
		),
	);
}

/**
 * Réponse d'erreur normalisée.
 *
 * @param string $code    Code court.
 * @param string $message Message affichable.
 * @param int    $status  Statut HTTP.
 * @return array{status:int,body:array}
 */
function wpis_search_alert_error( $code, $message, $status = 400 ) {
	return array(
		'status' => (int) $status,
		'body'   => array(
			'success' => false,
			'code'    => $code,
			'message' => $message,
		),
	);
}

/**
 * Envoie l'accusé de réception (visiteur) et la notification (agence), avec les
 * gabarits et l'expéditeur réglés dans WP Immo Sync quand il est actif.
 *
 * @param array  $data    Données de l'alerte.
 * @param bool   $synced  Transmission au logiciel réussie.
 * @param string $error   Message d'erreur du logiciel le cas échéant.
 * @param string $url     Page d'origine.
 * @return array{visitor:bool,agency:bool}
 */
function wpis_search_alert_send_emails( $data, $synced, $error = '', $url = '' ) {
	$site     = get_bloginfo( 'name' );
	$settings = static function ( $key, $default ) {
		if ( class_exists( '\WPIS\SettingsManager' ) && method_exists( '\WPIS\SettingsManager', 'get' ) ) {
			$val = \WPIS\SettingsManager::get( $key );
			return ( null === $val || '' === $val ) ? $default : $val;
		}
		return $default;
	};
	$agency   = function_exists( 'wpis_get_agency_info' ) ? wpis_get_agency_info() : array();
	$to_agent = (string) $settings( 'formEmailDefaultReceiver', ! empty( $agency['email'] ) ? $agency['email'] : get_option( 'admin_email' ) );

	$purposes   = wpis_search_alert_purposes();
	$categories = wpis_search_alert_categories();
	$search     = $data['search'];
	$money      = static function ( $value ) {
		return $value ? wpis_format_number( $value ) . ' €' : '—';
	};

	$values = array(
		'firstname'      => esc_html( $data['firstname'] ),
		'lastname'       => esc_html( $data['lastname'] ),
		'email'          => esc_html( $data['email'] ),
		'phone'          => esc_html( $data['phone'] ),
		'message'        => nl2br( esc_html( '' !== $data['comment'] ? $data['comment'] : '—' ) ),
		'source'         => __( 'Alerte de recherche', 'hello-immosync' ) . ( $synced ? '' : ' — ' . __( 'NON transmise au logiciel, à encoder manuellement', 'hello-immosync' ) . ( '' !== $error ? ' (' . esc_html( $error ) . ')' : '' ) ),
		'url'            => esc_url( $url ),
		'searchPurpose'  => esc_html( isset( $purposes[ $search['purpose'] ] ) ? $purposes[ $search['purpose'] ] : $search['purpose'] ),
		'searchCategory' => esc_html( $search['category'] && isset( $categories[ $search['category'] ] ) ? $categories[ $search['category'] ] : __( 'Tous types', 'hello-immosync' ) ),
		'searchPriceMin' => esc_html( $money( $search['priceRange'][0] ) ),
		'searchPriceMax' => esc_html( $money( $search['priceRange'][1] ) ),
		'searchRooms'    => esc_html( $search['rooms'] ? $search['rooms'] . '+' : '—' ),
		'searchAreaMin'  => esc_html( $search['areaMin'] ? $search['areaMin'] . ' m²' : '—' ),
		'searchAreaMax'  => esc_html( $search['areaMax'] ? $search['areaMax'] . ' m²' : '—' ),
		'searchZips'     => esc_html( $search['zips'] ? implode( ', ', $search['zips'] ) : '—' ),
		'search'         => true,
		'address'        => false,
		'estate'         => false,
	);

	$out = array(
		'visitor' => false,
		'agency'  => false,
	);

	$visitor_subject = sprintf( '[%s] %s', $site, __( 'Votre alerte de recherche est enregistrée', 'hello-immosync' ) );
	/* translators: %s: prénom. */
	$visitor_headline = sprintf( __( 'Bonjour %s', 'hello-immosync' ), $data['firstname'] );
	/* translators: %s: nom de l'agence. */
	$signature    = sprintf( __( 'L’équipe de %s', 'hello-immosync' ), $site );
	$agency_subj  = sprintf( '[%s] %s — %s %s', $site, __( 'Nouvelle alerte de recherche', 'hello-immosync' ), $data['firstname'], $data['lastname'] );
	$footer       = __( 'Message automatique envoyé depuis le site.', 'hello-immosync' );

	if ( class_exists( '\WPIS\FormManager' ) && method_exists( '\WPIS\FormManager', 'sendTemplatedEmail' ) ) {
		$manager            = \WPIS\FormManager::init();
		$out['visitor'] = (bool) $manager->sendTemplatedEmail( $data['email'], $visitor_subject, $visitor_headline, 'recipient-email.html', $values, $signature, $footer );
		$out['agency']  = (bool) $manager->sendTemplatedEmail( $to_agent, $agency_subj, __( 'Bonjour', 'hello-immosync' ), 'client-email.html', $values, $signature, $footer );
		return $out;
	}

	// Repli sans le plugin : e-mails texte simples.
	$lines = array(
		__( 'Recherche :', 'hello-immosync' ) . ' ' . wp_strip_all_tags( $values['searchPurpose'] . ' — ' . $values['searchCategory'] ),
		__( 'Budget :', 'hello-immosync' ) . ' ' . wp_strip_all_tags( $values['searchPriceMin'] . ' → ' . $values['searchPriceMax'] ),
		__( 'Chambres :', 'hello-immosync' ) . ' ' . wp_strip_all_tags( $values['searchRooms'] ),
		__( 'Codes postaux :', 'hello-immosync' ) . ' ' . wp_strip_all_tags( $values['searchZips'] ),
	);
	$body_agency    = implode( "\n", array_merge( array( $data['firstname'] . ' ' . $data['lastname'], $data['email'], $data['phone'], '' ), $lines, array( '', $data['comment'] ) ) );
	$out['visitor'] = wp_mail( $data['email'], $visitor_subject, $visitor_headline . ",\n\n" . __( 'Nous avons bien reçu votre alerte de recherche.', 'hello-immosync' ) . "\n\n" . implode( "\n", $lines ) . "\n\n" . $signature );
	$out['agency']  = wp_mail( $to_agent, $agency_subj, $body_agency );
	return $out;
}
