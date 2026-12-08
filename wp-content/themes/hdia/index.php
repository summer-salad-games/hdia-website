<?php get_header(); ?>
<main id="main" class="section simple-page">
	<div class="shell reading-width">
		<?php if ( is_404() ) : ?>
			<h1><?php echo esc_html( hdia_t( 'Page introuvable', 'Page not found' ) ); ?></h1>
			<a class="button button-dark" href="<?php echo esc_url( hdia_home() ); ?>"><?php echo esc_html( hdia_t( 'Revenir à l’accueil', 'Return home' ) ); ?> <?php hdia_icon( 'arrow' ); ?></a>
		<?php else : ?>
			<?php while ( have_posts() ) : the_post(); ?>
				<article class="entry-content">
					<h1><?php the_title(); ?></h1>
					<?php the_content(); ?>
				</article>
			<?php endwhile; ?>
			<?php the_posts_pagination(); ?>
		<?php endif; ?>
	</div>
</main>
<?php get_footer(); ?>
