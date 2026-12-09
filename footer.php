<?php
/**
 * Footer template for Mimrot Wallpapers.
 *
 * @package Mimrot_Wallpapers
 */
?>
<footer class="site-footer">
	<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?>. <?php esc_html_e( 'Wallpapers are for personal use.', 'mimrot-wallpapers' ); ?></span>
	<span><?php echo esc_html( get_theme_mod( 'mimrot_footer_right', __( 'Contact us to publish your wallpaper.', 'mimrot-wallpapers' ) ) ); ?></span>
</footer>

<div id="toast" role="status" aria-live="polite"></div>

<?php wp_footer(); ?>
</body>
</html>
