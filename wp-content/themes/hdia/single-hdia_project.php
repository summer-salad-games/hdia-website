<?php get_header(); ?>
<main id="main">
	<?php while ( have_posts() ) : the_post();
		$id = get_the_ID();
		$translated = hdia_project_value( $id, 'content_en' );
		$category = hdia_category_label( $id );
		$summary = hdia_client_excerpt( $id );
		$english = 'en' === hdia_language();
		$summary_language = $english && '' === hdia_project_value( $id, 'excerpt_en' ) && '' === $translated ? 'fr' : hdia_language();
		list( $scope, $scope_language ) = hdia_case_lines( $id, 'scope' );
		list( $technical_facts, $facts_language ) = hdia_case_lines( $id, 'facts' );
		$facts = array(
			array( hdia_t( 'Lieu', 'Location' ), hdia_project_value( $id, 'location' ), hdia_language() ),
			array( hdia_t( 'Année de référence', 'Reference year' ), hdia_project_value( $id, 'year' ), hdia_language() ),
			array( hdia_t( 'Domaine', 'Category' ), $category, hdia_language() ),
		);
		foreach ( $technical_facts as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			if ( isset( $parts[1] ) && '' !== $parts[0] && '' !== $parts[1] ) {
				$facts[] = array( $parts[0], $parts[1], $facts_language );
			}
		}
		?>
		<article>
			<header class="interior-heading detail-heading">
				<div class="shell">
					<a class="back-link" href="<?php echo esc_url( hdia_archive_url() ); ?>"><?php hdia_icon( 'back' ); ?> <?php echo esc_html( hdia_t( 'Tous les projets', 'All projects' ) ); ?></a>
					<?php if ( $category ) : ?><p class="eyebrow"><?php echo esc_html( $category ); ?></p><?php endif; ?>
					<h1<?php if ( $english && '' === hdia_project_value( $id, 'title_en' ) ) : ?> lang="fr"<?php endif; ?>><?php echo esc_html( hdia_client_title( $id ) ); ?></h1>
					<?php if ( '' !== $summary ) : ?><p lang="<?php echo esc_attr( $summary_language ); ?>"><?php echo esc_html( wp_strip_all_tags( $summary ) ); ?></p><?php endif; ?>
				</div>
			</header>
			<div class="shell detail-layout">
				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="detail-image">
						<?php the_post_thumbnail( 'large', array( 'sizes' => '(min-width: 1100px) 850px, 100vw' ) ); ?>
					</figure>
				<?php endif; ?>
				<?php if ( array_filter( array_column( $facts, 1 ) ) ) : ?>
					<aside class="project-facts">
						<h2><?php echo esc_html( hdia_t( 'Fiche technique', 'Project facts' ) ); ?></h2>
						<dl>
							<?php foreach ( $facts as [ $label, $value, $language ] ) : ?>
								<?php if ( '' !== $value ) : ?>
									<div lang="<?php echo esc_attr( $language ); ?>"><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
								<?php endif; ?>
							<?php endforeach; ?>
						</dl>
					</aside>
				<?php endif; ?>
				<div class="entry-content case-overview">
					<?php if ( ( $english && '' !== $translated ) || '' !== trim( get_post_field( 'post_content', $id ) ) ) : ?>
						<h2><?php echo esc_html( $scope ? hdia_t( 'Contexte du projet', 'Project overview' ) : hdia_t( 'Périmètre des travaux', 'Scope of work' ) ); ?></h2>
						<?php if ( $english && '' !== $translated ) : ?>
							<?php echo wpautop( esc_html( $translated ) ); ?>
						<?php else : ?>
							<div lang="fr"><?php the_content(); ?></div>
						<?php endif; ?>
					<?php endif; ?>
					<?php if ( $scope ) : ?>
						<section class="case-scope">
							<h2><?php echo esc_html( hdia_t( 'Périmètre des travaux de HDIA', 'HDIA’s scope of work' ) ); ?></h2>
							<ul class="scope-list" lang="<?php echo esc_attr( $scope_language ); ?>">
								<?php foreach ( $scope as $item ) : ?><li><?php echo esc_html( $item ); ?></li><?php endforeach; ?>
							</ul>
						</section>
					<?php endif; ?>
				</div>
			</div>
		</article>
	<?php endwhile; ?>
	<?php get_template_part( 'template-parts/contact' ); ?>
</main>
<?php get_footer(); ?>
