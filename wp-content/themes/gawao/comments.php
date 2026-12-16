<?php
/**
 * The template for displaying comments
 *
 * @package Gawao
 * @since 1.0.0
 */

if ( post_password_required() ) {
	return;
}
?>

<section id="comments" class="gawao-comments-area" aria-label="<?php esc_attr_e( 'Comments', 'gawao' ); ?>">
	<?php if ( have_comments() ) : ?>
		<h2 class="gawao-comments-title">
			<?php
			$gawao_comment_count = get_comments_number();
			printf(
				/* translators: 1: Comment count, 2: Post title. */
				esc_html( _nx( '%1$s Comment on &ldquo;%2$s&rdquo;', '%1$s Comments on &ldquo;%2$s&rdquo;', $gawao_comment_count, 'comments title', 'gawao' ) ),
				esc_html( number_format_i18n( $gawao_comment_count ) ),
				'<span>' . wp_kses_post( get_the_title() ) . '</span>'
			);
			?>
		</h2>

		<ol class="gawao-comment-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 44,
				)
			);
			?>
		</ol>

		<?php
		the_comments_pagination(
			array(
				'prev_text' => esc_html__( 'Older Comments', 'gawao' ),
				'next_text' => esc_html__( 'Newer Comments', 'gawao' ),
			)
		);
		?>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() && post_type_supports( get_post_type(), 'comments' ) ) : ?>
		<p class="gawao-no-comments"><?php esc_html_e( 'Comments are closed.', 'gawao' ); ?></p>
	<?php endif; ?>

	<?php comment_form(); ?>
</section>
