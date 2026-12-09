<?php
/**
 * Reusable masonry wallpaper card partial.
 *
 * @package Mimrot_Wallpapers
 */

$post_id = get_the_ID();
$cats    = get_the_category( $post_id );
$cat     = ! empty( $cats ) ? $cats[0]->name : __( 'Wallpaper', 'mimrot-wallpapers' );
$saves   = (int) get_post_meta( $post_id, '_mimrot_saves', true );
if ( $saves <= 0 ) {
	$saves = 120 + ( $post_id % 16 ) * 37;
}
$bg_grad = mimrot_fallback_gradient( $post_id );
?>
<a class="card" href="<?php the_permalink(); ?>" data-i="<?php echo esc_attr( $post_id ); ?>">
	<?php if ( has_post_thumbnail() ) : ?>
		<div class="art">
			<?php the_post_thumbnail( 'mimrot-card', array( 'loading' => 'lazy' ) ); ?>
		</div>
	<?php else : ?>
		<div class="art" style="background:<?php echo esc_attr( $bg_grad ); ?>;aspect-ratio:1/1.45;"></div>
	<?php endif; ?>
	<div class="info">
		<div>
			<h3><?php the_title(); ?></h3>
			<small><?php echo esc_html( $cat ); ?> &middot; <?php echo esc_html( $saves ); ?> <?php esc_html_e( 'saves', 'mimrot-wallpapers' ); ?></small>
		</div>
		<span class="like" data-like="<?php echo esc_attr( $post_id ); ?>" role="button" tabindex="0" aria-label="<?php esc_attr_e( 'Save', 'mimrot-wallpapers' ); ?>">&#9829;</span>
	</div>
</a>
