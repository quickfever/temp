<?php
/**
 * Search results template.
 *
 * @package Mimrot_Wallpapers
 */

get_header();
?>
<main>
	<div class="bar">
		<h1>
			<?php
			/* translators: %s: search query */
			printf( esc_html__( 'Search: %s', 'mimrot-wallpapers' ), esc_html( get_search_query() ) );
			?>
		</h1>
	</div>
	<div class="grid">
		<?php
		if ( have_posts() ) :
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/wallpaper-card' );
			endwhile;
		else :
			echo '<p class="empty">' . esc_html__( 'No wallpapers match. Try another word or category.', 'mimrot-wallpapers' ) . '</p>';
		endif;
		?>
	</div>
	<div class="pagination-wrap">
		<?php the_posts_pagination(); ?>
	</div>
</main>
<?php
get_footer();
