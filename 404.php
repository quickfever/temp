<?php
/**
 * 404 Not Found template.
 *
 * @package Mimrot_Wallpapers
 */

get_header();
?>
<main style="padding:80px 20px; text-align:center;">
	<h1 style="font-size:56px; margin-bottom:12px;">404</h1>
	<p style="color:var(--m); margin-bottom:24px;"><?php esc_html_e( 'That wallpaper or page could not be found.', 'mimrot-wallpapers' ); ?></p>
	<a class="cta" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to wallpapers', 'mimrot-wallpapers' ); ?></a>
</main>
<?php
get_footer();
