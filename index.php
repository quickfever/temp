<?php
/**
 * Main fallback index template.
 *
 * @package Mimrot_Wallpapers
 */

get_header();
?>
<main>
	<div class="bar">
		<h1><?php esc_html_e( 'Latest wallpapers', 'mimrot-wallpapers' ); ?></h1>
	</div>
	<div class="grid">
		<?php
		if ( have_posts() ) :
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/wallpaper-card' );
			endwhile;
		else :
			echo '<p class="empty">' . esc_html__( 'No wallpapers found.', 'mimrot-wallpapers' ) . '</p>';
		endif;
		?>
	</div>
	<div class="pagination-wrap">
		<?php the_posts_pagination(); ?>
	</div>
</main>
<?php
get_footer();
