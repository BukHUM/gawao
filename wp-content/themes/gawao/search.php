<?php
/**
 * The template for displaying search results
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

get_header();
?>

<!-- Search Header (unified light/dark minimal style) -->
<section class="chrysoberyl-search-hero bg-google-gray-50 border-b border-gray-200 py-10 md:py-12">
    <div class="max-w-3xl mx-auto px-4 text-center">
        <h1 class="text-3xl md:text-4xl font-normal text-google-gray mb-6 leading-[1.3]"><?php esc_html_e( 'ค้นหาข่าวและเทคนิคไอที', 'gawao' ); ?></h1>
        <form method="get" action="<?php echo esc_url( function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' ) ); ?>" class="gawao-search-page-form" role="search">
            <label for="chrysoberyl-search-page-input" class="sr-only"><?php esc_html_e( 'ค้นหาบทความ', 'gawao' ); ?></label>
            <i class="fas fa-search gawao-search-page-icon" aria-hidden="true"></i>
            <input type="search"
                   id="chrysoberyl-search-page-input"
                   name="s"
                   value="<?php echo esc_attr( get_search_query() ); ?>"
                   class="gawao-search-page-input"
                   placeholder="<?php echo esc_attr( function_exists( 'chrysoberyl_get_option_ml' ) ? chrysoberyl_get_option_ml( 'search_placeholder', __( 'พิมพ์คำค้นหา...', 'gawao' ) ) : get_option( 'chrysoberyl_search_placeholder', __( 'พิมพ์คำค้นหา...', 'gawao' ) ) ); ?>">
            <button type="submit" class="gawao-search-page-btn">
                <?php esc_html_e( 'ค้นหา', 'gawao' ); ?>
            </button>
        </form>
        <div class="mt-4 flex flex-wrap justify-center gap-2 text-sm text-google-gray-500">
            <span><?php esc_html_e( 'คำค้นยอดฮิต:', 'gawao' ); ?></span>
            <?php
            $trending_terms = function_exists( 'chrysoberyl_get_trending_search_terms' )
                ? chrysoberyl_get_trending_search_terms( 5 )
                : array();
            if ( ! empty( $trending_terms ) ) :
                foreach ( $trending_terms as $term ) :
                    $label = is_array( $term ) ? (string) ( $term['label'] ?? '' ) : (string) $term;
                    $url   = is_array( $term ) && ! empty( $term['url'] ) ? (string) $term['url'] : add_query_arg( 's', $label, function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' ) );
                    if ( '' === $label ) {
                        continue;
                    }
                    ?>
                    <a href="<?php echo esc_url( $url ); ?>"
                       class="text-google-blue hover:underline">
                        #<?php echo esc_html( $label ); ?>
                    </a>
                    <?php
                endforeach;
            endif;
            ?>
        </div>
    </div>
</section>

<main id="main-content" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">

    <div class="flex flex-col lg:flex-row gap-10">

        <!-- Search Results -->
        <div class="lg:w-3/4">

            <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-800">
                    <?php
                    printf(
                        __( 'ผลการค้นหาสำหรับ %s', 'gawao' ),
                        '<span class="text-accent">"' . get_search_query() . '"</span>'
                    );
                    ?>
                    <span class="text-sm font-normal text-gray-500 ml-2">
                        (<?php echo absint( $wp_query->found_posts ); ?> <?php esc_html_e( 'รายการ', 'gawao' ); ?>)
                    </span>
                </h2>
            </div>

            <?php if ( have_posts() ) : 
                $search_results_layout = get_option( 'chrysoberyl_search_results_layout', 'list' );
                $layout_class = $search_results_layout === 'grid' ? 'grid grid-cols-1 md:grid-cols-2 gap-6' : 'space-y-6';
            ?>
                <div class="<?php echo esc_attr( $layout_class ); ?>">
                    <?php
                    while ( have_posts() ) :
                        the_post();
                        $post_permalink = chrysoberyl_fix_url( get_permalink() );
                        
                        if ( $search_results_layout === 'grid' ) :
                            // Grid Layout
                            get_template_part( 'template-parts/news-card' );
                        else :
                            // List Layout
                        ?>
                            <article class="gawao-search-result-card relative flex flex-col sm:flex-row bg-white rounded-xl overflow-hidden shadow-sm hover:shadow-md transition border border-gray-100 mb-6 group">
                                <a href="<?php echo esc_url( $post_permalink ); ?>" class="gawao-search-result-media block relative overflow-hidden" tabindex="-1" aria-hidden="true">
                                    <?php if ( has_post_thumbnail() ) : ?>
                                        <?php the_post_thumbnail( 'chrysoberyl-hero', array(
                                            'class' => 'w-full h-full object-cover group-hover:scale-105 transition duration-500',
                                            'sizes' => '(max-width: 639px) 100vw, 340px',
                                        ) ); ?>
                                    <?php endif; ?>
                                </a>
                                <div class="gawao-search-result-body flex flex-col justify-center">
                                    <div class="flex items-center gap-2 mb-2">
                                        <?php
                                        $categories = get_the_category();
                                        if ( ! empty( $categories ) ) :
                                            $category = $categories[0];
                                            $cat_color = get_term_meta( $category->term_id, 'category_color', true ) ?: '#3B82F6';
                                            ?>
                                            <span class="text-xs font-bold text-white px-2 py-1 rounded"
                                                  style="background-color: <?php echo esc_attr( $cat_color ); ?>">
                                                <?php echo esc_html( $category->name ); ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="text-xs text-gray-600">
                                            <?php echo esc_html( human_time_diff( get_the_time( 'U' ), current_time( 'timestamp' ) ) . ' ' . __( 'ago', 'gawao' ) ); ?>
                                        </span>
                                    </div>
                                    <h3 class="text-xl font-bold text-gray-900 mb-2 group-hover:text-accent transition leading-[1.35]">
                                        <a href="<?php echo esc_url( $post_permalink ); ?>" class="after:absolute after:inset-0"><?php the_title(); ?></a>
                                    </h3>
                                    <?php if ( has_excerpt() ) : ?>
                                        <p class="text-gray-500 text-sm line-clamp-2">
                                            <?php echo wp_trim_words( get_the_excerpt(), 20, '...' ); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php
                        endif;
                    endwhile;
                    ?>
                </div>

                <?php
                global $wp_query;
                $pagination_type = get_option( 'chrysoberyl_pagination_type', 'load_more' );
                
                if ( $wp_query->max_num_pages > 1 ) :
                    if ( $pagination_type === 'pagination' ) :
                        // Show Pagination
                        get_template_part( 'template-parts/pagination' );
                    else :
                        // Show Load More Button
                        ?>
                        <div class="mt-10 text-center">
                            <button
                                class="bg-white border-2 border-gray-300 text-gray-700 font-medium py-3 px-8 rounded-full hover:bg-gray-50 hover:text-black hover:border-accent transition-all duration-200 shadow-sm hover:shadow-md w-full md:w-auto btn-primary"
                                id="load-more-btn"
                                data-page="1"
                                data-search="<?php echo esc_attr( get_search_query() ); ?>"
                                aria-label="<?php _e( 'โหลดข่าวเพิ่มเติม', 'gawao' ); ?>">
                                <span class="relative z-10"><?php _e( 'โหลดข่าวเพิ่มเติม', 'gawao' ); ?></span>
                                <i class="fas fa-arrow-down ml-2 relative z-10"></i>
                            </button>
                        </div>
                        <?php
                    endif;
                endif;
                ?>
            <?php else : ?>
                <div class="text-center py-12">
                    <i class="fas fa-search text-gray-300 text-5xl mb-4"></i>
                    <p class="text-gray-500 text-lg mb-2"><?php _e( 'ไม่พบผลการค้นหา', 'gawao' ); ?></p>
                    <p class="text-gray-400 text-sm mb-6">
                        <?php _e( 'ลองใช้คำค้นหาอื่น หรือตรวจสอบการสะกด', 'gawao' ); ?>
                    </p>
                    <a href="<?php echo esc_url( function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' ) ); ?>" 
                       class="inline-block bg-accent text-white px-6 py-3 rounded-full hover:bg-blue-600 transition">
                        <?php _e( 'กลับหน้าแรก', 'gawao' ); ?>
                    </a>
                </div>
            <?php endif; ?>

        </div>

        <!-- Sidebar -->
        <?php get_template_part( 'template-parts/sidebar' ); ?>

    </div>
</main>

<?php
get_footer();
?>
