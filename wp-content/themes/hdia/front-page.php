<?php get_header(); ?>
<main id="main">
	<section class="hero" aria-labelledby="hero-title">
		<figure class="hero-image">
			<picture>
				<source media="(max-width: 700px)" srcset="<?php echo esc_url( hdia_asset( 'images/structural-frame-mobile.jpg' ) ); ?>">
				<img src="<?php echo esc_url( hdia_asset( 'images/structural-frame.jpg' ) ); ?>" width="2250" height="1253" alt="<?php echo esc_attr( hdia_t( 'Vue aérienne de la charpente en acier d’un bâtiment en construction', 'Aerial view of a building’s steel frame under construction' ) ); ?>" fetchpriority="high">
			</picture>
		</figure>
		<div class="shell hero-layout">
			<div class="hero-content">
				<p class="eyebrow"><?php echo esc_html( hdia_t( 'Construction métallique en Tunisie', 'Steelwork contractor in Tunisia' ) ); ?></p>
				<h1 id="hero-title"><?php echo esc_html( preg_replace( '/\s+/', ' ', hdia_copy( 'hero_title' ) ) . ' ' . hdia_copy( 'hero_accent' ) ); ?></h1>
				<p class="hero-description"><?php echo esc_html( hdia_copy( 'hero_intro' ) ); ?></p>
				<div class="hero-actions">
					<a class="button button-primary" href="<?php echo esc_url( hdia_page_url( 'expertises' ) ); ?>"><?php echo esc_html( hdia_t( 'Nos expertises', 'Our expertise' ) ); ?> <?php hdia_icon( 'arrow' ); ?></a>
					<a class="text-link" href="<?php echo esc_url( hdia_archive_url() ); ?>"><?php echo esc_html( hdia_t( 'Voir les références', 'View project references' ) ); ?></a>
				</div>
			</div>
		</div>
	</section>

	<section id="entreprise" class="company-overview" aria-labelledby="company-overview-title">
		<div class="shell overview-layout">
			<div class="section-heading">
				<h2 id="company-overview-title"><?php echo esc_html( hdia_copy( 'about_title' ) ); ?></h2>
				<p class="section-intro"><?php echo esc_html( hdia_copy( 'about_copy' ) ); ?></p>
				<p class="section-intro"><?php echo esc_html( hdia_copy( 'about_delivery' ) ); ?></p>
				<a class="inline-link" href="<?php echo esc_url( hdia_page_url( 'entreprise' ) ); ?>"><?php echo esc_html( hdia_t( 'Découvrir l’entreprise', 'Learn more about HDIA' ) ); ?> <?php hdia_icon( 'arrow' ); ?></a>
			</div>
			<dl class="credential-list">
				<div><dt><?php echo esc_html( hdia_t( 'Année de création', 'Year founded' ) ); ?></dt><dd><?php echo esc_html( hdia_copy( 'founding_year' ) ); ?></dd></div>
				<div><dt><?php echo esc_html( hdia_t( 'Agrément BTP', 'Contractor approval' ) ); ?></dt><dd><?php echo esc_html( hdia_copy( 'approval_grade' ) ); ?></dd></div>
				<div><dt><?php echo esc_html( hdia_t( 'Collaborateurs qualifiés', 'Skilled personnel' ) ); ?></dt><dd><?php echo esc_html( hdia_copy( 'workforce' ) ); ?></dd></div>
			</dl>
		</div>
	</section>

	<section id="expertises" class="section services">
		<div class="shell">
			<div class="section-banner">
				<div>
					<h2><?php echo esc_html( hdia_copy( 'services_title' ) ); ?></h2>
					<p class="section-intro"><?php echo esc_html( hdia_copy( 'services_intro' ) ); ?></p>
				</div>
			</div>
			<div class="service-grid">
				<?php foreach ( hdia_capabilities() as $key => $capability ) : ?>
					<article class="service-item" id="<?php echo esc_attr( $capability['slug'] ); ?>">
						<figure class="service-image">
							<img src="<?php echo esc_url( hdia_asset( 'images/' . $capability['image'] ) ); ?>" width="1100" height="700" loading="lazy" decoding="async" alt="<?php echo esc_attr( $capability['alt'] ); ?>">
						</figure>
						<div class="service-summary">
							<h3><?php echo esc_html( hdia_copy( $key . '_title' ) ); ?></h3>
							<p><?php echo esc_html( hdia_copy( $key . '_copy' ) ); ?></p>
							<a class="inline-link" href="<?php echo esc_url( hdia_page_url( 'expertises', $capability['slug'] ) ); ?>"><?php echo esc_html( hdia_t( 'Périmètre des travaux', 'Scope of work' ) ); ?> <?php hdia_icon( 'arrow' ); ?></a>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section id="projets" class="section projects-section">
		<div class="shell">
			<div class="section-banner">
				<div>
					<h2><?php echo esc_html( hdia_copy( 'projects_title' ) ); ?></h2>
					<p class="section-intro"><?php echo esc_html( hdia_copy( 'projects_intro' ) ); ?></p>
				</div>
				<a class="button button-outline" href="<?php echo esc_url( hdia_archive_url() ); ?>"><?php echo esc_html( hdia_t( 'Tous les projets', 'All projects' ) ); ?> <?php hdia_icon( 'arrow' ); ?></a>
			</div>
			<?php
			$projects = new WP_Query( array( 'post_type' => 'hdia_project', 'posts_per_page' => 4, 'no_found_rows' => true, 'hdia_project_order' => true ) );
			if ( $projects->have_posts() ) :
				?>
				<div class="reference-grid">
					<?php while ( $projects->have_posts() ) : $projects->the_post(); ?>
						<?php get_template_part( 'template-parts/project-card', null, array( 'layout' => 0 === $projects->current_post ? 'featured' : 'compact' ) ); ?>
					<?php endwhile; ?>
				</div>
				<?php wp_reset_postdata(); ?>
			<?php else : ?>
				<p><?php echo esc_html( hdia_t( 'Aucun projet publié pour le moment.', 'No projects have been published yet.' ) ); ?></p>
			<?php endif; ?>
		</div>
	</section>
	<?php get_template_part( 'template-parts/contact' ); ?>
</main>
<?php get_footer(); ?>
