<?php
/**
 * Template Name: Plantilla Calendario fiscal
 *
 * What has to be paid now and the payment periods of each year (data/fiscal/plazos.json, read in inc/fiscal.php). The documents and the
 * previous years are the content of the page.
 *
 * @package Aranda_de_Duero
 */

get_header();
aranda_de_duero_the_header_image( '' );

$aranda_today    = current_time( 'Y-m-d' );
$aranda_years    = aranda_de_duero_fiscal_years();
$aranda_current  = aranda_de_duero_fiscal_current( $aranda_today );
$aranda_pay_page = aranda_de_duero_page_url( 'pagos-y-recibos' );
$aranda_past     = array();
?>

	<div class="container mt-4">
		<main id="primary" class="site-main">

			<?php
			while ( have_posts() ) :
				the_post();
				?>

				<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
					<header class="entry-header">
						<h1 class="entry-title"><?php the_title(); ?></h1>
					</header>

					<div class="entry-content">
						<p><?php esc_html_e( 'Cuándo se pagan los impuestos y tasas municipales que se cobran cada año.', 'aranda-de-duero' ); ?></p>

						<section class="fiscal-now" aria-labelledby="fiscal-now-title">
							<div>
								<h2 id="fiscal-now-title" class="fiscal-now-title"><?php esc_html_e( '¿Qué toca pagar ahora?', 'aranda-de-duero' ); ?></h2>
								<?php if ( ! $aranda_current['open'] ) : ?>
									<p class="fiscal-now-answer"><?php esc_html_e( 'Hoy no hay ningún plazo abierto', 'aranda-de-duero' ); ?></p>
								<?php endif; ?>
								<?php foreach ( $aranda_current['periods'] as $aranda_period ) : ?>
									<p<?php echo $aranda_current['open'] ? ' class="fiscal-now-answer"' : ''; ?>>
										<?php
										echo esc_html(
											sprintf(
												$aranda_current['open']
													/* translators: %1$s: tax, %2$s: detail, e.g. «IVTM 2027», %3$s: day. */
													? __( '%1$s (%2$s): hasta el %3$s', 'aranda-de-duero' )
													/* translators: %1$s: tax, %2$s: detail, e.g. «IVTM 2027», %3$s: day. */
													: __( 'Próximo plazo: %1$s (%2$s), desde el %3$s.', 'aranda-de-duero' ),
												$aranda_period['tax'],
												$aranda_period['detail'],
												aranda_de_duero_fiscal_day_text( $aranda_period[ $aranda_current['open'] ? 'end' : 'start' ], (int) substr( $aranda_today, 0, 4 ) )
											)
										);
										?>
									</p>
								<?php endforeach; ?>
							</div>
							<?php if ( '' !== $aranda_pay_page ) : ?>
								<p><a class="link-pill" href="<?php echo esc_url( $aranda_pay_page ); ?>"><?php esc_html_e( 'Cómo pagar o domiciliar', 'aranda-de-duero' ); ?></a></p>
							<?php endif; ?>
						</section>

						<?php
						foreach ( $aranda_years as $aranda_year => $aranda_calendar ) :
							if ( aranda_de_duero_fiscal_is_past( $aranda_calendar, $aranda_today ) ) {
								$aranda_past[ $aranda_year ] = $aranda_calendar;
								continue;
							}
							?>
							<h2>
								<?php
								/* translators: %d: year. */
								echo esc_html( sprintf( __( 'Calendario %d', 'aranda-de-duero' ), $aranda_year ) );
								?>
							</h2>
							<?php
							get_template_part(
								'template-parts/fiscal-year',
								null,
								array(
									'year'     => $aranda_year,
									'calendar' => $aranda_calendar,
									'current'  => $aranda_current['periods'],
								)
							);
						endforeach;

						the_content();

						foreach ( array_reverse( $aranda_past, true ) as $aranda_year => $aranda_calendar ) :
							?>
							<details class="service-section">
								<summary>
									<?php
									/* translators: %d: year. */
									echo esc_html( sprintf( __( 'Calendario %d (plazos ya cerrados)', 'aranda-de-duero' ), $aranda_year ) );
									?>
								</summary>
								<div class="fiscal-past">
									<?php
									get_template_part(
										'template-parts/fiscal-year',
										null,
										array(
											'year'     => $aranda_year,
											'calendar' => $aranda_calendar,
											'current'  => array(),
										)
									);
									?>
								</div>
							</details>
						<?php endforeach; ?>
					</div>
				</article>

			<?php endwhile; ?>

		</main>
	</div>

<?php
get_footer();
