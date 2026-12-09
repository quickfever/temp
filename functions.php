<?php
/**
 * Mimrot Wallpapers theme functions and definitions.
 *
 * @package Mimrot_Wallpapers
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MIMROT_THEME_VERSION', '1.0.0' );

/**
 * Set up theme defaults and register WordPress features.
 */
function mimrot_setup() {
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 40,
			'width'       => 160,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);

	register_nav_menus(
		array(
			'primary' => __( 'Primary Menu', 'mimrot-wallpapers' ),
			'footer'  => __( 'Footer Menu', 'mimrot-wallpapers' ),
		)
	);

	add_image_size( 'mimrot-card', 600, 900, false );
	add_image_size( 'mimrot-deck', 500, 888, true );
}
add_action( 'after_setup_theme', 'mimrot_setup' );

/**
 * Enqueue Google Fonts, stylesheet, and interactive theme script.
 */
function mimrot_scripts() {
	wp_enqueue_style(
		'mimrot-fonts',
		'https://fonts.googleapis.com/css2?family=Syne:wght@600;800&family=DM+Mono:wght@400;500&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'mimrot-style',
		get_stylesheet_uri(),
		array( 'mimrot-fonts' ),
		MIMROT_THEME_VERSION
	);

	wp_enqueue_script(
		'mimrot-script',
		get_template_directory_uri() . '/assets/js/theme.js',
		array(),
		MIMROT_THEME_VERSION,
		true
	);

	wp_localize_script(
		'mimrot-script',
		'mimrotData',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'mimrot_filter_nonce' ),
			'homeUrl' => home_url( '/' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'mimrot_scripts' );

/**
 * Theme Customizer options.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 */
function mimrot_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'mimrot_options',
		array(
			'title'    => __( 'Mimrot Options', 'mimrot-wallpapers' ),
			'priority' => 30,
		)
	);

	$fields = array(
		'mimrot_hero_line1'    => array( 'Hero Line 1', 'Your screen,' ),
		'mimrot_hero_accent'   => array( 'Hero Accent Line', 'reimagined.' ),
		'mimrot_hero_subtitle' => array( 'Hero Subtitle', 'Free HD and 4K wallpapers for your phone and computer. Fresh collections added every week.' ),
		'mimrot_hero_cta'      => array( 'Hero CTA Label', 'Browse wallpapers' ),
		'mimrot_news_heading'  => array( 'Newsletter Heading', 'New wallpapers in your inbox' ),
		'mimrot_footer_right'  => array( 'Footer Right Text', 'Contact us to publish your wallpaper.' ),
	);

	foreach ( $fields as $key => $cfg ) {
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $cfg[1],
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			$key,
			array(
				'label'   => $cfg[0],
				'section' => 'mimrot_options',
				'type'    => 'text',
			)
		);
	}
}
add_action( 'customize_register', 'mimrot_customize_register' );

/**
 * Register Wallpaper Details meta box for custom color swatches & download sizes.
 */
function mimrot_add_meta_box() {
	add_meta_box(
		'mimrot_wallpaper_details',
		__( 'Wallpaper Details', 'mimrot-wallpapers' ),
		'mimrot_render_meta_box',
		'post',
		'side'
	);
}
add_action( 'add_meta_boxes', 'mimrot_add_meta_box' );

function mimrot_render_meta_box( $post ) {
	wp_nonce_field( 'mimrot_save_meta', 'mimrot_meta_nonce' );
	$colors = get_post_meta( $post->ID, '_mimrot_colors', true );
	$saves  = get_post_meta( $post->ID, '_mimrot_saves', true );
	?>
	<p>
		<label for="mimrot_colors"><strong><?php esc_html_e( 'Palette Colors (comma-separated)', 'mimrot-wallpapers' ); ?></strong></label><br />
		<input type="text" id="mimrot_colors" name="mimrot_colors" value="<?php echo esc_attr( $colors ); ?>" placeholder="#ff6a1a, #ff2e7e, #7a5cff, #17151c" style="width:100%;" />
	</p>
	<p>
		<label for="mimrot_saves"><strong><?php esc_html_e( 'Base Saves Count', 'mimrot-wallpapers' ); ?></strong></label><br />
		<input type="number" id="mimrot_saves" name="mimrot_saves" value="<?php echo esc_attr( $saves ? $saves : 120 ); ?>" min="0" style="width:100%;" />
	</p>
	<?php
}

function mimrot_save_meta_box( $post_id ) {
	if ( ! isset( $_POST['mimrot_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mimrot_meta_nonce'] ) ), 'mimrot_save_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( isset( $_POST['mimrot_colors'] ) ) {
		update_post_meta( $post_id, '_mimrot_colors', sanitize_text_field( wp_unslash( $_POST['mimrot_colors'] ) ) );
	}
	if ( isset( $_POST['mimrot_saves'] ) ) {
		update_post_meta( $post_id, '_mimrot_saves', absint( $_POST['mimrot_saves'] ) );
	}
}
add_action( 'save_post_post', 'mimrot_save_meta_box' );

/**
 * Get wallpaper palette colors (custom meta or deterministic fallback).
 */
function mimrot_get_colors( $post_id ) {
	$raw = trim( (string) get_post_meta( $post_id, '_mimrot_colors', true ) );
	if ( $raw !== '' ) {
		$parts = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
		if ( ! empty( $parts ) ) {
			return array_slice( $parts, 0, 4 );
		}
	}
	$h  = ( $post_id * 47 + 12 ) % 360;
	$h2 = ( $h + 40 + ( $post_id * 9 ) ) % 360;
	$h3 = ( $h + 190 ) % 360;
	return array(
		sprintf( 'hsl(%d 80%% 55%%)', $h ),
		sprintf( 'hsl(%d 85%% 45%%)', $h2 ),
		sprintf( 'hsl(%d 70%% 25%%)', $h3 ),
		sprintf( 'hsl(%d 30%% 10%%)', $h ),
	);
}

/**
 * Get deterministic CSS gradient fallback when a post has no featured image.
 */
function mimrot_fallback_gradient( $post_id ) {
	$c = mimrot_get_colors( $post_id );
	return sprintf(
		'radial-gradient(circle at 25%% 20%%, %1$s, transparent 55%%), radial-gradient(circle at 80%% 75%%, %2$s, transparent 55%%), %3$s',
		$c[0],
		isset( $c[1] ) ? $c[1] : $c[0],
		isset( $c[3] ) ? $c[3] : '#17151c'
	);
}

/**
 * Collect all unique wallpaper images for a post (Featured Image + Gutenberg Gallery/Image blocks + Classic Galleries + Attachments).
 *
 * @param int $post_id Post ID.
 * @return array<int, array<string, string>>
 */
function mimrot_get_post_gallery_images( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return array();
	}

	$ids  = array();
	$urls = array();

	$thumb_id = get_post_thumbnail_id( $post_id );
	if ( $thumb_id ) {
		$ids[] = (int) $thumb_id;
	}

	// Parse Gutenberg blocks (core/gallery and core/image).
	if ( function_exists( 'parse_blocks' ) && ! empty( $post->post_content ) ) {
		$stack = parse_blocks( $post->post_content );
		while ( ! empty( $stack ) ) {
			$block = array_shift( $stack );
			if ( ! empty( $block['innerBlocks'] ) ) {
				foreach ( $block['innerBlocks'] as $inner ) {
					$stack[] = $inner;
				}
			}
			$name  = isset( $block['blockName'] ) ? $block['blockName'] : '';
			$attrs = isset( $block['attrs'] ) ? $block['attrs'] : array();

			if ( 'core/image' === $name ) {
				if ( ! empty( $attrs['id'] ) ) {
					$ids[] = (int) $attrs['id'];
				} elseif ( ! empty( $block['innerHTML'] ) && preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $block['innerHTML'], $m ) ) {
					$urls[] = esc_url_raw( $m[1] );
				}
			} elseif ( 'core/gallery' === $name && ! empty( $attrs['ids'] ) && is_array( $attrs['ids'] ) ) {
				foreach ( $attrs['ids'] as $gid ) {
					$ids[] = (int) $gid;
				}
			}
		}
	}

	// Classic [gallery] shortcodes.
	if ( function_exists( 'get_post_galleries' ) ) {
		$galleries = get_post_galleries( $post_id, false );
		foreach ( $galleries as $gal ) {
			if ( ! empty( $gal['ids'] ) ) {
				foreach ( explode( ',', $gal['ids'] ) as $gid ) {
					if ( absint( $gid ) > 0 ) {
						$ids[] = absint( $gid );
					}
				}
			} elseif ( ! empty( $gal['src'] ) && is_array( $gal['src'] ) ) {
				foreach ( $gal['src'] as $src ) {
					$urls[] = esc_url_raw( $src );
				}
			}
		}
	}

	// Attached images fallback.
	$attached = get_attached_media( 'image', $post_id );
	foreach ( $attached as $att ) {
		$ids[] = (int) $att->ID;
	}

	// Fallback regex for raw <img> tags in classic HTML content.
	if ( ! empty( $post->post_content ) && preg_match_all( '/<img[^>]+src=["\']([^"\']+)["\']/i', $post->post_content, $matches ) ) {
		foreach ( $matches[1] as $src ) {
			$urls[] = esc_url_raw( $src );
		}
	}

	$items     = array();
	$seen_urls = array();
	$ids       = array_values( array_unique( array_filter( $ids ) ) );

	foreach ( $ids as $att_id ) {
		$full = wp_get_attachment_image_url( $att_id, 'full' );
		if ( ! $full || isset( $seen_urls[ $full ] ) ) {
			continue;
		}
		$seen_urls[ $full ] = true;
		$large              = wp_get_attachment_image_url( $att_id, 'large' );
		$med                = wp_get_attachment_image_url( $att_id, 'medium_large' );
		$thumb              = wp_get_attachment_image_url( $att_id, 'mimrot-card' );
		$alt                = get_post_meta( $att_id, '_wp_attachment_image_alt', true );
		$title              = get_the_title( $att_id );

		$items[] = array(
			'full'  => $full,
			'large' => $large ? $large : $full,
			'med'   => $med ? $med : $full,
			'thumb' => $thumb ? $thumb : $full,
			'alt'   => $alt ? $alt : ( $title ? $title : get_the_title( $post_id ) ),
		);
	}

	foreach ( array_unique( array_filter( $urls ) ) as $raw_url ) {
		if ( isset( $seen_urls[ $raw_url ] ) ) {
			continue;
		}
		$seen_urls[ $raw_url ] = true;
		$items[]               = array(
			'full'  => $raw_url,
			'large' => $raw_url,
			'med'   => $raw_url,
			'thumb' => $raw_url,
			'alt'   => get_the_title( $post_id ),
		);
	}

	return $items;
}

/**
 * AJAX category + search filter for the masonry grid.
 */
function mimrot_ajax_filter() {
	check_ajax_referer( 'mimrot_filter_nonce', 'nonce' );

	$cat_slug = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : 'all';
	$search   = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';

	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 24,
		'ignore_sticky_posts' => true,
	);
	if ( $cat_slug && 'all' !== $cat_slug ) {
		$args['category_name'] = $cat_slug;
	}
	if ( $search !== '' ) {
		$args['s'] = $search;
	}

	$query = new WP_Query( $args );
	ob_start();
	if ( $query->have_posts() ) {
		while ( $query->have_posts() ) {
			$query->the_post();
			get_template_part( 'template-parts/wallpaper-card' );
		}
	} else {
		echo '<p class="empty">' . esc_html__( 'No wallpapers match. Try another word or category.', 'mimrot-wallpapers' ) . '</p>';
	}
	$html = ob_get_clean();
	wp_reset_postdata();

	wp_send_json_success( array( 'html' => $html ) );
}
add_action( 'wp_ajax_mimrot_filter', 'mimrot_ajax_filter' );
add_action( 'wp_ajax_nopriv_mimrot_filter', 'mimrot_ajax_filter' );
