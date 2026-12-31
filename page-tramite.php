<?php
/**
 * Template Name: Pagina de Trámites
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package Aranda_de_Duero
 */

get_header();
aranda_de_duero_the_header_image( '' );
?>

	<div class="container mt-4">
		<div class="row">
			<div class="col-lg-3 pt-4">
				<?php dynamic_sidebar( 'Tramites' ); ?>
			</div>
			<div class="col-lg-9 pt-4">
				<main id="primary" class="site-main">
					<?php
					get_template_part(
						'template-parts/page-intro',
						null,
						array(
							'lead' => array(
								__( 'Los trámites más usados y los demás, por temas. La mayoría se abre en la sede electrónica, con sus requisitos e impresos.', 'aranda-de-duero' ),
							),
						)
					);
					?>
					<?php foreach ( aranda_de_duero_procedure_groups() as $aranda_group ) : ?>
						<section class="service-group">
							<h2 class="service-group-title"><?php echo esc_html( $aranda_group['title'] ); ?></h2>
							<?php get_template_part( 'template-parts/service-cards', null, array( 'items' => $aranda_group['items'] ) ); ?>
						</section>
					<?php endforeach; ?>
				</main><!-- #main -->
			</div>
		</div>
	</div>
<?php

get_footer();
