<?php
/**
 * Front page template replicating the Mimrot hero deck, masonry grid, and newsletter.
 *
 * @package Mimrot_Wallpapers
 */

get_header();

$published_count = (int) wp_count_posts( 'post' )->publish;
?>

<main>
	<section class="hero">
		<div>
			<h1>
				<?php echo esc_html( get_theme_mod( 'mimrot_hero_line1', __( 'Your screen,', 'mimrot-wallpapers' ) ) ); ?>
				<span><?php echo esc_html( get_theme_mod( 'mimrot_hero_accent', __( 'reimagined.', 'mimrot-wallpapers' ) ) ); ?></span>
			</h1>
			<p><?php echo esc_html( get_theme_mod( 'mimrot_hero_subtitle', __( 'Free HD and 4K wallpapers for your phone and computer. Fresh collections added every week.', 'mimrot-wallpapers' ) ) ); ?></p>
			<a class="cta" href="#browse"><?php echo esc_html( get_theme_mod( 'mimrot_hero_cta', __( 'Browse wallpapers', 'mimrot-wallpapers' ) ) ); ?></a>
			<div class="stats">
				<div><b id="n1" data-target="<?php echo esc_attr( max( $published_count, 1 ) ); ?>"><?php echo esc_html( $published_count ); ?></b><?php esc_html_e( 'wallpapers', 'mimrot-wallpapers' ); ?></div>
				<div><b>4K</b><?php esc_html_e( 'max quality', 'mimrot-wallpapers' ); ?></div>
				<div><b><?php esc_html_e( 'Free', 'mimrot-wallpapers' ); ?></b><?php esc_html_e( 'always', 'mimrot-wallpapers' ); ?></div>
			</div>
		</div>

		<div class="deck" id="deck" aria-label="<?php esc_attr_e( 'Featured wallpapers', 'mimrot-wallpapers' ); ?>">
			<?php
			$deck_ids = mimrot_get_hero_deck_ids( 3 );
			if ( ! empty( $deck_ids ) ) :
				$deck_query = new WP_Query(
					array(
						'post_type'           => 'post',
						'post_status'         => 'publish',
						'post__in'            => $deck_ids,
						'orderby'             => 'post__in',
						'posts_per_page'      => 3,
						'ignore_sticky_posts' => true,
					)
				);
				while ( $deck_query->have_posts() ) :
					$deck_query->the_post();
					$grad = mimrot_fallback_gradient( get_the_ID() );
					?>
					<a class="c" href="<?php the_permalink(); ?>" data-n="<?php echo esc_attr( get_the_title() ); ?>" style="background:<?php echo esc_attr( $grad ); ?>">
						<?php if ( has_post_thumbnail() ) : ?>
							<?php the_post_thumbnail( 'mimrot-deck' ); ?>
						<?php endif; ?>
					</a>
					<?php
				endwhile;
				wp_reset_postdata();
			endif;
			?>
			<span class="hint"><?php esc_html_e( 'Hover to fan out. Click to open.', 'mimrot-wallpapers' ); ?></span>
		</div>
	</section>

	<div class="bar" id="browse">
		<h2><?php esc_html_e( 'Latest wallpapers', 'mimrot-wallpapers' ); ?></h2>
		<div id="chips" class="chips-wrap">
			<button type="button" class="chip on" data-cat="all"><?php esc_html_e( 'All', 'mimrot-wallpapers' ); ?></button>
			<button type="button" class="chip chip-saved" data-cat="__saved" id="savedChip">
				&#9829; <?php esc_html_e( 'Saved', 'mimrot-wallpapers' ); ?><span id="savedChipCount"></span>
			</button>
			<?php
			$cats = get_categories( array( 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) );
			foreach ( $cats as $cat ) :
				?>
				<button type="button" class="chip" data-cat="<?php echo esc_attr( $cat->slug ); ?>">
					<?php echo esc_html( $cat->name ); ?>
				</button>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="color-bar" id="colorBar" aria-label="<?php esc_attr_e( 'Filter by color', 'mimrot-wallpapers' ); ?>">
		<span class="color-bar-label"><?php esc_html_e( 'Color:', 'mimrot-wallpapers' ); ?></span>
		<div class="color-dots" id="colorFilters">
			<?php foreach ( mimrot_get_color_presets() as $preset ) : ?>
				<button
					type="button"
					class="color-dot"
					data-color="<?php echo esc_attr( $preset['hex'] ); ?>"
					style="background:<?php echo esc_attr( $preset['hex'] ); ?>"
					title="<?php echo esc_attr( $preset['label'] ); ?>"
					aria-label="<?php echo esc_attr( sprintf( __( 'Filter by %s', 'mimrot-wallpapers' ), $preset['label'] ) ); ?>"
				></button>
			<?php endforeach; ?>
		</div>
		<button type="button" class="color-active-tag" id="colorClear" hidden>
			<span class="color-swatch-mini" id="colorClearDot"></span>
			<span id="colorClearLabel"></span> &times;
		</button>
	</div>

	<?php
	$per_page   = 8;
	$grid_query = new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $per_page,
			'paged'               => 1,
			'ignore_sticky_posts' => true,
		)
	);
	$max_pages = max( 1, (int) $grid_query->max_num_pages );
	?>

	<div class="grid" id="grid" data-per-page="<?php echo esc_attr( (string) $per_page ); ?>">
		<?php
		if ( $grid_query->have_posts() ) :
			while ( $grid_query->have_posts() ) :
				$grid_query->the_post();
				get_template_part( 'template-parts/wallpaper-card' );
			endwhile;
			wp_reset_postdata();
		else :
			echo '<p class="empty">' . esc_html__( 'No wallpapers published yet. Add your first post with a Featured Image!', 'mimrot-wallpapers' ) . '</p>';
		endif;
		?>
	</div>

	<div class="load-more-wrap" id="loadMoreWrap"<?php echo $max_pages <= 1 ? ' hidden' : ''; ?>>
		<button
			type="button"
			class="load-more-btn"
			id="loadMoreBtn"
			data-page="1"
			data-max="<?php echo esc_attr( (string) $max_pages ); ?>"
		>
			<?php esc_html_e( 'Load more wallpapers', 'mimrot-wallpapers' ); ?>
		</button>
	</div>

	<div class="news">
		<h2><?php echo esc_html( get_theme_mod( 'mimrot_news_heading', __( 'New wallpapers in your inbox', 'mimrot-wallpapers' ) ) ); ?></h2>
		<form id="newsForm">
			<input type="email" name="email" required placeholder="you@email.com" aria-label="<?php esc_attr_e( 'Email', 'mimrot-wallpapers' ); ?>" />
			<button class="cta" type="submit"><?php esc_html_e( 'Subscribe', 'mimrot-wallpapers' ); ?></button>
		</form>
	</div>
</main>

<?php
get_footer();
