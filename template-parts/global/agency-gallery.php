<?php
/**
 * Photos de l'agence (Réglages généraux → Photos de l'agence).
 * Mosaïque : la première photo en grand, les suivantes en vignettes.
 * Ne rend rien s'il n'y a aucune photo.
 *
 * @package HelloImmoSync
 *
 * @var array $args Optionnel :
 *                  - 'limit' (int) nombre maximum de photos (défaut 5) ;
 *                  - 'class' (string) classes ajoutées au conteneur ;
 *                  - 'ids'   (int[]) photos à afficher à la place de la galerie de l'agence.
 */

defined( 'ABSPATH' ) || exit;

$wpis_ids   = isset( $args['ids'] ) && is_array( $args['ids'] ) ? array_map( 'intval', $args['ids'] ) : wpis_get_agency_gallery();
$wpis_limit = isset( $args['limit'] ) ? max( 1, (int) $args['limit'] ) : 5;
$wpis_ids   = array_slice( array_filter( $wpis_ids ), 0, $wpis_limit );

// La mosaïque est pensée pour 1, 2, 3 ou 5 photos : 4 → 3 (grande + 2), au-delà → 5.
if ( 4 === count( $wpis_ids ) ) {
	$wpis_ids = array_slice( $wpis_ids, 0, 3 );
}

if ( ! $wpis_ids ) {
	return;
}

$wpis_count = count( $wpis_ids );
$wpis_name  = get_bloginfo( 'name' );
?>
<div class="wpis-agency-gallery wpis-agency-gallery--<?php echo (int) min( $wpis_count, 5 ); ?> <?php echo esc_attr( isset( $args['class'] ) ? (string) $args['class'] : '' ); ?>">
	<?php foreach ( $wpis_ids as $wpis_index => $wpis_id ) : ?>
		<figure class="wpis-agency-gallery-item<?php echo 0 === $wpis_index ? ' is-main' : ''; ?>">
			<?php
			$wpis_alt = trim( (string) get_post_meta( $wpis_id, '_wp_attachment_image_alt', true ) );
			echo wp_get_attachment_image(
				$wpis_id,
				0 === $wpis_index ? 'large' : 'medium_large',
				false,
				array(
					'class'   => 'h-full w-full object-cover',
					'loading' => 'lazy',
					/* translators: %s: nom de l'agence. */
					'alt'     => '' !== $wpis_alt ? $wpis_alt : sprintf( __( 'L’agence %s', 'hello-immosync' ), $wpis_name ),
				)
			);
			?>
		</figure>
	<?php endforeach; ?>
</div>
