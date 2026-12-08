<?php
$id = get_the_ID();
$category = hdia_category_label( $id );
$location = hdia_project_value( $id, 'location' );
$year = hdia_project_value( $id, 'year' );
$layout = $args['layout'] ?? 'standard';
$photo_sizes = 'compact' === $layout ? '116px' : '(min-width: 1050px) 630px, (min-width: 650px) 50vw, 100vw';
?>
<article class="project-card project-<?php echo esc_attr( $layout ); ?>">
	<a class="project-link" href="<?php echo esc_url( hdia_local_url( get_permalink() ) ); ?>">
		<?php if ( has_post_thumbnail() ) : ?>
			<div class="project-image">
				<?php the_post_thumbnail( 'compact' === $layout ? 'medium' : 'hdia-card', array( 'alt' => '', 'loading' => 'lazy', 'sizes' => $photo_sizes ) ); ?>
			</div>
		<?php endif; ?>
		<div class="project-summary">
			<div>
				<?php if ( $category || $year ) : ?><p class="project-category"><?php echo esc_html( implode( ' / ', array_filter( array( $category, $year ) ) ) ); ?></p><?php endif; ?>
				<h3<?php if ( 'en' === hdia_language() && '' === hdia_project_value( $id, 'title_en' ) ) : ?> lang="fr"<?php endif; ?>><?php echo esc_html( hdia_client_title( $id ) ); ?></h3>
				<?php if ( 'compact' !== $layout ) :
					$excerpt = wp_strip_all_tags( hdia_client_excerpt( $id ) );
					if ( '' !== $excerpt ) :
						?><p class="project-excerpt"><?php echo esc_html( $excerpt ); ?></p><?php
					endif;
				endif; ?>
				<?php if ( $location ) : ?><p class="project-location"><?php echo esc_html( $location ); ?></p><?php endif; ?>
			</div>
			<span class="project-arrow"><?php hdia_icon( 'diagonal' ); ?></span>
		</div>
	</a>
</article>
