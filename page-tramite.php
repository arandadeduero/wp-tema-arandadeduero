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

	<!-- Secciones principales -->
	
	
	<!-- Fin secciones principales  -->
	<!-- Secciones principales -->
	<?php
		$query = aranda_de_duero_content(
			'tramite',
			'ID',
			'DESC',
			-1,
			false
		);
		?>
	
	<!-- Fin noticias  -->
	
	<div class="container mt-4">
		<div class="row">
			<div class="col-lg-3 pt-4">
				<?php dynamic_sidebar( 'Tramites' ); ?>
			</div>
			<div class="col-lg-9 pt-4">
				<main id="primary" class="site-main">
					<h1 class="screen-reader-text"><?php echo esc_html( get_the_title( get_queried_object_id() ) ); ?></h1>
					<?php if ( $query->have_posts() ) : ?>
						<div class="tramites-table-scroll">
								<table id="tableTramites" class="table table-responsive-md table-striped">
									<thead>
										<tr>
											<th><?php esc_html_e( 'Última revisión', 'aranda-de-duero' ); ?></th>
											<th><?php esc_html_e( 'Gestor', 'aranda-de-duero' ); ?></th>
											<th><?php esc_html_e( 'Trámite', 'aranda-de-duero' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php
										while ( $query->have_posts() ) :
											$query->the_post();
											?>
											<tr>
													<td><?php echo esc_html( get_the_modified_date() ); ?></td>
													<td><?php echo wp_kses_post( aranda_de_duero_field( 'tramite_gestor' ) ); ?></td>
													<td><a class="text-dark" href="<?php the_permalink(); ?>"><?php the_title(); ?></a></td>
											</tr>
										<?php endwhile; ?>
								</tbody>
								</table>         
						</div>              
					<?php endif; ?>
				</main><!-- #main -->
			</div>
		</div>
	</div>
<?php

get_footer();
