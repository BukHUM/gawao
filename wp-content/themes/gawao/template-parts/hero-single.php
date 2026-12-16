<?php
/**
 * Template part: Hero เดี่ยว 1 รายการ (mockup: index.html Hero Section)
 * แหล่งข้อมูล: โพสต์ Sticky แล้ว fallback โพสต์ล่าสุด
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

$hero_id = function_exists( 'chrysoberyl_get_hero_single_post_id' ) ? chrysoberyl_get_hero_single_post_id() : null;
if ( ! $hero_id ) {
    return;
}
$hero_post = get_post( $hero_id );
if ( ! $hero_post || $hero_post->post_status !== 'publish' ) {
    return;
}

setup_postdata( $hero_post );
$permalink   = chrysoberyl_fix_url( get_permalink( $hero_post ) );
$title       = get_the_title( $hero_post );
$excerpt     = has_excerpt( $hero_post ) ? get_the_excerpt( $hero_post ) : wp_trim_words( get_post_field( 'post_content', $hero_post ), 28 );
$thumb_id    = get_post_thumbnail_id( $hero_post->ID );

$categories   = get_the_category( $hero_post->ID );
$first_cat    = ! empty( $categories ) ? $categories[0] : null;
$cat_link     = $first_cat ? get_category_link( $first_cat->term_id ) : '';
$cat_name     = $first_cat ? $first_cat->name : '';
$cat_color    = $first_cat && function_exists( 'chrysoberyl_get_category_color' ) ? chrysoberyl_get_category_color( $first_cat->term_id, '#1a73e8' ) : '#1a73e8';
$reading_time = function_exists( 'chrysoberyl_get_reading_time' ) ? chrysoberyl_get_reading_time( $hero_post->ID ) : 0;
$post_date    = get_the_date( '', $hero_post->ID );
?>

<section class="gawao-hero-card rounded-2xl bg-white border border-gray-100 shadow-sm mb-10" aria-label="<?php esc_attr_e( 'Featured story', 'gawao' ); ?>">
    <div class="gawao-hero-grid">
        <!-- Hero Content (ซ้าย) -->
        <div class="gawao-hero-content">
            <div class="flex flex-wrap items-center gap-3 mb-4">
                <?php if ( $cat_name && $cat_link ) : ?>
                    <a href="<?php echo esc_url( $cat_link ); ?>" class="gawao-hero-badge inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold tracking-wide transition-opacity hover:opacity-90" style="background-color: <?php echo esc_attr( $cat_color ); ?>14; color: <?php echo esc_attr( $cat_color ); ?>;">
                        <?php echo esc_html( $cat_name ); ?>
                    </a>
                <?php endif; ?>
                <div class="flex items-center gap-2 text-xs text-google-gray-500">
                    <time datetime="<?php echo esc_attr( get_the_date( 'c', $hero_post->ID ) ); ?>"><?php echo esc_html( $post_date ); ?></time>
                    <?php if ( $reading_time > 0 ) : ?>
                        <span aria-hidden="true">•</span>
                        <span><?php printf( esc_html( _n( '%d min read', '%d min read', $reading_time, 'gawao' ) ), absint( $reading_time ) ); ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <h2 class="gawao-hero-title text-google-gray mb-4">
                <a href="<?php echo esc_url( $permalink ); ?>" class="text-google-gray hover:text-google-blue transition-colors"><?php echo esc_html( $title ); ?></a>
            </h2>

            <?php if ( $excerpt ) : ?>
                <p class="gawao-hero-excerpt text-google-gray-500 mb-6">
                    <?php echo esc_html( $excerpt ); ?>
                </p>
            <?php endif; ?>

            <div class="flex flex-wrap items-center gap-4">
                <a href="<?php echo esc_url( $permalink ); ?>"
                    class="inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-google-blue text-white text-sm font-medium rounded-pill hover:bg-blue-700 transition-all shadow-sm hover:shadow-md">
                    <span><?php esc_html_e( 'Read Story', 'gawao' ); ?></span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </a>
            </div>
        </div>

        <!-- Hero Image (ขวา) -->
        <div class="gawao-hero-media">
            <a href="<?php echo esc_url( $permalink ); ?>"
                class="group block overflow-hidden rounded-xl relative aspect-video bg-gray-100 shadow-sm hover:shadow-md transition-shadow duration-300">
                <?php if ( $thumb_id ) : ?>
                    <?php
                    echo wp_get_attachment_image(
                        $thumb_id,
                        'chrysoberyl-hero',
                        false,
                        array(
                            'alt'           => $title,
                            'class'         => 'w-full h-full object-cover transition-transform duration-500 group-hover:scale-105',
                            'fetchpriority' => 'high',
                            'loading'       => 'eager',
                            'decoding'      => 'async',
                            'sizes'         => '(max-width: 1024px) 100vw, 50vw',
                        )
                    );
                    ?>
                <?php else : ?>
                    <span class="w-full h-full flex items-center justify-center bg-google-gray-100 text-google-gray-500 text-lg"><?php esc_html_e( 'No image', 'gawao' ); ?></span>
                <?php endif; ?>
            </a>
        </div>
    </div>
</section>

<?php
wp_reset_postdata();
