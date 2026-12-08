<?php
/**
 * Carte de bien (listing, biens mis en avant, similaires).
 *
 * @package HelloImmoSync
 *
 * @var array $args Optionnel : ['post_id' => int].
 */

defined( 'ABSPATH' ) || exit;

$wpis_pid   = ! empty( $args['post_id'] ) ? (int) $args['post_id'] : get_the_ID();
$wpis_sold  = wpis_is_sold( $wpis_pid );
$wpis_link  = get_permalink( $wpis_pid );
$wpis_media = wpis_get_estate_media( $wpis_pid );
?>
<article class="wpis-card group">
	<a href="<?php echo esc_url( $wpis_link ); ?>" class="wpis-card-media block" aria-label="<?php echo esc_attr( wpis_get_title( $wpis_pid ) ); ?>">
		<?php if ( has_post_thumbnail( $wpis_pid ) ) : ?>
			<?php
			echo get_the_post_thumbnail(
				$wpis_pid,
				'wpis-card',
				array(
					'class'   => 'wpis-card-img' . ( $wpis_sold ? ' opacity-90' : '' ),
					'loading' => 'lazy',
				)
			);
			?>
		<?php else : ?>
			<span class="flex h-full w-full items-center justify-center text-text-muted">
				<?php echo wpis_icon( 'location', 'w-8 h-8' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</span>
		<?php endif; ?>

		<div class="absolute left-4 top-4 flex flex-wrap gap-2">
			<?php echo wpis_estate_badges( $wpis_pid ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>

		<?php if ( $wpis_media ) : ?>
			<?php
			// Indicateurs non interactifs : on est déjà dans le <a> de la carte, on
			// ne peut donc pas imbriquer de bouton. Le clic mène à la fiche, où le
			// bandeau de hero prend le relais.
			$wpis_flags = array(
				'tour'  => array( 'view360', __( 'Visite 360° disponible', 'hello-immosync' ) ),
				'video' => array( 'play', __( 'Vidéo disponible', 'hello-immosync' ) ),
			);
			?>
			<div class="wpis-media-flags">
				<?php foreach ( $wpis_flags as $wpis_type => $wpis_flag ) : ?>
					<?php if ( empty( $wpis_media[ $wpis_type ]['url'] ) ) : ?>
						<?php continue; ?>
					<?php endif; ?>
					<span class="wpis-media-flag">
						<?php echo wpis_icon( $wpis_flag[0], 'w-4 h-4' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span class="sr-only"><?php echo esc_html( $wpis_flag[1] ); ?></span>
					</span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php
		// Étiquette PEB officielle (obligatoire dans les annonces), en bas à droite.
		$wpis_epc_badge = wpis_epc_badge( wpis_get_energy( $wpis_pid )['label'], 'h-auto w-20' );
		?>
		<?php if ( '' !== $wpis_epc_badge ) : ?>
			<span class="wpis-card-epc pointer-events-none absolute bottom-4 right-4 z-10">
				<?php echo $wpis_epc_badge; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — markup échappé dans wpis_epc_badge(). ?>
			</span>
		<?php endif; ?>

		<?php if ( $wpis_sold ) : ?>
			<div class="absolute inset-0 bg-text-strong/10"></div>
		<?php endif; ?>
	</a>

	<div class="flex flex-1 flex-col px-5 py-5">
		<p class="wpis-eyebrow mb-2 flex items-center gap-2 text-text-secondary">
			<?php
			$wpis_cat = wpis_get_category( $wpis_pid );
			$wpis_loc = wpis_get_location( $wpis_pid );
			echo esc_html( implode( '  ·  ', array_filter( array( $wpis_cat, $wpis_loc ) ) ) );
			?>
		</p>

		<h3 class="font-display text-2xl leading-snug text-text-strong">
			<a href="<?php echo esc_url( $wpis_link ); ?>" class="transition-colors hover:text-brand"><?php echo esc_html( wpis_get_title( $wpis_pid ) ); ?></a>
		</h3>

		<?php $wpis_features = wpis_get_estate_features( $wpis_pid, true ); ?>
		<?php if ( $wpis_features ) : ?>
			<ul class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-border pt-4 text-sm text-text">
				<?php foreach ( $wpis_features as $wpis_feature ) : ?>
					<li class="flex items-center gap-1.5">
						<span class="text-brand"><?php echo wpis_icon( $wpis_feature['icon'], 'w-4 h-4' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span><?php echo esc_html( $wpis_feature['value'] ); ?></span>
						<?php if ( ! in_array( $wpis_feature['key'], array( 'wpis_configuration_garages' ), true ) ) : ?>
							<span class="sr-only"><?php echo esc_html( $wpis_feature['label'] ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<div class="mt-5 flex items-center justify-between">
			<p class="font-display text-xl text-text-strong"><?php echo esc_html( wpis_get_price( $wpis_pid ) ); ?></p>
			<a href="<?php echo esc_url( $wpis_link ); ?>" class="wpis-btn-ghost text-xs">
				<?php esc_html_e( 'Découvrir', 'hello-immosync' ); ?>
				<?php echo wpis_icon( 'arrow', 'w-4 h-4' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</div>
	</div>
</article>
