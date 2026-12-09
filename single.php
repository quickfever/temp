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
		$file_meta  = $first_img && ! empty( $first_img['meta_label'] ) ? $first_img['meta_label'] : '';
		$bg_art     = $full_url ? 'url(' . esc_url( $full_url ) . ')' : mimrot_fallback_gradient( $post_id );
		$dl_ext     = $full_url ? pathinfo( (string) wp_parse_url( $full_url, PHP_URL_PATH ), PATHINFO_EXTENSION ) : '';
		$dl_name    = sanitize_title( get_the_title() ) . '.' . ( $dl_ext ? strtolower( $dl_ext ) : 'jpg' );
		$saves      = mimrot_get_saves_count( $post_id );
		$downloads  = mimrot_get_downloads_count( $post_id );
		$first_col  = ! empty( $colors ) ? $colors[0] : '#ff6a1a';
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
					<?php if ( $full_url ) : ?>
						<button type="button" data-action="fullscreen" id="fsBtn" aria-label="<?php esc_attr_e( 'Full screen preview', 'mimrot-wallpapers' ); ?>">
							&#x26F6; <?php esc_html_e( 'Preview', 'mimrot-wallpapers' ); ?>
						</button>
					<?php endif; ?>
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
								data-meta="<?php echo esc_attr( $g_img['meta_label'] ); ?>"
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
						echo '<p>' . esc_html__( 'A free HD and 4K wallpaper ready for your phone or computer. Download and set it as your background.', 'mimrot-wallpapers' ) . '</p>';
					}
					?>
				</div>

				<div class="box">
					<div class="file-meta-row">
						<span id="fileMeta" class="file-meta"><?php echo esc_html( $file_meta ? $file_meta : __( 'Original quality', 'mimrot-wallpapers' ) ); ?></span>
						<span class="file-counts">
							<span data-save-count="<?php echo esc_attr( $post_id ); ?>"><?php echo esc_html( (string) $saves ); ?></span> <?php esc_html_e( 'saves', 'mimrot-wallpapers' ); ?>
							&middot;
							<span id="dlCount" data-dl-count="<?php echo esc_attr( $post_id ); ?>"><?php echo esc_html( (string) $downloads ); ?></span> <?php esc_html_e( 'downloads', 'mimrot-wallpapers' ); ?>
						</span>
					</div>
					<?php if ( $full_url ) : ?>
						<a
							class="cta dl"
							id="dl"
							href="<?php echo esc_url( $full_url ); ?>"
							download="<?php echo esc_attr( $dl_name ); ?>"
							data-post-id="<?php echo esc_attr( $post_id ); ?>"
						>
							<?php esc_html_e( 'Download wallpaper', 'mimrot-wallpapers' ); ?>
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
					<a
						class="color-find-link"
						id="colorSearchLink"
						href="<?php echo esc_url( add_query_arg( 'color', $first_col, home_url( '/' ) ) . '#browse' ); ?>"
					>
						<span class="color-swatch-mini" id="colorSearchDot" style="background:<?php echo esc_attr( $first_col ); ?>"></span>
						<span id="colorSearchText"><?php echo esc_html( sprintf( __( 'Find wallpapers with %s', 'mimrot-wallpapers' ), $first_col ) ); ?></span> &rarr;
					</a>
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

		<?php if ( $full_url ) : ?>
			<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Full screen wallpaper preview', 'mimrot-wallpapers' ); ?>" hidden>
				<div class="lightbox-bar">
					<span id="lightboxMeta" class="file-meta"><?php echo esc_html( $file_meta ); ?></span>
					<div class="lightbox-actions">
						<a
							class="cta lightbox-dl"
							id="lightboxDl"
							href="<?php echo esc_url( $full_url ); ?>"
							download="<?php echo esc_attr( $dl_name ); ?>"
							data-post-id="<?php echo esc_attr( $post_id ); ?>"
						>
							<?php esc_html_e( 'Download', 'mimrot-wallpapers' ); ?>
						</a>
						<button type="button" class="lightbox-close" id="lightboxClose" aria-label="<?php esc_attr_e( 'Close preview', 'mimrot-wallpapers' ); ?>">&times;</button>
					</div>
				</div>
				<img id="lightboxImg" src="<?php echo esc_url( $full_url ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" />
			</div>
		<?php endif; ?>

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
							data-meta="<?php echo esc_attr( $g_img['meta_label'] ); ?>"
						>
							<div class="art">
								<img src="<?php echo esc_url( $g_img['thumb'] ); ?>" alt="<?php echo esc_attr( $g_img['alt'] ); ?>" loading="lazy" />
							</div>
							<div class="info">
								<div>
									<h3><?php echo esc_html( $g_img['alt'] ); ?></h3>
									<small><?php echo esc_html( $g_img['meta_label'] ? $g_img['meta_label'] : __( 'Click to preview', 'mimrot-wallpapers' ) ); ?></small>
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
