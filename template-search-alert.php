<?php
/**
 * Template Name: Critères de recherche
 *
 * Page de l'alerte de recherche : hero, introduction (contenu natif) et
 * formulaire [wpis-form-search] (module search_alert), prérempli depuis les
 * filtres de la recherche transmis en paramètres (?wpis_*). Si le contenu de la
 * page contient déjà le shortcode, il n'est pas ajouté une seconde fois.
 *
 * @package HelloImmoSync
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	get_template_part(
		'template-parts/global/page-hero',
		null,
		array(
			'variant'  => 'default',
			'eyebrow'  => __( 'Alerte de recherche', 'hello-immosync' ),
			'subtitle' => __( 'Décrivez le bien que vous cherchez : nous vous contactons dès qu’il se présente, parfois avant sa mise en ligne.', 'hello-immosync' ),
		)
	);

	$wpis_has_form = has_shortcode( get_the_content(), 'wpis-form-search' );
	?>
	<section class="wpis-section">
		<div class="wpis-container">
			<div class="mx-auto max-w-3xl">
				<?php if ( '' !== trim( get_the_content() ) ) : ?>
					<div class="wpis-prose mb-10"><?php the_content(); ?></div>
				<?php endif; ?>
				<?php if ( ! $wpis_has_form ) : ?>
					<div class="rounded-[var(--radius-card)] border border-border bg-surface-alt p-7 sm:p-10">
						<?php echo do_shortcode( '[wpis-form-search]' ); ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<?php
endwhile;

get_footer();
