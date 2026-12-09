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
	$colors    = get_post_meta( $post->ID, '_mimrot_colors', true );
	$saves     = get_post_meta( $post->ID, '_mimrot_saves', true );
	$downloads = (int) get_post_meta( $post->ID, '_mimrot_downloads', true );
	?>
	<p>
		<label for="mimrot_colors"><strong><?php esc_html_e( 'Palette Colors (comma-separated)', 'mimrot-wallpapers' ); ?></strong></label><br />
		<input type="text" id="mimrot_colors" name="mimrot_colors" value="<?php echo esc_attr( $colors ); ?>" placeholder="#ff6a1a, #ff2e7e, #7a5cff, #17151c" style="width:100%;" />
	</p>
	<p>
		<label for="mimrot_saves"><strong><?php esc_html_e( 'Saves Count', 'mimrot-wallpapers' ); ?></strong></label><br />
		<input type="number" id="mimrot_saves" name="mimrot_saves" value="<?php echo esc_attr( '' !== $saves ? $saves : 120 ); ?>" min="0" style="width:100%;" />
	</p>
	<p>
		<label for="mimrot_downloads"><strong><?php esc_html_e( 'Downloads Count', 'mimrot-wallpapers' ); ?></strong></label><br />
		<input type="number" id="mimrot_downloads" name="mimrot_downloads" value="<?php echo esc_attr( $downloads ); ?>" min="0" style="width:100%;" />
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
	if ( isset( $_POST['mimrot_downloads'] ) ) {
		update_post_meta( $post_id, '_mimrot_downloads', absint( $_POST['mimrot_downloads'] ) );
	}
}
add_action( 'save_post_post', 'mimrot_save_meta_box' );

/**
 * Get normalized saves count for a wallpaper post.
 */
function mimrot_get_saves_count( $post_id ) {
	$raw = get_post_meta( $post_id, '_mimrot_saves', true );
	if ( '' !== $raw && is_numeric( $raw ) ) {
		return max( 0, (int) $raw );
	}
	return 120 + ( $post_id % 16 ) * 37;
}

/**
 * Get downloads count for a wallpaper post.
 */
function mimrot_get_downloads_count( $post_id ) {
	return max( 0, (int) get_post_meta( $post_id, '_mimrot_downloads', true ) );
}

/**
 * Return up to $limit post IDs for the hero 3D deck, preferring sticky posts without ever exceeding $limit.
 */
function mimrot_get_hero_deck_ids( $limit = 3 ) {
	$ids    = array();
	$sticky = get_option( 'sticky_posts', array() );

	if ( is_array( $sticky ) && ! empty( $sticky ) ) {
		$sticky_ids = array_values( array_filter( array_map( 'absint', $sticky ) ) );
		if ( ! empty( $sticky_ids ) ) {
			$sticky_posts = get_posts(
				array(
					'post_type'           => 'post',
					'post_status'         => 'publish',
					'post__in'            => $sticky_ids,
					'posts_per_page'      => $limit,
					'orderby'             => 'date',
					'order'               => 'DESC',
					'fields'              => 'ids',
					'ignore_sticky_posts' => true,
				)
			);
			$ids = array_merge( $ids, $sticky_posts );
		}
	}

	if ( count( $ids ) < $limit ) {
		$needed = $limit - count( $ids );
		$recent = get_posts(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => $needed,
				'post__not_in'        => $ids,
				'fields'              => 'ids',
				'ignore_sticky_posts' => true,
			)
		);
		$ids = array_merge( $ids, $recent );
	}

	return array_slice( array_values( array_unique( $ids ) ), 0, $limit );
}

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
 * Convert a CSS hex or hsl() color string into an [r, g, b] array (0-255).
 */
function mimrot_parse_color_rgb( $color ) {
	$color = trim( strtolower( (string) $color ) );
	if ( preg_match( '/^#?([a-f0-9]{3}|[a-f0-9]{6})$/', $color, $m ) ) {
		$hex = $m[1];
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		return array(
			hexdec( substr( $hex, 0, 2 ) ),
			hexdec( substr( $hex, 2, 2 ) ),
			hexdec( substr( $hex, 4, 2 ) ),
		);
	}
	if ( preg_match( '/hsl\(\s*(\d+(?:\.\d+)?)[,\s]+(\d+(?:\.\d+)?)%[,\s]+(\d+(?:\.\d+)?)%\s*\)/', $color, $m ) ) {
		$h = fmod( (float) $m[1], 360.0 ) / 360.0;
		$s = max( 0.0, min( 1.0, (float) $m[2] / 100.0 ) );
		$l = max( 0.0, min( 1.0, (float) $m[3] / 100.0 ) );
		if ( 0.0 === $s ) {
			$v = (int) round( $l * 255 );
			return array( $v, $v, $v );
		}
		$q    = $l < 0.5 ? $l * ( 1 + $s ) : $l + $s - $l * $s;
		$p    = 2 * $l - $q;
		$conv = function ( $t ) use ( $p, $q ) {
			if ( $t < 0 ) {
				$t += 1;
			}
			if ( $t > 1 ) {
				$t -= 1;
			}
			if ( $t < 1 / 6 ) {
				return $p + ( $q - $p ) * 6 * $t;
			}
			if ( $t < 1 / 2 ) {
				return $q;
			}
			if ( $t < 2 / 3 ) {
				return $p + ( $q - $p ) * ( 2 / 3 - $t ) * 6;
			}
			return $p;
		};
		return array(
			(int) round( $conv( $h + 1 / 3 ) * 255 ),
			(int) round( $conv( $h ) * 255 ),
			(int) round( $conv( $h - 1 / 3 ) * 255 ),
		);
	}
	return null;
}

/**
 * Compute minimum RGB Euclidean distance between a target hex color and a post's palette.
 */
function mimrot_post_color_distance( $post_id, $target_rgb ) {
	$colors   = mimrot_get_colors( $post_id );
	$min_dist = 9999.0;

	foreach ( $colors as $c ) {
		$rgb = mimrot_parse_color_rgb( $c );
		if ( ! $rgb ) {
			continue;
		}
		$dr   = $rgb[0] - $target_rgb[0];
		$dg   = $rgb[1] - $target_rgb[1];
		$db   = $rgb[2] - $target_rgb[2];
		$dist = sqrt( $dr * $dr + $dg * $dg + $db * $db );
		if ( $dist < $min_dist ) {
			$min_dist = $dist;
		}
	}
	return $min_dist;
}

/**
 * Curated quick color filter presets for the browse bar.
 */
function mimrot_get_color_presets() {
	return array(
		array( 'hex' => '#ff6a1a', 'label' => __( 'Orange', 'mimrot-wallpapers' ) ),
		array( 'hex' => '#ff2e7e', 'label' => __( 'Pink', 'mimrot-wallpapers' ) ),
		array( 'hex' => '#7a5cff', 'label' => __( 'Violet', 'mimrot-wallpapers' ) ),
		array( 'hex' => '#38d9a9', 'label' => __( 'Teal', 'mimrot-wallpapers' ) ),
		array( 'hex' => '#4dabf7', 'label' => __( 'Blue', 'mimrot-wallpapers' ) ),
		array( 'hex' => '#0b0a0e', 'label' => __( 'AMOLED Dark', 'mimrot-wallpapers' ) ),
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
 * Build a human-readable file metadata string (dimensions, format, file size) for an attachment.
 */
function mimrot_get_attachment_file_details( $att_id, $full_url ) {
	$width    = 0;
	$height   = 0;
	$filesize = '';
	$ext      = '';

	if ( $att_id > 0 ) {
		$meta = wp_get_attachment_metadata( $att_id );
		if ( is_array( $meta ) ) {
			$width  = ! empty( $meta['width'] ) ? (int) $meta['width'] : 0;
			$height = ! empty( $meta['height'] ) ? (int) $meta['height'] : 0;
		}
		$file_path = get_attached_file( $att_id );
		if ( $file_path && file_exists( $file_path ) ) {
			$bytes = filesize( $file_path );
			if ( false !== $bytes && $bytes > 0 ) {
				$filesize = size_format( $bytes, 1 );
			}
			$ext = strtoupper( (string) pathinfo( $file_path, PATHINFO_EXTENSION ) );
		}
	}

	if ( '' === $ext && $full_url ) {
		$path_ext = pathinfo( (string) wp_parse_url( $full_url, PHP_URL_PATH ), PATHINFO_EXTENSION );
		$ext      = $path_ext ? strtoupper( $path_ext ) : '';
	}

	$dimensions = ( $width > 0 && $height > 0 ) ? sprintf( '%d × %d', $width, $height ) : '';
	$parts      = array_filter( array( $dimensions, $ext, $filesize ) );

	return array(
		'width'      => $width,
		'height'     => $height,
		'dimensions' => $dimensions,
		'filesize'   => $filesize,
		'ext'        => $ext,
		'label'      => implode( ' · ', $parts ),
	);
}

/**
 * Collect all unique wallpaper images for a post (Featured Image + Gutenberg Gallery/Image blocks + Classic Galleries + Attachments).
 *
 * @param int $post_id Post ID.
 * @return array<int, array<string, mixed>>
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
		$details            = mimrot_get_attachment_file_details( $att_id, $full );

		$items[] = array(
			'full'       => $full,
			'large'      => $large ? $large : $full,
			'med'        => $med ? $med : $full,
			'thumb'      => $thumb ? $thumb : $full,
			'alt'        => $alt ? $alt : ( $title ? $title : get_the_title( $post_id ) ),
			'width'      => $details['width'],
			'height'     => $details['height'],
			'dimensions' => $details['dimensions'],
			'filesize'   => $details['filesize'],
			'ext'        => $details['ext'],
			'meta_label' => $details['label'],
		);
	}

	foreach ( array_unique( array_filter( $urls ) ) as $raw_url ) {
		if ( isset( $seen_urls[ $raw_url ] ) ) {
			continue;
		}
		$seen_urls[ $raw_url ] = true;
		$details               = mimrot_get_attachment_file_details( 0, $raw_url );
		$items[]               = array(
			'full'       => $raw_url,
			'large'      => $raw_url,
			'med'        => $raw_url,
			'thumb'      => $raw_url,
			'alt'        => get_the_title( $post_id ),
			'width'      => 0,
			'height'     => 0,
			'dimensions' => '',
			'filesize'   => '',
			'ext'        => $details['ext'],
			'meta_label' => $details['label'],
		);
	}

	return $items;
}

/**
 * Output OpenGraph & Twitter Card metadata for rich social previews.
 */
function mimrot_social_meta_tags() {
	$site_name = get_bloginfo( 'name' );
	$desc      = get_bloginfo( 'description' );
	$title     = wp_get_document_title();
	$url       = home_url( '/' );
	$type      = 'website';
	$img_url   = '';
	$img_w     = 0;
	$img_h     = 0;

	if ( is_singular( 'post' ) ) {
		$post_id = get_queried_object_id();
		$title   = get_the_title( $post_id ) . ' — ' . $site_name;
		$url     = get_permalink( $post_id );
		$type    = 'article';
		$excerpt = get_the_excerpt( $post_id );
		if ( $excerpt ) {
			$desc = wp_strip_all_tags( $excerpt );
		}
		$gallery = mimrot_get_post_gallery_images( $post_id );
		if ( ! empty( $gallery ) ) {
			$img_url = $gallery[0]['full'];
			$img_w   = (int) $gallery[0]['width'];
			$img_h   = (int) $gallery[0]['height'];
		}
	} elseif ( is_archive() ) {
		$title = wp_strip_all_tags( get_the_archive_title() ) . ' — ' . $site_name;
		$url   = home_url( add_query_arg( array() ) );
	} else {
		$deck_ids = mimrot_get_hero_deck_ids( 1 );
		if ( ! empty( $deck_ids ) ) {
			$img_url = (string) get_the_post_thumbnail_url( $deck_ids[0], 'full' );
		}
	}

	echo '<meta name="description" content="' . esc_attr( $desc ) . '" />' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '" />' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $type ) . '" />' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '" />' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '" />' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '" />' . "\n";
	if ( $img_url ) {
		echo '<meta property="og:image" content="' . esc_url( $img_url ) . '" />' . "\n";
		if ( $img_w > 0 && $img_h > 0 ) {
			echo '<meta property="og:image:width" content="' . esc_attr( (string) $img_w ) . '" />' . "\n";
			echo '<meta property="og:image:height" content="' . esc_attr( (string) $img_h ) . '" />' . "\n";
		}
	}
	echo '<meta name="twitter:card" content="' . esc_attr( $img_url ? 'summary_large_image' : 'summary' ) . '" />' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '" />' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '" />' . "\n";
	if ( $img_url ) {
		echo '<meta name="twitter:image" content="' . esc_url( $img_url ) . '" />' . "\n";
	}
}
add_action( 'wp_head', 'mimrot_social_meta_tags', 5 );

/**
 * AJAX category + search + saved + color filter with Load More pagination.
 */
function mimrot_ajax_filter() {
	check_ajax_referer( 'mimrot_filter_nonce', 'nonce' );

	$cat_slug  = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : 'all';
	$search    = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
	$color     = isset( $_POST['color'] ) ? sanitize_text_field( wp_unslash( $_POST['color'] ) ) : '';
	$saved_raw = isset( $_POST['saved_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['saved_ids'] ) ) : '';
	$paged     = isset( $_POST['paged'] ) ? max( 1, absint( $_POST['paged'] ) ) : 1;
	$per_page  = isset( $_POST['per_page'] ) ? min( 24, max( 1, absint( $_POST['per_page'] ) ) ) : 8;

	// Saved favorites view.
	if ( '__saved' === $cat_slug ) {
		$saved_ids = array_values(
			array_unique(
				array_filter(
					array_map( 'absint', explode( ',', $saved_raw ) )
				)
			)
		);
		if ( empty( $saved_ids ) ) {
			wp_send_json_success(
				array(
					'html'     => '<p class="empty">' . esc_html__( 'No saved wallpapers yet. Tap ♥ on any wallpaper to save it here.', 'mimrot-wallpapers' ) . '</p>',
					'page'     => 1,
					'maxPages' => 1,
					'total'    => 0,
				)
			);
		}
		$args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'post__in'            => $saved_ids,
			'orderby'             => 'post__in',
			'posts_per_page'      => $per_page,
			'paged'               => $paged,
			'ignore_sticky_posts' => true,
		);
		if ( '' !== $search ) {
			$args['s'] = $search;
		}
	} else {
		$args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $per_page,
			'paged'               => $paged,
			'ignore_sticky_posts' => true,
		);
		if ( $cat_slug && 'all' !== $cat_slug ) {
			$args['category_name'] = $cat_slug;
		}
		if ( '' !== $search ) {
			$args['s'] = $search;
		}
	}

	// Color similarity filter.
	$target_rgb = $color ? mimrot_parse_color_rgb( $color ) : null;
	if ( $target_rgb ) {
		$pool_args                   = $args;
		$pool_args['posts_per_page'] = -1;
		$pool_args['paged']          = 1;
		$pool_args['fields']         = 'ids';
		$candidate_ids               = get_posts( $pool_args );

		$scored = array();
		foreach ( $candidate_ids as $cid ) {
			$dist = mimrot_post_color_distance( $cid, $target_rgb );
			if ( $dist <= 135.0 ) {
				$scored[ $cid ] = $dist;
			}
		}
		asort( $scored );
		$matched_ids = array_keys( $scored );
		$total       = count( $matched_ids );
		$max_pages   = max( 1, (int) ceil( $total / $per_page ) );
		$slice_ids   = array_slice( $matched_ids, ( $paged - 1 ) * $per_page, $per_page );

		if ( empty( $slice_ids ) ) {
			wp_send_json_success(
				array(
					'html'     => '<p class="empty">' . esc_html__( 'No wallpapers match that color yet. Try another swatch or clear the filter.', 'mimrot-wallpapers' ) . '</p>',
					'page'     => $paged,
					'maxPages' => $max_pages,
					'total'    => 0,
				)
			);
		}

		$query = new WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'post__in'            => $slice_ids,
				'orderby'             => 'post__in',
				'posts_per_page'      => count( $slice_ids ),
				'ignore_sticky_posts' => true,
			)
		);
		ob_start();
		while ( $query->have_posts() ) {
			$query->the_post();
			get_template_part( 'template-parts/wallpaper-card' );
		}
		$html = ob_get_clean();
		wp_reset_postdata();

		wp_send_json_success(
			array(
				'html'     => $html,
				'page'     => $paged,
				'maxPages' => $max_pages,
				'total'    => $total,
			)
		);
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

	wp_send_json_success(
		array(
			'html'     => $html,
			'page'     => $paged,
			'maxPages' => max( 1, (int) $query->max_num_pages ),
			'total'    => (int) $query->found_posts,
		)
	);
}
add_action( 'wp_ajax_mimrot_filter', 'mimrot_ajax_filter' );
add_action( 'wp_ajax_nopriv_mimrot_filter', 'mimrot_ajax_filter' );

/**
 * Persist wallpaper save/unsave counter via AJAX.
 */
function mimrot_ajax_toggle_save() {
	check_ajax_referer( 'mimrot_filter_nonce', 'nonce' );

	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	$delta   = isset( $_POST['delta'] ) ? (int) $_POST['delta'] : 0;
	if ( ! $post_id || 'post' !== get_post_type( $post_id ) ) {
		wp_send_json_error( array( 'message' => 'Invalid post' ), 400 );
	}

	$delta   = $delta >= 0 ? 1 : -1;
	$current = mimrot_get_saves_count( $post_id );
	$updated = max( 0, $current + $delta );
	update_post_meta( $post_id, '_mimrot_saves', $updated );

	wp_send_json_success(
		array(
			'postId' => $post_id,
			'saves'  => $updated,
		)
	);
}
add_action( 'wp_ajax_mimrot_toggle_save', 'mimrot_ajax_toggle_save' );
add_action( 'wp_ajax_nopriv_mimrot_toggle_save', 'mimrot_ajax_toggle_save' );

/**
 * Persist real wallpaper download counter via AJAX.
 */
function mimrot_ajax_track_download() {
	check_ajax_referer( 'mimrot_filter_nonce', 'nonce' );

	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	if ( ! $post_id || 'post' !== get_post_type( $post_id ) ) {
		wp_send_json_error( array( 'message' => 'Invalid post' ), 400 );
	}

	$updated = mimrot_get_downloads_count( $post_id ) + 1;
	update_post_meta( $post_id, '_mimrot_downloads', $updated );

	wp_send_json_success(
		array(
			'postId'    => $post_id,
			'downloads' => $updated,
		)
	);
}
add_action( 'wp_ajax_mimrot_track_download', 'mimrot_ajax_track_download' );
add_action( 'wp_ajax_nopriv_mimrot_track_download', 'mimrot_ajax_track_download' );

/**
 * Persist newsletter subscriber emails in WordPress options via AJAX.
 */
function mimrot_ajax_subscribe() {
	check_ajax_referer( 'mimrot_filter_nonce', 'nonce' );

	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	if ( ! is_email( $email ) ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'mimrot-wallpapers' ) ), 400 );
	}

	$subscribers = get_option( 'mimrot_newsletter_subscribers', array() );
	if ( ! is_array( $subscribers ) ) {
		$subscribers = array();
	}

	$key = strtolower( $email );
	if ( isset( $subscribers[ $key ] ) ) {
		wp_send_json_success(
			array(
				'already' => true,
				'message' => __( 'You are already subscribed.', 'mimrot-wallpapers' ),
			)
		);
	}

	$subscribers[ $key ] = array(
		'email'         => $email,
		'subscribed_at' => current_time( 'mysql', true ),
	);
	update_option( 'mimrot_newsletter_subscribers', $subscribers, false );

	wp_send_json_success(
		array(
			'already' => false,
			'message' => __( 'Subscribed! Watch your inbox for new wallpapers.', 'mimrot-wallpapers' ),
		)
	);
}
add_action( 'wp_ajax_mimrot_subscribe', 'mimrot_ajax_subscribe' );
add_action( 'wp_ajax_nopriv_mimrot_subscribe', 'mimrot_ajax_subscribe' );

/**
 * Register a simple Tools -> Mimrot Subscribers admin page so stored emails can be viewed/copied.
 */
function mimrot_register_subscribers_page() {
	add_management_page(
		__( 'Mimrot Subscribers', 'mimrot-wallpapers' ),
		__( 'Mimrot Subscribers', 'mimrot-wallpapers' ),
		'manage_options',
		'mimrot-subscribers',
		'mimrot_render_subscribers_page'
	);
}
add_action( 'admin_menu', 'mimrot_register_subscribers_page' );

function mimrot_render_subscribers_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$subscribers = get_option( 'mimrot_newsletter_subscribers', array() );
	if ( ! is_array( $subscribers ) ) {
		$subscribers = array();
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Mimrot Newsletter Subscribers', 'mimrot-wallpapers' ); ?> (<?php echo esc_html( (string) count( $subscribers ) ); ?>)</h1>
		<?php if ( empty( $subscribers ) ) : ?>
			<p><?php esc_html_e( 'No subscribers yet.', 'mimrot-wallpapers' ); ?></p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:720px;margin-top:16px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Email', 'mimrot-wallpapers' ); ?></th>
						<th><?php esc_html_e( 'Subscribed (UTC)', 'mimrot-wallpapers' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( array_reverse( $subscribers ) as $sub ) : ?>
						<tr>
							<td><?php echo esc_html( $sub['email'] ); ?></td>
							<td><?php echo esc_html( $sub['subscribed_at'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}

