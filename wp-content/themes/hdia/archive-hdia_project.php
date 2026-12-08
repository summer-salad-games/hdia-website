<?php get_header(); ?>
<main id="main">
	<section class="interior-heading">
		<div class="shell">
			<a class="back-link" href="<?php echo esc_url( hdia_home() ); ?>"><?php hdia_icon( 'back' ); ?> <?php echo esc_html( hdia_t( 'Accueil', 'Home' ) ); ?></a>
			<h1><?php echo esc_html( hdia_t( 'Nos projets', 'Our projects' ) ); ?></h1>
			<p><?php echo esc_html( hdia_copy( 'projects_intro' ) ); ?></p>
		</div>
	</section>
	<section class="section archive-grid-section">
		<div class="shell">
			<?php if ( have_posts() ) : ?>
				<div class="project-grid archive-grid">
					<?php while ( have_posts() ) : the_post(); ?>
						<?php get_template_part( 'template-parts/project-card' ); ?>
					<?php endwhile; ?>
				</div>
				<?php
				the_posts_pagination(
					array(
						'prev_text' => hdia_t( 'Précédent', 'Previous' ),
						'next_text' => hdia_t( 'Suivant', 'Next' ),
						'screen_reader_text' => hdia_t( 'Navigation des projets', 'Project navigation' ),
						'aria_label' => hdia_t( 'Navigation des projets', 'Project navigation' ),
						'add_args' => 'en' === hdia_language() ? array( 'lang' => 'en' ) : array(),
					)
				);
				?>
			<?php else : ?>
				<p><?php echo esc_html( hdia_t( 'Aucun projet publié pour le moment.', 'No projects have been published yet.' ) ); ?></p>
			<?php endif; ?>
		</div>
	</section>
	<?php get_template_part( 'template-parts/contact' ); ?>
</main>
<?php get_footer(); ?>
