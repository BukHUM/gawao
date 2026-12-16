<?php
/**
 * Single Post template
 *
 * @package Gawao
 * @since 1.0.0
 */

get_header();

$gawao_has_sidebar = gawao_has_active_sidebar();
$gawao_show_toc    = (bool) get_theme_mod( 'gawao_show_toc', true );
?>

<?php if ( get_theme_mod( 'gawao_reading_progress', true ) ) : ?>
	<div class="gawao-progress-track" aria-hidden="true">
		<div id="gawao-reading-progress" class="gawao-progress-bar"></div>
	</div>
<?php endif; ?>

<main id="main-content" class="gawao-main" role="main">
	<div class="gawao-container">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<?php if ( get_theme_mod( 'gawao_show_breadcrumbs', true ) ) : ?>
				<?php gawao_render_breadcrumbs(); ?>
			<?php endif; ?>

			<article id="post-<?php the_ID(); ?>" <?php post_class( 'gawao-single-article' ); ?>>
				<header class="gawao-single-header">
					<div class="gawao-single-kicker">
						<?php gawao_render_category_badge(); ?>
					</div>

					<h1 class="gawao-single-title"><?php the_title(); ?></h1>

					<?php if ( has_excerpt() ) : ?>
						<div class="gawao-single-lead">
							<?php the_excerpt(); ?>
						</div>
					<?php endif; ?>

					<div class="gawao-single-meta">
						<div class="gawao-single-author">
							<?php echo get_avatar( get_the_author_meta( 'ID' ), 40, '', '', array( 'class' => 'gawao-avatar' ) ); ?>
							<div>
								<a href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>" class="gawao-author-name"><?php the_author(); ?></a>
								<div class="gawao-meta-sub">
									<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
									<?php
									$gawao_pub_ts = (int) get_the_time( 'U' );
									$gawao_mod_ts = (int) get_the_modified_time( 'U' );
									if ( $gawao_mod_ts > $gawao_pub_ts + DAY_IN_SECONDS ) :
										?>
										<span class="gawao-meta-dot" aria-hidden="true">&middot;</span>
										<span class="gawao-updated-date">
											<?php
											printf(
												/* translators: %s: Last modified date. */
												esc_html__( 'Updated %s', 'gawao' ),
												'<time datetime="' . esc_attr( get_the_modified_date( DATE_W3C ) ) . '">' . esc_html( get_the_modified_date() ) . '</time>'
											);
											?>
										</span>
									<?php endif; ?>
									<?php if ( get_theme_mod( 'gawao_show_reading_time', true ) ) : ?>
										<span class="gawao-meta-dot" aria-hidden="true">&middot;</span>
										<span>
											<?php
											$gawao_rt = gawao_get_reading_time();
											printf(
												/* translators: %d: Estimated reading time in minutes. */
												esc_html( _n( '%d min read', '%d min read', $gawao_rt, 'gawao' ) ),
												absint( $gawao_rt )
											);
											?>
										</span>
									<?php endif; ?>
								</div>
							</div>
						</div>
					</div>
				</header>

				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="gawao-featured-figure">
						<?php
						the_post_thumbnail(
							'gawao-hero',
							array(
								'class'         => 'gawao-featured-img',
								'fetchpriority' => 'high',
								'loading'       => 'eager',
								'decoding'      => 'async',
							)
						);
						?>
						<?php if ( get_the_post_thumbnail_caption() ) : ?>
							<figcaption class="gawao-featured-caption"><?php the_post_thumbnail_caption(); ?></figcaption>
						<?php endif; ?>
					</figure>
				<?php endif; ?>

				<div class="gawao-layout <?php echo $gawao_has_sidebar ? 'gawao-layout--with-sidebar' : 'gawao-layout--full'; ?>">
					<div class="gawao-content-col">
						<?php if ( $gawao_show_toc ) : ?>
							<div id="gawao-toc-container" class="gawao-toc" hidden></div>
						<?php endif; ?>

						<div id="gawao-article-content" class="entry-content gawao-prose">
							<?php
							the_content();

							wp_link_pages(
								array(
									'before' => '<nav class="page-links" aria-label="' . esc_attr__( 'Post pages', 'gawao' ) . '"><span>' . esc_html__( 'Pages:', 'gawao' ) . '</span>',
									'after'  => '</nav>',
								)
							);
							?>
						</div>

						<?php
						$gawao_tags = get_the_tags();
						if ( $gawao_tags ) :
							?>
							<div class="gawao-post-tags" aria-label="<?php esc_attr_e( 'Tags', 'gawao' ); ?>">
								<?php foreach ( $gawao_tags as $gawao_tag ) : ?>
									<a href="<?php echo esc_url( get_tag_link( $gawao_tag->term_id ) ); ?>" class="gawao-tag-pill">#<?php echo esc_html( $gawao_tag->name ); ?></a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

						<?php
						the_post_navigation(
							array(
								'prev_text' => '<span class="gawao-nav-label">' . esc_html__( 'Previous Article', 'gawao' ) . '</span><span class="gawao-nav-title">%title</span>',
								'next_text' => '<span class="gawao-nav-label">' . esc_html__( 'Next Article', 'gawao' ) . '</span><span class="gawao-nav-title">%title</span>',
							)
						);
						?>

						<?php if ( get_theme_mod( 'gawao_show_author_box', true ) ) : ?>
							<section class="gawao-author-box" aria-label="<?php esc_attr_e( 'About the Author', 'gawao' ); ?>">
								<?php echo get_avatar( get_the_author_meta( 'ID' ), 64, '', '', array( 'class' => 'gawao-author-box-avatar' ) ); ?>
								<div class="gawao-author-box-body">
									<p class="gawao-author-box-eyebrow"><?php esc_html_e( 'Written by', 'gawao' ); ?></p>
									<h2 class="gawao-author-box-name">
										<a href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>"><?php the_author(); ?></a>
									</h2>
									<?php if ( get_the_author_meta( 'description' ) ) : ?>
										<p class="gawao-author-box-bio"><?php echo wp_kses_post( get_the_author_meta( 'description' ) ); ?></p>
									<?php endif; ?>
								</div>
							</section>
						<?php endif; ?>

						<?php
						if ( comments_open() || get_comments_number() ) :
							comments_template();
						endif;
						?>
					</div>

					<?php get_sidebar(); ?>
				</div>

				<?php if ( get_theme_mod( 'gawao_show_related', true ) ) : ?>
					<?php
					$gawao_cat_ids = wp_get_post_categories( get_the_ID() );
					if ( ! empty( $gawao_cat_ids ) ) :
						$gawao_related = new WP_Query(
							array(
								'category__in'        => $gawao_cat_ids,
								'post__not_in'        => array( get_the_ID() ),
								'posts_per_page'      => 3,
								'ignore_sticky_posts' => true,
								'no_found_rows'       => true,
							)
						);
						if ( $gawao_related->have_posts() ) :
							?>
							<section class="gawao-related-section" aria-label="<?php esc_attr_e( 'Related Articles', 'gawao' ); ?>">
								<h2 class="gawao-section-heading"><?php esc_html_e( 'Related Articles', 'gawao' ); ?></h2>
								<div class="gawao-posts-grid gawao-grid-cols-3">
									<?php
									while ( $gawao_related->have_posts() ) :
										$gawao_related->the_post();
										get_template_part( 'template-parts/content', 'card' );
									endwhile;
									wp_reset_postdata();
									?>
								</div>
							</section>
							<?php
						endif;
					endif;
					?>
				<?php endif; ?>
			</article>
		<?php endwhile; ?>
	</div>
</main>

<?php
get_footer();
