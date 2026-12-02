<?php
/**
 * Formulaire « Alerte de recherche » ([wpis-form-search]) : critères + coordonnées.
 *
 * Mêmes classes que les formulaires du plugin WP Immo Sync (.wpis-form,
 * .form-group, .form-label, .form-input…), pour hériter de leur habillage.
 * Prérempli depuis les filtres de la recherche (?wpis_*) quand il y en a :
 * la page peut donc servir ailleurs sur le site, formulaire vierge.
 * Envoi en JSON vers admin-ajax.php?action=wpis_createContact (source searchForm)
 * par assets/js/search-alert.js ; traitement : inc/search-alert.php.
 *
 * @package HelloImmoSync
 *
 * @var array $args ['list_id' => string, 'submit' => string, 'filters' => array<string,string>].
 */

defined( 'ABSPATH' ) || exit;

$wpis_filters  = isset( $args['filters'] ) ? (array) $args['filters'] : array();
$wpis_filter   = static function ( $key ) use ( $wpis_filters ) {
	return isset( $wpis_filters[ $key ] ) ? (string) $wpis_filters[ $key ] : '';
};
$wpis_purpose  = wpis_search_alert_map_purpose( $wpis_filter( 'purpose' ) );
$wpis_category = wpis_search_alert_map_category( $wpis_filter( 'category' ) );
$wpis_city     = $wpis_filter( 'city' );
$wpis_cities   = wpis_search_alert_cities();
$wpis_uid      = wp_unique_id( 'wpis-sa-' );
$wpis_ts       = (string) time();
$wpis_rooms    = array(
	''  => __( 'Indifférent', 'hello-immosync' ),
	'1' => '1+',
	'2' => '2+',
	'3' => '3+',
	'4' => '4+',
	'5' => '5+',
);
?>
<div class="wpis-form-shell wpis-search-alert">
	<form class="wpis-form wpis-form-search" data-wpis-search-alert novalidate
		data-list-id="<?php echo esc_attr( isset( $args['list_id'] ) ? (string) $args['list_id'] : '' ); ?>">

		<p class="wpis-form-section-title"><?php esc_html_e( 'Votre recherche', 'hello-immosync' ); ?></p>

		<fieldset class="form-group form-group__purpose">
			<legend class="form-label"><?php esc_html_e( 'Vous souhaitez', 'hello-immosync' ); ?><span class="form-mandatory">*</span></legend>
			<div class="wpis-form-choices">
				<?php foreach ( wpis_search_alert_purposes() as $wpis_value => $wpis_label ) : ?>
					<label class="wpis-form-choice">
						<input type="radio" name="purpose" value="<?php echo esc_attr( $wpis_value ); ?>" required <?php checked( $wpis_purpose ? $wpis_purpose : 'sell', $wpis_value ); ?>>
						<span><?php echo esc_html( $wpis_label ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		</fieldset>

		<div class="form-group form-group__category">
			<label class="form-label" for="<?php echo esc_attr( $wpis_uid ); ?>-category"><?php esc_html_e( 'Type de bien', 'hello-immosync' ); ?></label>
			<select id="<?php echo esc_attr( $wpis_uid ); ?>-category" name="category">
				<option value=""><?php esc_html_e( 'Tous types', 'hello-immosync' ); ?></option>
				<?php foreach ( wpis_search_alert_categories() as $wpis_value => $wpis_label ) : ?>
					<option value="<?php echo esc_attr( $wpis_value ); ?>" <?php selected( $wpis_category, $wpis_value ); ?>><?php echo esc_html( $wpis_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="form-group form-group__rooms">
			<label class="form-label" for="<?php echo esc_attr( $wpis_uid ); ?>-rooms"><?php esc_html_e( 'Chambres (minimum)', 'hello-immosync' ); ?></label>
			<select id="<?php echo esc_attr( $wpis_uid ); ?>-rooms" name="rooms">
				<?php foreach ( $wpis_rooms as $wpis_value => $wpis_label ) : ?>
					<option value="<?php echo esc_attr( $wpis_value ); ?>" <?php selected( $wpis_filter( 'bedrooms' ), (string) $wpis_value ); ?>><?php echo esc_html( $wpis_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="form-group form-group__priceMin">
			<label class="form-label" for="<?php echo esc_attr( $wpis_uid ); ?>-pmin"><?php esc_html_e( 'Budget minimum (€)', 'hello-immosync' ); ?></label>
			<input id="<?php echo esc_attr( $wpis_uid ); ?>-pmin" class="form-input" type="number" name="priceMin" min="0" step="1000" inputmode="numeric" value="<?php echo esc_attr( $wpis_filter( 'price_min' ) ); ?>" placeholder="<?php esc_attr_e( 'Indifférent', 'hello-immosync' ); ?>">
		</div>

		<div class="form-group form-group__priceMax">
			<label class="form-label" for="<?php echo esc_attr( $wpis_uid ); ?>-pmax"><?php esc_html_e( 'Budget maximum (€)', 'hello-immosync' ); ?></label>
			<input id="<?php echo esc_attr( $wpis_uid ); ?>-pmax" class="form-input" type="number" name="priceMax" min="0" step="1000" inputmode="numeric" value="<?php echo esc_attr( $wpis_filter( 'price_max' ) ); ?>" placeholder="<?php esc_attr_e( 'Sans limite', 'hello-immosync' ); ?>">
		</div>

		<div class="form-group form-group__areaMin">
			<label class="form-label" for="<?php echo esc_attr( $wpis_uid ); ?>-amin"><?php esc_html_e( 'Surface habitable minimum (m²)', 'hello-immosync' ); ?></label>
			<input id="<?php echo esc_attr( $wpis_uid ); ?>-amin" class="form-input" type="number" name="areaMin" min="0" step="5" inputmode="numeric" placeholder="<?php esc_attr_e( 'Indifférent', 'hello-immosync' ); ?>">
		</div>

		<div class="form-group form-group__areaMax">
			<label class="form-label" for="<?php echo esc_attr( $wpis_uid ); ?>-amax"><?php esc_html_e( 'Surface habitable maximum (m²)', 'hello-immosync' ); ?></label>
			<input id="<?php echo esc_attr( $wpis_uid ); ?>-amax" class="form-input" type="number" name="areaMax" min="0" step="5" inputmode="numeric" placeholder="<?php esc_attr_e( 'Sans limite', 'hello-immosync' ); ?>">
		</div>

		<?php if ( $wpis_cities ) : ?>
			<fieldset class="form-group form-group__cities">
				<legend class="form-label"><?php esc_html_e( 'Localités', 'hello-immosync' ); ?></legend>
				<div class="wpis-form-choices wpis-form-choices--wrap">
					<?php foreach ( $wpis_cities as $wpis_name => $wpis_zips ) : ?>
						<label class="wpis-form-choice">
							<input type="checkbox" name="cities[]" value="<?php echo esc_attr( $wpis_name ); ?>" data-zips="<?php echo esc_attr( implode( ',', (array) $wpis_zips ) ); ?>" <?php checked( $wpis_city, $wpis_name ); ?>>
							<span><?php echo esc_html( $wpis_name ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		<?php endif; ?>

		<div class="form-group form-group__zips">
			<label class="form-label" for="<?php echo esc_attr( $wpis_uid ); ?>-zips"><?php esc_html_e( 'Autres codes postaux', 'hello-immosync' ); ?></label>
			<input id="<?php echo esc_attr( $wpis_uid ); ?>-zips" class="form-input" type="text" name="zips" inputmode="numeric" maxlength="200" placeholder="<?php esc_attr_e( 'Ex. : 4130, 4031', 'hello-immosync' ); ?>">
		</div>

		<p class="wpis-form-section-title"><?php esc_html_e( 'Vos coordonnées', 'hello-immosync' ); ?></p>

		<div class="form-group form-group__gender">
			<label class="form-label" for="<?php echo esc_attr( $wpis_uid ); ?>-gender"><?php esc_html_e( 'Civilité', 'hello-immosync' ); ?></label>
			<select id="<?php echo esc_attr( $wpis_uid ); ?>-gender" name="gender">
				<option value=""></option>
				<option value="male"><?php esc_html_e( 'Monsieur', 'hello-immosync' ); ?></option>
				<option value="female"><?php esc_html_e( 'Madame', 'hello-immosync' ); ?></option>
				<option value="couple"><?php esc_html_e( 'Monsieur et Madame', 'hello-immosync' ); ?></option>
				<option value="other"><?php esc_html_e( 'Autre', 'hello-immosync' ); ?></option>
			</select>
		</div>

		<div class="form-group form-group__firstname">
			<label class="form-label" for="<?php echo esc_attr( $wpis_uid ); ?>-firstname"><?php esc_html_e( 'Prénom', 'hello-immosync' ); ?><span class="form-mandatory">*</span></label>
			<input id="<?php echo esc_attr( $wpis_uid ); ?>-firstname" class="form-input" type="text" name="firstname" maxlength="30" autocomplete="given-name" required>
		</div>

		<div class="form-group form-group__lastname">
			<label class="form-label" for="<?php echo esc_attr( $wpis_uid ); ?>-lastname"><?php esc_html_e( 'Nom', 'hello-immosync' ); ?><span class="form-mandatory">*</span></label>
			<input id="<?php echo esc_attr( $wpis_uid ); ?>-lastname" class="form-input" type="text" name="lastname" maxlength="30" autocomplete="family-name" required>
		</div>

		<div class="form-group form-group__email">
			<label class="form-label" for="<?php echo esc_attr( $wpis_uid ); ?>-email"><?php esc_html_e( 'E-mail', 'hello-immosync' ); ?><span class="form-mandatory">*</span></label>
			<input id="<?php echo esc_attr( $wpis_uid ); ?>-email" class="form-input" type="email" name="email" maxlength="100" autocomplete="email" required>
		</div>

		<div class="form-group form-group__phone">
			<label class="form-label" for="<?php echo esc_attr( $wpis_uid ); ?>-phone"><?php esc_html_e( 'Téléphone', 'hello-immosync' ); ?></label>
			<input id="<?php echo esc_attr( $wpis_uid ); ?>-phone" class="form-input" type="tel" name="phone" maxlength="30" autocomplete="tel">
		</div>

		<div class="form-group form-group__message">
			<label class="form-label" for="<?php echo esc_attr( $wpis_uid ); ?>-comment"><?php esc_html_e( 'Précisions', 'hello-immosync' ); ?></label>
			<textarea id="<?php echo esc_attr( $wpis_uid ); ?>-comment" class="form-input" name="comment" maxlength="1000" placeholder="<?php esc_attr_e( 'Jardin, garage, quartier, délai…', 'hello-immosync' ); ?>"></textarea>
		</div>

		<div class="form-group form-group__policyConcent">
			<span class="form-label"><?php esc_html_e( 'Politique de confidentialité', 'hello-immosync' ); ?><span class="form-mandatory">*</span></span>
			<div class="form-group">
				<input id="<?php echo esc_attr( $wpis_uid ); ?>-agreement" type="checkbox" class="form-input" name="agreement" required>
				<label for="<?php echo esc_attr( $wpis_uid ); ?>-agreement"><?php esc_html_e( 'J’accepte que mes coordonnées et critères soient conservés pour être recontacté(e) lorsqu’un bien correspond à ma recherche. Je peux me désinscrire à tout moment.', 'hello-immosync' ); ?></label>
			</div>
		</div>

		<div class="form-group">
			<button type="submit"><?php echo esc_html( isset( $args['submit'] ) ? (string) $args['submit'] : __( 'Créer mon alerte', 'hello-immosync' ) ); ?></button>
		</div>

		<div class="wpis-hp" aria-hidden="true">
			<label for="<?php echo esc_attr( $wpis_uid ); ?>-website">Website</label>
			<input type="text" name="website" id="<?php echo esc_attr( $wpis_uid ); ?>-website" tabindex="-1" autocomplete="off">
		</div>
		<input type="hidden" name="_wpis_ts" value="<?php echo esc_attr( $wpis_ts ); ?>">
		<input type="hidden" name="_wpis_sig" value="<?php echo esc_attr( wp_hash( 'wpis_search_alert|' . $wpis_ts ) ); ?>">

		<p class="form-errors" role="alert" data-wpis-search-alert-error></p>
		<p class="wpis-form-success" role="status" aria-live="polite" data-wpis-search-alert-status hidden></p>
	</form>
</div>
