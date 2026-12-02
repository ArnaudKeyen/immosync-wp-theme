<?php
/**
 * Encart « Sauvegarder ma recherche » (module search_alert), affiché dans les
 * résultats quand des critères sont actifs. Rendu aussi par la recherche
 * instantanée : le lien est construit depuis les filtres, jamais l'URL courante.
 *
 * @package HelloImmoSync
 *
 * @var array $args ['filters' => array<string,string>].
 */

defined( 'ABSPATH' ) || exit;

$wpis_filters = isset( $args['filters'] ) ? (array) $args['filters'] : array();

if ( ! wpis_module_enabled( 'search_alert' ) || ! wpis_search_alert_has_criteria( $wpis_filters ) ) {
	return;
}

$wpis_url = wpis_get_search_alert_url( $wpis_filters );
if ( '' === $wpis_url ) {
	return;
}
?>
<aside class="wpis-alert-cta" aria-label="<?php esc_attr_e( 'Alerte de recherche', 'hello-immosync' ); ?>">
	<span class="wpis-alert-cta-icon"><?php echo wpis_icon( 'mail', 'w-5 h-5' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
	<p class="wpis-alert-cta-text">
		<strong><?php esc_html_e( 'Ne manquez pas le prochain bien.', 'hello-immosync' ); ?></strong>
		<?php esc_html_e( 'Sauvegardez cette recherche : nous vous prévenons dès qu’un bien correspond.', 'hello-immosync' ); ?>
	</p>
	<a class="wpis-btn wpis-alert-cta-btn" href="<?php echo esc_url( $wpis_url ); ?>"><?php esc_html_e( 'Sauvegarder ma recherche', 'hello-immosync' ); ?></a>
</aside>
