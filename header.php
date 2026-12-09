<?php
/**
 * Header template for Mimrot Wallpapers.
 *
 * @package Mimrot_Wallpapers
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="site-header">
	<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
		<i>&#9889;</i><?php echo esc_html( get_bloginfo( 'name' ) ); ?>
	</a>

	<nav class="site-nav" aria-label="<?php esc_attr_e( 'Primary Navigation', 'mimrot-wallpapers' ); ?>">
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'fallback_cb'    => function () {
					$wp_cat  = get_category_by_slug( 'wallpapers' );
					$exclude = $wp_cat ? (string) $wp_cat->term_id : '';
					echo '<ul>';
					echo '<li class="' . ( is_front_page() ? 'current-menu-item' : '' ) . '"><a href="' . esc_url( home_url( '/#browse' ) ) . '">' . esc_html__( 'Wallpapers', 'mimrot-wallpapers' ) . '</a></li>';
					wp_list_categories( array( 'title_li' => '', 'number' => 3, 'exclude' => $exclude ) );
					echo '</ul>';
				},
			)
		);
		?>
	</nav>

	<form class="search-form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<input
			class="search"
			id="q"
			type="search"
			name="s"
			value="<?php echo esc_attr( get_search_query() ); ?>"
			placeholder="<?php esc_attr_e( 'Search wallpapers', 'mimrot-wallpapers' ); ?>"
			aria-label="<?php esc_attr_e( 'Search wallpapers', 'mimrot-wallpapers' ); ?>"
		/>
	</form>

	<button
		type="button"
		class="menu-toggle"
		id="menuToggle"
		aria-expanded="false"
		aria-controls="mobileNav"
		aria-label="<?php esc_attr_e( 'Toggle navigation menu', 'mimrot-wallpapers' ); ?>"
	>
		<span></span>
		<span></span>
		<span></span>
	</button>
</header>

<nav class="mobile-nav" id="mobileNav" aria-label="<?php esc_attr_e( 'Mobile Navigation', 'mimrot-wallpapers' ); ?>" hidden>
	<?php
	wp_nav_menu(
		array(
			'theme_location' => 'primary',
			'container'      => false,
			'fallback_cb'    => function () {
				$wp_cat  = get_category_by_slug( 'wallpapers' );
				$exclude = $wp_cat ? (string) $wp_cat->term_id : '';
				echo '<ul>';
				echo '<li><a href="' . esc_url( home_url( '/#browse' ) ) . '">' . esc_html__( 'All Wallpapers', 'mimrot-wallpapers' ) . '</a></li>';
				echo '<li><a href="' . esc_url( home_url( '/?saved=1#browse' ) ) . '">&#9829; ' . esc_html__( 'Saved', 'mimrot-wallpapers' ) . '</a></li>';
				wp_list_categories( array( 'title_li' => '', 'number' => 6, 'exclude' => $exclude ) );
				echo '</ul>';
			},
		)
	);
	?>
</nav>
