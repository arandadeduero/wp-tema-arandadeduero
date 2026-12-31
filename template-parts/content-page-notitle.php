<?php
defined( 'ABSPATH' ) || exit;

/**
 * Template part for displaying page content in page.php
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package Aranda_de_Duero
 */

?>

<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
	<header class="entry-header d-none">
		<?php
		// In a listing (the archive of a section) the page already has its own <h1>.
		$aranda_title_tag = is_singular() ? 'h1' : 'h2';
		the_title( '<' . $aranda_title_tag . ' class="entry-title">', '</' . $aranda_title_tag . '>' );
		?>
	</header><!-- .entry-header -->

	<?php aranda_de_duero_post_thumbnail(); ?>

	<div class="entry-content">
		<?php
		the_content();

		wp_link_pages(
			array(
				'before' => '<div class="page-links">' . esc_html__( 'Páginas:', 'aranda-de-duero' ),
				'after'  => '</div>',
			)
		);
		?>
	</div><!-- .entry-content -->

	<?php if ( get_edit_post_link() ) : ?>
		<footer class="entry-footer">
			<?php aranda_de_duero_edit_link(); ?>
		</footer><!-- .entry-footer -->
	<?php endif; ?>
</article><!-- #post-<?php the_ID(); ?> -->
