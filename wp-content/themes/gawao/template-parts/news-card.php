<?php
/**
 * Template part: News article card (mockup index.html Article Card)
 *
 * @package Chrysoberyl
 * @since 1.0.0
 *
 * @var WP_Post $post Current post object
 */

if ( ! isset( $post ) ) {
    global $post;
}

$categories = get_the_category();
$category   = ! empty( $categories ) ? $categories[0] : null;
$cat_color  = $category ? chrysoberyl_get_category_color( $category->term_id, '#3B82F6' ) : '#3B82F6';
$permalink  = chrysoberyl_fix_url( get_permalink() );
$title      = get_the_title() ? get_the_title() : get_the_date();
$excerpt_raw = has_excerpt() ? get_the_excerpt() : get_post_field( 'post_content', $post );
$excerpt    = wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $excerpt_raw ) ), 120 );
$has_article_options = function_exists( 'chrysoberyl_has_article_options' ) && chrysoberyl_has_article_options( $post->ID );
$reading_time        = function_exists( 'chrysoberyl_get_reading_time' ) ? chrysoberyl_get_reading_time( $post->ID ) : 0;
?>

<article class="relative flex flex-col h-full group" role="article" aria-label="<?php echo esc_attr( $title ); ?>">
    <a href="<?php echo esc_url( $permalink ); ?>" class="block mb-5 overflow-hidden rounded-card relative aspect-[3/2]" tabindex="-1" aria-hidden="true">
        <?php if ( has_post_thumbnail() ) : ?>
            <?php
            $thumbnail_id = get_post_thumbnail_id();
            if ( $thumbnail_id ) {
                echo wp_get_attachment_image(
                    $thumbnail_id,
                    'chrysoberyl-card',
                    false,
                    array(
                        'class'    => 'w-full h-full object-cover transition-transform duration-500 group-hover:scale-105',
                        'alt'      => esc_attr( $title ),
                        'loading'  => 'lazy',
                        'decoding' => 'async',
                        'srcset'   => wp_get_attachment_image_srcset( $thumbnail_id, 'chrysoberyl-card' ),
                        'sizes'    => '(max-width: 768px) 100vw, (max-width: 1024px) 50vw, 33vw',
                    )
                );
            }
            ?>
        <?php else : ?>
            <div class="w-full h-full bg-google-gray-100 flex items-center justify-center text-google-gray-500 text-sm">
                <?php esc_html_e( 'No image', 'gawao' ); ?>
            </div>
        <?php endif; ?>
    </a>
    <div class="flex flex-col flex-grow">
        <?php if ( $category ) : ?>
            <a href="<?php echo esc_url( get_category_link( $category->term_id ) ); ?>" class="relative z-10 inline-block mb-3 font-bold text-xs uppercase tracking-wider hover:underline self-start" style="color: <?php echo esc_attr( $cat_color ); ?>;">
                <?php echo esc_html( $category->name ); ?>
            </a>
        <?php endif; ?>
        <h3 class="text-2xl font-normal text-google-gray mb-3 leading-[1.35] group-hover:text-google-blue transition-colors">
            <a href="<?php echo esc_url( $permalink ); ?>" class="after:absolute after:inset-0"><?php echo esc_html( $title ); ?></a>
        </h3>
        <?php if ( $excerpt ) : ?>
            <p class="text-google-gray-500 text-base leading-relaxed line-clamp-2 mb-4 flex-grow">
                <?php echo esc_html( $excerpt ); ?>
            </p>
        <?php endif; ?>
        <?php if ( $has_article_options ) : ?>
            <p class="text-xs text-accent font-medium mb-2 flex items-center gap-1" aria-label="<?php esc_attr_e( 'Article includes comparison and tips', 'gawao' ); ?>">
                <i class="fas fa-list-ul" aria-hidden="true"></i>
                <?php esc_html_e( 'Pros, Cons & Compare', 'gawao' ); ?>
            </p>
        <?php endif; ?>
        <div class="flex items-center gap-2 text-xs text-google-gray-500">
            <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
            <?php if ( $reading_time > 0 ) : ?>
                <span aria-hidden="true">•</span>
                <span><?php printf( esc_html( _n( '%d min read', '%d min read', $reading_time, 'gawao' ) ), absint( $reading_time ) ); ?></span>
            <?php endif; ?>
        </div>
    </div>
</article>
