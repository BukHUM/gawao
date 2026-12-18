<?php
/**
 * Gawao Web Tools — Dedicated 1440px Full-Width Interactive App Page Template
 *
 * Clean, human-crafted editorial masthead aligned with Gawao Theme's single.php & archive.php.
 *
 * @package Gawao_Web_Tools
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$lang         = Gawao_WT_I18n::get_active_lang();
$ui           = Gawao_WT_I18n::get_ui_labels( $lang );
$detected     = gawao_wt_detect_page_features();
$is_hub       = ! empty( $detected['has_hub'] );
$hub_url      = Gawao_WT_I18n::get_hub_url( $lang );
$home_url     = function_exists( 'pll_home_url' ) ? pll_home_url( $lang ) : home_url( '/' );
$catalog_all  = Gawao_WT_I18n::get_tools_catalog( $lang, true );
$catalog_live = Gawao_WT_I18n::get_tools_catalog( $lang, false );
$current_tid  = ! empty( $detected['tools'] ) ? $detected['tools'][0] : '';
$current_tool = ( '' !== $current_tid && isset( $catalog_all[ $current_tid ] ) ) ? $catalog_all[ $current_tid ] : null;
?>

<main id="main-content" class="flex-grow w-full gwt-page-main">
	<div class="container mx-auto px-4 md:px-6 lg:px-8 max-w-[1248px] pb-20">
		<?php
		while ( have_posts() ) :
			the_post();
			$excerpt = has_excerpt() ? trim( wp_strip_all_tags( get_the_excerpt() ) ) : '';
			if ( '' === $excerpt && $is_hub ) {
				$excerpt = $ui['hub_subtitle'];
			} elseif ( '' === $excerpt && $current_tool ) {
				$excerpt = $current_tool['desc'];
			}

			$bc_current = $is_hub
				? $ui['hub_bc']
				: ( $current_tool ? $current_tool['name'] : wp_strip_all_tags( get_the_title() ) );
			?>

			<div class="chrysoberyl-breadcrumb-wrap mb-5">
				<nav class="chrysoberyl-breadcrumb block text-sm" aria-label="Breadcrumb">
					<ol class="flex flex-wrap items-center gap-x-1 md:gap-x-2 text-google-gray-500">
						<li class="inline-flex items-center shrink-0">
							<a href="<?php echo esc_url( $home_url ); ?>"
								class="inline-flex items-center gap-1.5 py-1 rounded hover:text-google-blue transition-colors">
								<?php echo esc_html( $ui['home'] ); ?>
							</a>
						</li>
						<?php if ( ! $is_hub ) : ?>
							<li class="inline-flex items-center shrink-0">
								<span class="chrysoberyl-breadcrumb-sep mx-1" aria-hidden="true">/</span>
								<a href="<?php echo esc_url( $hub_url ); ?>"
									class="py-1 rounded hover:text-google-blue transition-colors text-google-gray-500">
									<?php echo esc_html( $ui['hub_bc'] ); ?>
								</a>
							</li>
						<?php endif; ?>
						<li class="inline-flex items-center min-w-0 flex-1" aria-current="page">
							<span class="chrysoberyl-breadcrumb-sep mx-1" aria-hidden="true">/</span>
							<span class="chrysoberyl-breadcrumb-current chrysoberyl-breadcrumb-title text-google-blue font-medium">
								<?php echo esc_html( $bc_current ); ?>
							</span>
						</li>
					</ol>
				</nav>
			</div>

			<?php if ( $is_hub ) : ?>
				<header class="gwt-masthead not-prose">
					<h1 class="gwt-masthead-title"><?php echo esc_html( $ui['hub_title'] ); ?></h1>
					<?php if ( '' !== $excerpt ) : ?>
						<p class="gwt-masthead-desc"><?php echo esc_html( $excerpt ); ?></p>
					<?php endif; ?>
				</header>
			<?php else : ?>
				<header class="gwt-tool-header not-prose">
					<div class="gwt-tool-meta">
						<?php if ( $current_tool ) : ?>
							<a href="<?php echo esc_url( $hub_url . '#cat-' . $current_tool['category'] ); ?>"
								class="gwt-cat-tag gwt-tag-<?php echo esc_attr( $current_tool['category'] ); ?>">
								<?php echo esc_html( $current_tool['cat_label'] ); ?>
							</a>
							<span class="gwt-meta-sep" aria-hidden="true">&middot;</span>
						<?php endif; ?>
						<span class="gwt-meta-note"><?php echo esc_html( $ui['privacy_badge'] ); ?></span>
					</div>
					<h1 class="gwt-tool-title"><?php the_title(); ?></h1>
					<?php if ( '' !== $excerpt ) : ?>
						<p class="gwt-masthead-desc"><?php echo esc_html( $excerpt ); ?></p>
					<?php endif; ?>
				</header>
			<?php endif; ?>

			<div class="gwt-content-body prose max-w-none">
				<?php the_content(); ?>
			</div>

			<?php
			if ( ! $is_hub && $current_tool && ! empty( $catalog_live ) ) :
				?>
				<section class="gwt-more-section not-prose" aria-label="<?php echo esc_attr( $ui['more_tools'] ); ?>">
					<div class="gwt-more-head">
						<h2><?php echo esc_html( $ui['more_tools'] ); ?></h2>
						<a href="<?php echo esc_url( $hub_url ); ?>" class="gwt-more-all">
							<?php echo esc_html( $ui['all_tools_btn'] ); ?> &rarr;
						</a>
					</div>
					<div class="gwt-more-grid">
						<?php
						$shown = 0;
						foreach ( $catalog_live as $tid => $titem ) :
							if ( $tid === $current_tid || $shown >= 3 ) {
								continue;
							}
							$shown++;
							?>
							<a href="<?php echo esc_url( $titem['url'] ); ?>" class="gwt-mini-card">
								<span class="gwt-mini-ico">
									<?php echo Gawao_WT_I18n::get_icon_svg( $titem['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</span>
								<div class="gwt-mini-info">
									<strong><?php echo esc_html( $titem['name'] ); ?></strong>
									<span><?php echo esc_html( $titem['cat_label'] ); ?></span>
								</div>
							</a>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

		<?php endwhile; ?>
	</div>
</main>

<div id="gwt-toast" class="gwt-toast" role="status" aria-live="polite" hidden></div>

<?php
get_footer();
