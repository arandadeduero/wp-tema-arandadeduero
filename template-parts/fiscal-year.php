<?php
/**
 * Payment periods of a year in the «Calendario fiscal» page.
 *
 * Passed with get_template_part() as the third argument:
 * - `year`     (int) Year.
 * - `calendar` (array) Its data, from aranda_de_duero_fiscal_years().
 * - `current`  (array) Periods to highlight.
 *
 * @package Aranda_de_Duero
 */

$aranda_fiscal = wp_parse_args(
	isset( $args ) ? $args : array(), // $args is set by get_template_part().
	array(
		'year'     => 0,
		'calendar' => array(
			'instalments' => array(),
			'periods'     => array(),
		),
		'current'  => array(),
	)
);
$aranda_year   = (int) $aranda_fiscal['year'];
?>
<ul class="fiscal-periods">
	<?php foreach ( $aranda_fiscal['calendar']['periods'] as $aranda_period ) : ?>
		<li<?php echo in_array( $aranda_period, $aranda_fiscal['current'], true ) ? ' class="is-current"' : ''; ?>>
			<div><strong class="fiscal-tax"><?php echo esc_html( $aranda_period['tax'] ); ?></strong><small><?php echo esc_html( $aranda_period['detail'] ); ?></small></div>
			<div>
				<?php
				/* translators: %s: first day of the period, e.g. «2 de marzo». */
				echo esc_html( sprintf( __( 'Del %s al', 'aranda-de-duero' ), aranda_de_duero_fiscal_day_text( $aranda_period['start'], $aranda_year ) ) );
				?>
				<strong><?php echo esc_html( aranda_de_duero_fiscal_day_text( $aranda_period['end'], $aranda_year ) ); ?></strong>
			</div>
			<div><small><?php esc_html_e( 'Si está domiciliado, se carga el', 'aranda-de-duero' ); ?></small> <strong><?php echo esc_html( aranda_de_duero_fiscal_day_text( $aranda_period['charge'], $aranda_year ) ); ?></strong></div>
		</li>
	<?php endforeach; ?>
</ul>
<p>
	<strong><?php esc_html_e( 'IBI en tres plazos', 'aranda-de-duero' ); ?></strong>
	<?php
	$aranda_days = array();
	foreach ( $aranda_fiscal['calendar']['instalments'] as $aranda_day ) {
		$aranda_days[] = aranda_de_duero_fiscal_day_text( $aranda_day, $aranda_year );
	}
	/* translators: %1$s, %2$s, %3$s: days, e.g. «4 de junio»; %4$d: year. */
	echo esc_html( vsprintf( __( '(si estás adherido al pago de vencimiento especial): %1$s, %2$s y %3$s de %4$d.', 'aranda-de-duero' ), array_merge( $aranda_days, array( $aranda_year ) ) ) );
	?>
</p>
