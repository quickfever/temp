<?php
/**
 * Category / Tag / Date archive template.
 *
 * @package Mimrot_Wallpapers
 */

get_header();
?>
<main>
	<div class="bar">
		<?php the_archive_title( '<h1>', '</h1>' ); ?>
	</div>
	<div class="grid">
		<?php
		if ( have_posts() ) :
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/wallpaper-card' );
			endwhile;
		else :
			echo '<p class="empty">' . esc_html__( 'No wallpapers found in this collection.', 'mimrot-wallpapers' ) . '</p>';
		endif;
		?>
	</div>
	<div class="pagination-wrap">
		<?php the_posts_pagination(); ?>
	</div>
</main>
<?php
get_footer();
