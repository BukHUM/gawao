<?php
/**
 * The template for displaying single posts.
 * ตรง mockup single — breadcrumb, หัวข้อ, วันที่, หมวด, เนื้อหา, sidebar layout, social share, TOC
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

get_header();
?>

<!-- Reading Progress Bar (GPU-composited scaleX) -->
<div class="chrysoberyl-reading-progress-wrap h-1 bg-gray-200 w-full fixed top-16 z-40" aria-hidden="true">
    <div class="h-full bg-google-blue w-full origin-left" id="reading-progress" style="transform: scaleX(0); will-change: transform;"></div>
</div>

<?php
$toc_show_on_post = get_option( 'chrysoberyl_toc_show_on_single_post', '1' ) === '1';
$toc_show_for_sticky = $toc_show_on_post && ( function_exists( 'chrysoberyl_show_toc_for_post' ) ? chrysoberyl_show_toc_for_post( get_the_ID() ) : ( get_option( 'chrysoberyl_toc_enabled', '1' ) === '1' ) );
$toc_mobile_enabled = get_option( 'chrysoberyl_toc_mobile_enabled', '1' ) === '1';
$toc_mobile_position = get_option( 'chrysoberyl_toc_mobile_position', 'floating' );
$has_toc_sticky_bar = $toc_show_for_sticky && $toc_mobile_enabled && $toc_mobile_position === 'sticky_dropdown';
$breadcrumb_hidden_on_mobile = get_option( 'chrysoberyl_breadcrumb_show_on_mobile', '1' ) !== '1';
?>
<main id="main-content" class="flex-grow w-full<?php echo $has_toc_sticky_bar ? ' has-toc-sticky-bar' : ''; ?><?php echo $breadcrumb_hidden_on_mobile ? ' has-breadcrumb-hidden-on-mobile' : ''; ?>">
    <div class="container mx-auto px-4 md:px-6 lg:px-8 max-w-[1248px] pb-20">

        <?php if ( $has_toc_sticky_bar ) : ?>
            <?php get_template_part( 'template-parts/table-of-contents-sticky-bar' ); ?>
        <?php endif; ?>

        <!-- Breadcrumb (mockup: mb-6 ใต้ breadcrumb; บนมือถือเมื่อมี TOC sticky ลดเป็น 0.5rem ผ่าน .chrysoberyl-breadcrumb-wrap) -->
        <div class="chrysoberyl-breadcrumb-wrap mb-6">
            <?php get_template_part( 'template-parts/breadcrumb' ); ?>
        </div>

        <?php $show_sidebar_single = ( get_option( 'chrysoberyl_sidebar_single_post_enabled', '1' ) === '1' ); ?>

        <article>
            <!-- Article Header (mockup: category mb-4, H1 mb-6, excerpt mb-8, author row pb-8) -->
            <header class="mb-10">
                <?php
                $categories = get_the_category();
                if ( ! empty( $categories ) ) :
                    $category  = $categories[0];
                    $cat_color = chrysoberyl_get_category_color( $category->term_id, '#3B82F6' );
                    ?>
                    <a href="<?php echo esc_url( get_category_link( $category->term_id ) ); ?>"
                        class="inline-block mb-4 text-sm font-medium uppercase tracking-wider hover:underline"
                        style="color: <?php echo esc_attr( $cat_color ); ?>;">
                        <?php echo esc_html( $category->name ); ?>
                    </a>
                <?php endif; ?>

                <h1 class="text-3xl md:text-4xl lg:text-5xl font-normal text-google-gray mb-6 leading-[1.35]">
                    <?php
                    if ( get_the_title() ) {
                        the_title();
                    } else {
                        printf( '<a href="%1$s" rel="bookmark">%2$s</a>', esc_url( get_permalink() ), get_the_date() );
                    }
                    ?>
                </h1>

                <?php if ( has_excerpt() ) : ?>
                    <div class="border-l-4 border-google-blue pl-6 mb-8 w-full">
                        <p class="text-lg md:text-xl text-google-gray-500 leading-relaxed m-0">
                            <?php echo wp_kses_post( get_the_excerpt() ); ?>
                        </p>
                    </div>
                <?php else : ?>
                    <div class="mb-8" aria-hidden="true"></div>
                <?php endif; ?>

                <!-- Author & Date row (mockup: avatar, author, date, reading time, share) -->
                <div class="flex flex-wrap items-center gap-6 text-sm text-google-gray-500 pb-8 border-b border-gray-200">
                    <div class="flex items-center gap-3">
                        <?php echo get_avatar( get_the_author_meta( 'ID' ), 80, '', '', array( 'class' => 'w-10 h-10 gawao-meta-avatar object-cover' ) ); ?>
                        <div>
                            <span class="block font-medium text-google-gray"><?php the_author(); ?></span>
                            <span class="text-xs"><?php echo esc_html( __( 'Author', 'gawao' ) ); ?></span>
                        </div>
                    </div>
                    <?php
                    $reading_time  = chrysoberyl_get_reading_time( get_the_ID() );
                    $published_ts  = get_the_time( 'U' );
                    $modified_ts   = get_the_modified_time( 'U' );
                    $show_modified = $modified_ts && $published_ts && ( $modified_ts > $published_ts + DAY_IN_SECONDS );
                    ?>
                    <div class="flex flex-wrap items-center gap-3 md:gap-4">
                        <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
                        <?php if ( $show_modified ) : ?>
                            <span aria-hidden="true">•</span>
                            <span class="inline-flex items-center gap-1 text-google-blue font-medium">
                                <time datetime="<?php echo esc_attr( get_the_modified_date( 'c' ) ); ?>">
                                    <?php
                                    /* translators: %s: last updated date */
                                    printf( esc_html__( 'อัปเดต %s', 'gawao' ), esc_html( get_the_modified_date() ) );
                                    ?>
                                </time>
                            </span>
                        <?php endif; ?>
                        <span aria-hidden="true">•</span>
                        <span><?php printf( esc_html( _n( '%d minute to read', '%d minutes to read', $reading_time, 'gawao' ) ), absint( $reading_time ) ); ?></span>
                        <?php if ( function_exists( 'gawao_video_render_meta_pill' ) ) { echo gawao_video_render_meta_pill( get_the_ID() ); } ?>
                    </div>
                    <?php
                    if ( get_option( 'chrysoberyl_social_show_on_post', '1' ) === '1' ) {
                        $display_positions = get_option( 'chrysoberyl_social_display_positions', array( 'single_bottom' ) );
                        if ( in_array( 'single_top', $display_positions, true ) ) :
                            ?>
                            <div class="flex items-center gap-2 ml-auto">
                                <?php get_template_part( 'template-parts/social-share' ); ?>
                            </div>
                            <?php
                        endif;
                    }
                    ?>
                </div>
                <?php
                if ( function_exists( 'chrysoberyl_render_post_translations_bar' ) ) {
                    echo chrysoberyl_render_post_translations_bar(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                }
                ?>
            </header>

            <!-- Featured Image (mockup: rounded-card aspect-video) -->
            <?php if ( has_post_thumbnail() ) : ?>
                <figure class="mb-10">
                    <?php
                    the_post_thumbnail(
                        'chrysoberyl-hero',
                        array(
                            'class'         => 'w-full rounded-card aspect-video object-cover shadow-card',
                            'fetchpriority' => 'high',
                            'loading'       => 'eager',
                            'decoding'      => 'async',
                        )
                    );
                    ?>
                    <?php if ( get_the_post_thumbnail_caption() ) : ?>
                        <figcaption class="text-sm text-google-gray-500 mt-3 text-center">
                            <?php the_post_thumbnail_caption(); ?>
                        </figcaption>
                    <?php endif; ?>
                </figure>
            <?php endif; ?>

            <!-- Content + Sidebar grid (mockup: main lg:col-span-8, sidebar lg:col-span-4 sticky) -->
            <div class="<?php echo $show_sidebar_single ? 'grid grid-cols-1 lg:grid-cols-12 gap-12' : ''; ?>">
                <!-- Main Content -->
                <div class="<?php echo $show_sidebar_single ? 'lg:col-span-8' : ''; ?>">
                    <?php
                    $toc_show_on_post = get_option( 'chrysoberyl_toc_show_on_single_post', '1' ) === '1';
                    $toc_show = chrysoberyl_show_toc_for_post() && $toc_show_on_post;
                    $toc_position = get_option( 'chrysoberyl_toc_position', 'top' );
                    if ( $toc_show && $toc_position === 'top' ) :
                    ?>
                        <div class="mb-8">
                            <?php get_template_part( 'template-parts/table-of-contents' ); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Article Body (mockup: prose) -->
                    <div class="prose prose-lg max-w-none text-google-gray leading-relaxed chrysoberyl-single-prose" id="article-content" data-toc-content="true">
                        <div class="chrysoberyl-article-content">
                        <?php
                        the_content();
                        wp_link_pages( array(
                            'before' => '<div class="page-links mt-8 pt-6 border-t border-gray-200">' . __( 'Pages:', 'gawao' ),
                            'after'  => '</div>',
                        ) );
                        ?>
                        </div>
                        <?php
                        // Article Options blocks (Pros & Cons, Comparison, Newsletter, Product Review) — also available via shortcodes
                        if ( function_exists( 'chrysoberyl_has_article_options' ) && chrysoberyl_has_article_options() ) :
                            get_template_part( 'template-parts/article-product-review' );
                            get_template_part( 'template-parts/article-newsletter-inline' );
                            get_template_part( 'template-parts/article-pros-cons' );
                            get_template_part( 'template-parts/article-comparison-table' );
                        endif;
                        ?>
                    </div>

                    <!-- Smart AdSense: After Article Content (High-CTR end-of-post slot) -->
                    <?php
                    if ( function_exists( 'gawao_smart_ads_render_slot' ) ) {
                        gawao_smart_ads_render_slot( 'after_content' );
                    }
                    ?>

                    <?php
                    if ( get_option( 'chrysoberyl_social_show_on_post', '1' ) === '1' ) {
                        $display_positions = get_option( 'chrysoberyl_social_display_positions', array( 'single_bottom' ) );
                        if ( in_array( 'single_bottom', $display_positions, true ) ) :
                            ?>
                            <div class="mt-8 pt-6 border-t border-gray-200">
                                <?php get_template_part( 'template-parts/social-share' ); ?>
                            </div>
                            <?php
                        endif;
                    }
                    ?>

                    <!-- Tags (mockup: pills) -->
                    <?php
                    $tags = get_the_tags();
                    if ( $tags ) :
                        ?>
                        <div class="mt-10 flex flex-wrap gap-2">
                            <?php foreach ( $tags as $tag ) : ?>
                                <a href="<?php echo esc_url( get_tag_link( $tag->term_id ) ); ?>"
                                    class="px-4 py-2 bg-google-gray-100 text-google-gray-500 rounded-full text-sm hover:bg-google-blue hover:text-white transition-colors">
                                    #<?php echo esc_html( $tag->name ); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- After Content Widget -->
                    <?php if ( is_active_sidebar( 'after-content' ) ) : ?>
                        <div class="mt-12">
                            <?php dynamic_sidebar( 'after-content' ); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Comments -->
                    <?php comments_template(); ?>
                </div>

                <?php if ( $show_sidebar_single ) : ?>
                    <!-- Sidebar (mockup: sticky top-24, TOC + widgets) -->
                    <aside class="lg:col-span-4">
                        <div class="sticky top-24 space-y-8">
                            <?php get_template_part( 'template-parts/sidebar-single' ); ?>
                        </div>
                    </aside>
                <?php endif; ?>
            </div>

            <!-- Author Bio (mockup: ด้านล่าง content ก่อน Related Posts) — เปิด/ปิดได้จาก Theme Settings -->
            <?php if ( get_option( 'chrysoberyl_author_box_single_enabled', '1' ) === '1' ) : ?>
                <?php get_template_part( 'template-parts/author-box' ); ?>
            <?php endif; ?>

            <!-- Related Posts (mockup: ด้านนอก widget / นอก grid เต็มความกว้าง) -->
            <?php
            $related_posts = get_posts( array(
                'category__in'   => wp_get_post_categories( get_the_ID() ),
                'numberposts'    => 3,
                'post__not_in'   => array( get_the_ID() ),
                'no_found_rows'  => true,
            ) );
            if ( ! empty( $related_posts ) ) :
                ?>
                <section class="gawao-related-posts mt-20" aria-label="<?php esc_attr_e( 'บทความที่เกี่ยวข้อง', 'gawao' ); ?>">
                    <h2 class="text-2xl font-normal text-google-gray mb-8"><?php _e( 'บทความที่เกี่ยวข้อง', 'gawao' ); ?></h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                        <?php foreach ( $related_posts as $related_post ) : ?>
                            <article class="group">
                                <a href="<?php echo esc_url( chrysoberyl_fix_url( get_permalink( $related_post->ID ) ) ); ?>" class="block overflow-hidden rounded-card mb-4 aspect-video shadow-card hover:shadow-card-hover transition-shadow">
                                    <?php
                                    if ( has_post_thumbnail( $related_post->ID ) ) {
                                        echo get_the_post_thumbnail( $related_post->ID, 'chrysoberyl-card', array(
                                            'class'    => 'w-full h-full object-cover transition duration-300 group-hover:scale-105',
                                            'loading'  => 'lazy',
                                            'decoding' => 'async',
                                            'sizes'    => '(max-width: 768px) 100vw, 33vw',
                                        ) );
                                    } else {
                                        echo '<div class="w-full h-full bg-google-gray-100 flex items-center justify-center"><i class="fas fa-image text-google-gray-400 text-3xl"></i></div>';
                                    }
                                    ?>
                                </a>
                                <div class="space-y-2">
                                    <?php
                                    $rel_cats = get_the_category( $related_post->ID );
                                    if ( ! empty( $rel_cats ) ) :
                                        $rel_cat_color = chrysoberyl_get_category_color( $rel_cats[0]->term_id, '#3B82F6' );
                                        ?>
                                        <span class="text-xs font-medium uppercase tracking-wider" style="color: <?php echo esc_attr( $rel_cat_color ); ?>;"><?php echo esc_html( $rel_cats[0]->name ); ?></span>
                                    <?php endif; ?>
                                    <h3 class="text-lg font-medium text-google-gray group-hover:text-google-blue transition-colors line-clamp-2">
                                        <a href="<?php echo esc_url( chrysoberyl_fix_url( get_permalink( $related_post->ID ) ) ); ?>"><?php echo esc_html( $related_post->post_title ); ?></a>
                                    </h3>
                                    <div class="flex items-center gap-2 text-xs text-google-gray-500">
                                        <span><?php echo esc_html( get_the_date( '', $related_post->ID ) ); ?></span>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </article>
    </div>
</main>

<script>
// Reading Progress Bar (rAF + passive + article-content bounds)
(function() {
    var progressBar = document.getElementById('reading-progress');
    if (!progressBar) return;
    var ticking = false;
    function updateProgress() {
        ticking = false;
        var target = document.getElementById('article-content') || document.querySelector('.chrysoberyl-article-content') || document.documentElement;
        var scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        var ratio = 0;
        if (target && target !== document.documentElement) {
            var rect = target.getBoundingClientRect();
            var start = rect.top + scrollTop - 120;
            var end = start + target.offsetHeight - window.innerHeight * 0.6;
            ratio = end > start ? (scrollTop - start) / (end - start) : 0;
        } else {
            var docH = document.documentElement.scrollHeight - window.innerHeight;
            ratio = docH > 0 ? scrollTop / docH : 0;
        }
        ratio = Math.max(0, Math.min(1, ratio));
        progressBar.style.transform = 'scaleX(' + ratio + ')';
    }
    window.addEventListener('scroll', function() {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(updateProgress);
        }
    }, { passive: true });
    updateProgress();
})();
</script>

<?php
get_footer();
