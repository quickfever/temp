<?php
/**
 * Single wallpaper template with interactive 3D Phone/Desktop/Lock-screen mockup stage.
 *
 * @package Mimrot_Wallpapers
 */

get_header();
?>
<main>
	<?php
	while ( have_posts() ) :
		the_post();
		$post_id    = get_the_ID();
		$cats       = get_the_category( $post_id );
		$primary    = ! empty( $cats ) ? $cats[0] : null;
		$colors     = mimrot_get_colors( $post_id );
		$gallery    = mimrot_get_post_gallery_images( $post_id );
		$first_img  = ! empty( $gallery ) ? $gallery[0] : null;
		$full_url   = $first_img ? $first_img['full'] : '';
		$large_url  = $first_img ? $first_img['large'] : '';
		$med_url    = $first_img ? $first_img['med'] : '';
		$bg_art     = $full_url ? 'url(' . esc_url( $full_url ) . ')' : mimrot_fallback_gradient( $post_id );
		$dl_name    = sanitize_title( get_the_title() ) . '.jpg';
		?>
		<div class="crumb">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Wallpapers', 'mimrot-wallpapers' ); ?></a>
			<?php if ( $primary && 'wallpapers' !== strtolower( $primary->slug ) ) : ?>
				<span>/</span>
				<a href="<?php echo esc_url( get_category_link( $primary->term_id ) ); ?>"><?php echo esc_html( $primary->name ); ?></a>
			<?php endif; ?>
		</div>

		<article id="post-<?php the_ID(); ?>" <?php post_class( 'post' ); ?>>
			<div class="stage" id="stage" style="--bg-art:<?php echo esc_attr( $bg_art ); ?>">
				<div class="tools">
					<button type="button" data-d="full" class="on"><?php esc_html_e( 'Full', 'mimrot-wallpapers' ); ?></button>
					<button type="button" data-d="desk"><?php esc_html_e( 'Desktop', 'mimrot-wallpapers' ); ?></button>
					<button type="button" data-d="phone"><?php esc_html_e( 'Phone', 'mimrot-wallpapers' ); ?></button>
					<button type="button" data-d="clock" id="ck"><?php esc_html_e( 'Lock screen', 'mimrot-wallpapers' ); ?></button>
				</div>
				<div class="dev full off" id="dev">
					<?php if ( $full_url ) : ?>
						<img id="devImg" class="dev-full-img" src="<?php echo esc_url( $full_url ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" />
					<?php endif; ?>
					<div class="art" style="background-image:<?php echo esc_attr( $bg_art ); ?>;"></div>
					<div class="clock">9:41</div>
				</div>
				<?php if ( count( $gallery ) > 1 ) : ?>
					<div class="stage-thumbs" id="stageThumbs" aria-label="<?php esc_attr_e( 'Wallpapers in this post', 'mimrot-wallpapers' ); ?>">
						<?php foreach ( $gallery as $g_idx => $g_img ) : ?>
							<button
								type="button"
								class="stage-thumb<?php echo 0 === $g_idx ? ' is-active' : ''; ?>"
								data-gallery-idx="<?php echo esc_attr( $g_idx ); ?>"
								data-full="<?php echo esc_url( $g_img['full'] ); ?>"
								data-large="<?php echo esc_url( $g_img['large'] ); ?>"
								data-med="<?php echo esc_url( $g_img['med'] ); ?>"
								aria-label="<?php echo esc_attr( $g_img['alt'] ); ?>"
							>
								<img src="<?php echo esc_url( $g_img['thumb'] ); ?>" alt="<?php echo esc_attr( $g_img['alt'] ); ?>" loading="lazy" />
							</button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<div class="side">
				<?php if ( $primary ) : ?>
					<a class="chip on" href="<?php echo esc_url( get_category_link( $primary->term_id ) ); ?>" style="display:inline-block">
						<?php echo esc_html( $primary->name ); ?>
					</a>
				<?php endif; ?>

				<h1><?php the_title(); ?></h1>
				<div class="d">
					<?php
					if ( has_excerpt() ) {
						the_excerpt();
					} else {
						echo '<p>' . esc_html__( 'A free HD and 4K wallpaper ready for your phone or computer. Pick a size, download, and set it as your background.', 'mimrot-wallpapers' ) . '</p>';
					}
					?>
				</div>

				<div class="box">
					<h4><?php esc_html_e( 'Choose a size', 'mimrot-wallpapers' ); ?></h4>
					<div class="sizes" id="sizes">
						<button type="button" class="sz" data-device="phone" data-url="<?php echo esc_url( $med_url ? $med_url : $full_url ); ?>">
							<span><?php esc_html_e( 'Phone HD', 'mimrot-wallpapers' ); ?></span>
							<span>1080 &times; 1920</span>
						</button>
						<button type="button" class="sz" data-device="phone" data-url="<?php echo esc_url( $large_url ? $large_url : $full_url ); ?>">
							<span><?php esc_html_e( 'Phone QHD', 'mimrot-wallpapers' ); ?></span>
							<span>1440 &times; 3200</span>
						</button>
						<button type="button" class="sz on" data-device="desk" data-url="<?php echo esc_url( $full_url ); ?>">
							<span><?php esc_html_e( 'Desktop 4K', 'mimrot-wallpapers' ); ?></span>
							<span>3840 &times; 2160</span>
						</button>
					</div>

					<?php if ( $full_url ) : ?>
						<a class="cta dl" id="dl" href="<?php echo esc_url( $full_url ); ?>" download="<?php echo esc_attr( $dl_name ); ?>">
							<?php esc_html_e( 'Download 3840 × 2160', 'mimrot-wallpapers' ); ?>
						</a>
					<?php else : ?>
						<button class="cta dl" id="dl" type="button" disabled>
							<?php esc_html_e( 'No image attached', 'mimrot-wallpapers' ); ?>
						</button>
					<?php endif; ?>
				</div>

				<div class="box">
					<h4><?php esc_html_e( 'Colors in this wallpaper (tap to copy)', 'mimrot-wallpapers' ); ?></h4>
					<div class="pal" id="pal">
						<?php foreach ( $colors as $c ) : ?>
							<button type="button" class="sw" style="background:<?php echo esc_attr( $c ); ?>" data-c="<?php echo esc_attr( $c ); ?>">
								<?php echo esc_html( $c ); ?>
							</button>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="box">
					<?php
					$tags = get_the_tags();
					if ( $tags ) :
						?>
						<h4><?php esc_html_e( 'Tags', 'mimrot-wallpapers' ); ?></h4>
						<div class="tags">
							<?php foreach ( $tags as $tag ) : ?>
								<a href="<?php echo esc_url( get_tag_link( $tag->term_id ) ); ?>">#<?php echo esc_html( $tag->name ); ?></a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<div class="act">
						<button type="button" id="lk" data-like-single="<?php echo esc_attr( $post_id ); ?>">&#9825; <?php esc_html_e( 'Save', 'mimrot-wallpapers' ); ?></button>
						<button type="button" id="sh"><?php esc_html_e( 'Copy link', 'mimrot-wallpapers' ); ?></button>
					</div>
				</div>

				<div class="nav2">
					<span id="pvWrap"><?php previous_post_link( '%link', '&larr; ' . __( 'Previous', 'mimrot-wallpapers' ) ); ?></span>
					<span id="nxWrap"><?php next_post_link( '%link', __( 'Next', 'mimrot-wallpapers' ) . ' &rarr;' ); ?></span>
				</div>
			</div>
		</article>

		<?php if ( count( $gallery ) > 1 ) : ?>
			<section class="post-gallery" aria-label="<?php esc_attr_e( 'All wallpapers in this post', 'mimrot-wallpapers' ); ?>">
				<h2>
					<?php
					/* translators: %d: number of wallpapers */
					printf( esc_html__( 'All wallpapers in this post (%d)', 'mimrot-wallpapers' ), count( $gallery ) );
					?>
				</h2>
				<div class="grid" id="postGalleryGrid">
					<?php foreach ( $gallery as $g_idx => $g_img ) : ?>
						<button
							type="button"
							class="card gallery-card<?php echo 0 === $g_idx ? ' is-active' : ''; ?>"
							data-gallery-idx="<?php echo esc_attr( $g_idx ); ?>"
							data-full="<?php echo esc_url( $g_img['full'] ); ?>"
							data-large="<?php echo esc_url( $g_img['large'] ); ?>"
							data-med="<?php echo esc_url( $g_img['med'] ); ?>"
						>
							<div class="art">
								<img src="<?php echo esc_url( $g_img['thumb'] ); ?>" alt="<?php echo esc_attr( $g_img['alt'] ); ?>" loading="lazy" />
							</div>
							<div class="info">
								<div>
									<h3><?php echo esc_html( $g_img['alt'] ); ?></h3>
									<small><?php esc_html_e( 'Click to preview', 'mimrot-wallpapers' ); ?></small>
								</div>
							</div>
						</button>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<section class="rel">
			<h2><?php esc_html_e( 'More like this', 'mimrot-wallpapers' ); ?></h2>
			<div class="grid">
				<?php
				$rel_args = array(
					'post_type'           => 'post',
					'post_status'         => 'publish',
					'posts_per_page'      => 5,
					'post__not_in'        => array( $post_id ),
					'ignore_sticky_posts' => true,
				);
				if ( $primary ) {
					$rel_args['cat'] = $primary->term_id;
				}
				$rel_query = new WP_Query( $rel_args );
				while ( $rel_query->have_posts() ) :
					$rel_query->the_post();
					get_template_part( 'template-parts/wallpaper-card' );
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</section>
	<?php endwhile; ?>
</main>
<?php
get_footer();
