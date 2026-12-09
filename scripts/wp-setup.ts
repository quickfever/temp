import type { BlueprintV1Declaration } from '@wp-playground/blueprints';

const MU_PLUGIN_CODE = `<?php
/**
 * Plugin Name: Mimrot Local Proxy & Environment Helper
 * Description: Keeps iframe headers compatible with local preview environments.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Allow previewing the site and wp-admin inside an iframe.
remove_action( 'login_init', 'send_frame_options_header' );
remove_action( 'admin_init', 'send_frame_options_header' );
add_filter( 'wp_headers', function ( $headers ) {
	unset( $headers['X-Frame-Options'] );
	return $headers;
} );
`;

const SEED_WALLPAPERS_PHP = `<?php
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

// Remove default Hello World post if still present.
$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
if ( $hello ) {
	wp_delete_post( $hello->ID, true );
}

// Skip seeding if wallpapers already exist.
$existing = get_posts( array(
	'post_type'      => 'post',
	'post_status'    => 'publish',
	'posts_per_page' => 1,
	'meta_key'       => '_mimrot_seeded',
	'meta_value'     => '1',
) );
if ( ! empty( $existing ) ) {
	return;
}

function mimrot_hex_to_rgb( $hex ) {
	$hex = ltrim( $hex, '#' );
	if ( strlen( $hex ) === 3 ) {
		$hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
	}
	return array(
		hexdec( substr( $hex, 0, 2 ) ),
		hexdec( substr( $hex, 2, 2 ) ),
		hexdec( substr( $hex, 4, 2 ) ),
	);
}

function mimrot_generate_png_attachment( $slug, $title, $colors, $pattern, $variant_idx = 0 ) {
	if ( ! function_exists( 'imagecreatetruecolor' ) ) {
		return 0;
	}

	$upload_dir = wp_upload_dir();
	wp_mkdir_p( $upload_dir['path'] );

	$w = 900;
	$h = ( $variant_idx === 0 && ( crc32( $slug ) % 3 === 0 ) ) ? 1200 : 1440;

	$im = imagecreatetruecolor( $w, $h );
	imagealphablending( $im, true );
	imagesavealpha( $im, false );

	$c0 = mimrot_hex_to_rgb( $colors[0] );
	$c1 = mimrot_hex_to_rgb( $colors[1] );
	$c2 = mimrot_hex_to_rgb( $colors[2] );
	$c3 = mimrot_hex_to_rgb( $colors[3] );

	// Vertical gradient background from c3 -> c2 -> c3.
	$steps = 64;
	$band_h = (int) ceil( $h / $steps );
	for ( $i = 0; $i < $steps; $i++ ) {
		$t = $i / max( 1, $steps - 1 );
		$blend = sin( $t * M_PI ) * 0.75;
		$r = (int) round( $c3[0] * ( 1 - $blend ) + $c2[0] * $blend );
		$g = (int) round( $c3[1] * ( 1 - $blend ) + $c2[1] * $blend );
		$b = (int) round( $c3[2] * ( 1 - $blend ) + $c2[2] * $blend );
		$col = imagecolorallocate( $im, $r, $g, $b );
		imagefilledrectangle( $im, 0, $i * $band_h, $w, ( $i + 1 ) * $band_h, $col );
	}

	// Layered translucent glows.
	$seed = abs( crc32( $slug . '-' . $variant_idx ) );
	$cx1 = (int) ( $w * ( 0.22 + ( $seed % 35 ) / 100 ) );
	$cy1 = (int) ( $h * ( 0.20 + ( ( $seed >> 3 ) % 30 ) / 100 ) );
	$cx2 = (int) ( $w * ( 0.45 + ( ( $seed >> 5 ) % 40 ) / 100 ) );
	$cy2 = (int) ( $h * ( 0.55 + ( ( $seed >> 7 ) % 28 ) / 100 ) );

	for ( $k = 10; $k >= 1; $k-- ) {
		$alpha = min( 124, 92 + $k * 3 );
		$rad1 = (int) ( $w * 0.12 * $k );
		$rad2 = (int) ( $w * 0.11 * $k );
		$g1 = imagecolorallocatealpha( $im, $c0[0], $c0[1], $c0[2], $alpha );
		$g2 = imagecolorallocatealpha( $im, $c1[0], $c1[1], $c1[2], $alpha );
		imagefilledellipse( $im, $cx1, $cy1, $rad1, $rad1, $g1 );
		imagefilledellipse( $im, $cx2, $cy2, $rad2, $rad2, $g2 );
	}

	if ( 'ridges' === $pattern ) {
		$poly1 = array( 0, (int)($h*0.58), (int)($w*0.35), (int)($h*0.44), (int)($w*0.72), (int)($h*0.56), $w, (int)($h*0.48), $w, $h, 0, $h );
		$poly2 = array( 0, (int)($h*0.74), (int)($w*0.45), (int)($h*0.62), (int)($w*0.82), (int)($h*0.73), $w, (int)($h*0.68), $w, $h, 0, $h );
		$pcol1 = imagecolorallocatealpha( $im, $c2[0], $c2[1], $c2[2], 35 );
		$pcol2 = imagecolorallocatealpha( $im, $c3[0], $c3[1], $c3[2], 14 );
		imagefilledpolygon( $im, $poly1, $pcol1 );
		imagefilledpolygon( $im, $poly2, $pcol2 );
	} elseif ( 'eclipse' === $pattern ) {
		$er = (int) ( $w * 0.54 );
		$ring = imagecolorallocatealpha( $im, $c0[0], $c0[1], $c0[2], 32 );
		$core = imagecolorallocate( $im, $c3[0], $c3[1], $c3[2] );
		imagefilledellipse( $im, (int)($w*0.5), (int)($h*0.44), $er + 24, $er + 24, $ring );
		imagefilledellipse( $im, (int)($w*0.5), (int)($h*0.44), $er, $er, $core );
	} elseif ( 'prism' === $pattern ) {
		$tri1 = array( (int)($w*0.5), (int)($h*0.16), (int)($w*0.9), (int)($h*0.68), (int)($w*0.14), (int)($h*0.76) );
		$tri2 = array( (int)($w*0.12), (int)($h*0.34), (int)($w*0.82), (int)($h*0.28), (int)($w*0.52), (int)($h*0.86) );
		$tcol1 = imagecolorallocatealpha( $im, $c0[0], $c0[1], $c0[2], 62 );
		$tcol2 = imagecolorallocatealpha( $im, $c1[0], $c1[1], $c1[2], 68 );
		imagefilledpolygon( $im, $tri1, $tcol1 );
		imagefilledpolygon( $im, $tri2, $tcol2 );
	} elseif ( 'waves' === $pattern ) {
		for ( $b = 0; $b < 4; $b++ ) {
			$y0 = (int) ( $h * ( 0.25 + $b * 0.16 ) );
			$wcol = imagecolorallocatealpha( $im, $b % 2 === 0 ? $c0[0] : $c1[0], $b % 2 === 0 ? $c0[1] : $c1[1], $b % 2 === 0 ? $c0[2] : $c1[2], 74 );
			imagefilledellipse( $im, (int)($w * (0.25 + $b * 0.18)), $y0, (int)($w * 1.35), (int)($h * 0.22), $wcol );
		}
	}

	$filename = sanitize_file_name( $slug . ( $variant_idx > 0 ? '-v' . $variant_idx : '' ) . '.png' );
	$filepath = trailingslashit( $upload_dir['path'] ) . $filename;
	imagepng( $im, $filepath, 6 );
	imagedestroy( $im );

	$attachment = array(
		'guid'           => trailingslashit( $upload_dir['url'] ) . $filename,
		'post_mime_type' => 'image/png',
		'post_title'     => $title,
		'post_content'   => '',
		'post_status'    => 'inherit',
	);
	$att_id = wp_insert_attachment( $attachment, $filepath );
	if ( ! is_wp_error( $att_id ) && $att_id ) {
		$meta = wp_generate_attachment_metadata( $att_id, $filepath );
		wp_update_attachment_metadata( $att_id, $meta );
		update_post_meta( $att_id, '_wp_attachment_image_alt', $title );
		return (int) $att_id;
	}
	return 0;
}

$items = array(
	array(
		'slug'     => 'solar-flare',
		'title'    => 'Solar Flare',
		'excerpt'  => 'Molten tangerine light arcs cutting across obsidian space. Tuned for OLED lock screens and ultra-wide 4K monitors.',
		'cat'      => 'Abstract',
		'tags'     => array( 'oled', 'gradient', 'orange', '4k' ),
		'colors'   => array( '#ff6a1a', '#ff2e7e', '#7a5cff', '#120e18' ),
		'saves'    => 482,
		'pattern'  => 'orbs',
		'sticky'   => true,
		'variants' => array(
			array( 'Solar Flare — Ember Edition', array( '#ff8a2b', '#e63946', '#4a1c6f', '#0d0c10' ) ),
			array( 'Solar Flare — Violet Drift', array( '#ff4d8d', '#9b5de5', '#2ec4b6', '#100c1c' ) ),
		),
	),
	array(
		'slug'     => 'obsidian-dune',
		'title'    => 'Obsidian Dune',
		'excerpt'  => 'Sculpted twilight ridges washed in soft copper rim light. Designed to stay legible behind home-screen icons and widgets.',
		'cat'      => 'Dark',
		'tags'     => array( 'dark', 'amoled', 'ridges', 'minimal' ),
		'colors'   => array( '#d97742', '#523447', '#1e1928', '#0b0a0e' ),
		'saves'    => 396,
		'pattern'  => 'ridges',
		'sticky'   => true,
		'variants' => array(
			array( 'Obsidian Dune — Midnight Ridge', array( '#7b61ff', '#2c2541', '#15121d', '#09080c' ) ),
		),
	),
	array(
		'slug'     => 'cyber-bloom',
		'title'    => 'Cyber Bloom',
		'excerpt'  => 'Luminous magenta and electric cyan prisms refracting through frosted glass geometry in crisp 4K detail.',
		'cat'      => 'Neon',
		'tags'     => array( 'neon', 'prism', 'cyber', 'cyan' ),
		'colors'   => array( '#00f5d4', '#ff2e7e', '#5e2bff', '#0c0b16' ),
		'saves'    => 541,
		'pattern'  => 'prism',
		'sticky'   => true,
		'variants' => array(
			array( 'Cyber Bloom — Acid Lime', array( '#b5ff3b', '#00bbf9', '#3a0ca3', '#0b0c14' ) ),
		),
	),
	array(
		'slug'    => 'alpine-mist',
		'title'   => 'Alpine Mist',
		'excerpt' => 'Layered glacial peaks emerging from cobalt morning fog with subtle pale gold highlights along the horizon.',
		'cat'     => 'Nature',
		'tags'    => array( 'mountains', 'nature', 'mist', 'blue' ),
		'colors'  => array( '#74c0fc', '#3b5bdb', '#1b2845', '#0e1320' ),
		'saves'   => 318,
		'pattern' => 'ridges',
	),
	array(
		'slug'    => 'lunar-eclipse',
		'title'   => 'Lunar Eclipse',
		'excerpt' => 'A glowing amber corona orbiting a pure pitch-black sphere, crafted specifically for battery-saving OLED displays.',
		'cat'     => 'Dark',
		'tags'    => array( 'eclipse', 'space', 'oled', 'amber' ),
		'colors'  => array( '#ff922b', '#c92a2a', '#2b1a2f', '#070609' ),
		'saves'   => 629,
		'pattern' => 'eclipse',
	),
	array(
		'slug'    => 'velvet-aurora',
		'title'   => 'Velvet Aurora',
		'excerpt' => 'Flowing northern light ribbons in emerald and deep indigo cascading over a calm Arctic night sky.',
		'cat'     => 'Nature',
		'tags'    => array( 'aurora', 'night', 'emerald', 'sky' ),
		'colors'  => array( '#38d9a9', '#4c6ef5', '#1c2541', '#0a0e1a' ),
		'saves'   => 284,
		'pattern' => 'waves',
	),
	array(
		'slug'    => 'velour-silhouette',
		'title'   => 'Velour Silhouette',
		'excerpt' => 'Warm studio rim lighting framing an atmospheric portrait composition with soft filmic grain.',
		'cat'     => 'Portrait',
		'tags'    => array( 'portrait', 'studio', 'warm', 'editorial' ),
		'colors'  => array( '#ff8787', '#e8590c', '#3b1f3b', '#120d15' ),
		'saves'   => 247,
		'pattern' => 'eclipse',
	),
	array(
		'slug'    => 'plasma-wave',
		'title'   => 'Plasma Wave',
		'excerpt' => 'Sinusoidal liquid chrome folds illuminated by electric violet and sunset coral reflections.',
		'cat'     => 'Abstract',
		'tags'    => array( 'waves', 'liquid', 'violet', '3d' ),
		'colors'  => array( '#9775fa', '#ff6a1a', '#2b1e4a', '#0f0c18' ),
		'saves'   => 415,
		'pattern' => 'waves',
	),
	array(
		'slug'    => 'tokyo-pulse',
		'title'   => 'Tokyo Pulse',
		'excerpt' => 'Rain-slicked neon reflections echoing late-night Shinjuku signage in vivid crimson and ultraviolet.',
		'cat'     => 'Neon',
		'tags'    => array( 'neon', 'night', 'tokyo', 'ultraviolet' ),
		'colors'  => array( '#ff006e', '#8338ec', '#3a86ff', '#0b0914' ),
		'saves'   => 512,
		'pattern' => 'waves',
	),
	array(
		'slug'    => 'desert-mirage',
		'title'   => 'Desert Mirage',
		'excerpt' => 'Sun-baked terracotta curves meeting twilight violet shadows across an endless quiet expanse.',
		'cat'     => 'Nature',
		'tags'    => array( 'desert', 'sunset', 'terracotta', 'calm' ),
		'colors'  => array( '#f77f00', '#d62828', '#3c1642', '#140c18' ),
		'saves'   => 263,
		'pattern' => 'ridges',
	),
	array(
		'slug'    => 'indigo-profile',
		'title'   => 'Indigo Profile',
		'excerpt' => 'High-contrast duotone portrait geometry bathed in cobalt key light and gentle peach backglow.',
		'cat'     => 'Portrait',
		'tags'    => array( 'portrait', 'duotone', 'cobalt', 'modern' ),
		'colors'  => array( '#4dabf7', '#ffa94d', '#24204a', '#0e0d1a' ),
		'saves'   => 194,
		'pattern' => 'orbs',
	),
	array(
		'slug'    => 'carbon-prism',
		'title'   => 'Carbon Prism',
		'excerpt' => 'Matte graphite facets catching razor-thin spectral light edges for distraction-free desktop setups.',
		'cat'     => 'Dark',
		'tags'    => array( 'dark', 'geometric', 'desktop', 'graphite' ),
		'colors'  => array( '#adb5bd', '#ff6a1a', '#23202e', '#0a090d' ),
		'saves'   => 358,
		'pattern' => 'prism',
	),
);

$sticky_ids = array();

foreach ( $items as $item ) {
	$cat_term = term_exists( $item['cat'], 'category' );
	if ( ! $cat_term ) {
		$cat_term = wp_insert_term( $item['cat'], 'category' );
	}
	$cat_id = is_array( $cat_term ) ? (int) $cat_term['term_id'] : (int) $cat_term;

	$thumb_id = mimrot_generate_png_attachment(
		$item['slug'],
		$item['title'],
		$item['colors'],
		$item['pattern'],
		0
	);

	$gallery_ids = array();
	if ( ! empty( $item['variants'] ) ) {
		foreach ( $item['variants'] as $v_idx => $variant ) {
			$v_att_id = mimrot_generate_png_attachment(
				$item['slug'],
				$variant[0],
				$variant[1],
				$item['pattern'],
				$v_idx + 1
			);
			if ( $v_att_id ) {
				$gallery_ids[] = $v_att_id;
			}
		}
	}

	$content = '<p>' . esc_html( $item['excerpt'] ) . '</p>';
	if ( ! empty( $gallery_ids ) ) {
		$ids_json = wp_json_encode( $gallery_ids );
		$content .= '<!-- wp:gallery {"ids":' . $ids_json . '} --><figure class="wp-block-gallery"></figure><!-- /wp:gallery -->';
	}

	$post_id = wp_insert_post( array(
		'post_title'    => $item['title'],
		'post_name'     => $item['slug'],
		'post_excerpt'  => $item['excerpt'],
		'post_content'  => $content,
		'post_status'   => 'publish',
		'post_type'     => 'post',
		'post_category' => array( $cat_id ),
		'tags_input'    => $item['tags'],
	) );

	if ( ! is_wp_error( $post_id ) && $post_id ) {
		if ( $thumb_id ) {
			set_post_thumbnail( $post_id, $thumb_id );
		}
		update_post_meta( $post_id, '_mimrot_colors', implode( ', ', $item['colors'] ) );
		update_post_meta( $post_id, '_mimrot_saves', (int) $item['saves'] );
		update_post_meta( $post_id, '_mimrot_seeded', '1' );
	}
}

// Configure pretty permalinks and flush rewrite rules.
update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules( true );
`;

export function createWordPressBlueprint(): BlueprintV1Declaration {
  return {
    preferredVersions: {
      php: '8.3',
      wp: 'latest',
    },
    steps: [
      {
        step: 'setSiteOptions',
        options: {
          blogname: 'Mimrot',
          blogdescription: 'Free HD and 4K wallpapers for your phone and computer.',
        },
      },
      {
        step: 'mkdir',
        path: '/wordpress/wp-content/mu-plugins',
      },
      {
        step: 'writeFile',
        path: '/wordpress/wp-content/mu-plugins/mimrot-local-env.php',
        data: MU_PLUGIN_CODE,
      },
      {
        step: 'activateTheme',
        themeFolderName: 'mimrot-wallpapers',
      },
      {
        step: 'runPHP',
        code: SEED_WALLPAPERS_PHP,
      },
    ],
  };
}
