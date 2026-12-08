<?php
/**
 * Template Name: HDIA Entreprise
 */

get_header();
?>
<main id="main">
	<header class="interior-heading">
		<div class="shell">
			<a class="back-link" href="<?php echo esc_url( hdia_home() ); ?>"><?php hdia_icon( 'back' ); ?> <?php echo esc_html( hdia_t( 'Accueil', 'Home' ) ); ?></a>
			<div class="company-intro-layout">
				<div class="company-intro-copy">
					<h1><?php echo esc_html( hdia_copy( 'company_title' ) ); ?></h1>
					<p><?php echo esc_html( hdia_copy( 'company_intro' ) ); ?></p>
				</div>
				<section class="company-approval">
					<h2><?php hdia_icon( 'shield' ); ?> <?php echo esc_html( hdia_t( 'Agrément BTP', 'Contractor approval' ) ); ?></h2>
					<p><?php echo esc_html( hdia_copy( 'approval' ) ); ?></p>
				</section>
			</div>
		</div>
	</header>
	<div class="shell company-dossier">
		<?php
		$profiles = array(
			'company_people' => array( 762, hdia_t( 'Ouvriers découpant des éléments métalliques', 'Workers cutting steel components' ) ),
			'company_equipment' => array( 930, hdia_t( 'Chariot télescopique sur un chantier', 'Telescopic handler at a construction site' ) ),
			'company_delivery' => array( 826, hdia_t( 'Deux personnes en casque examinent un plan sur un chantier', 'Two people in hard hats reviewing a plan on site' ) ),
		);
		foreach ( $profiles as $key => [ $height, $alt ] ) :
			$heading_id = str_replace( '_', '-', $key ) . '-title';
			?>
			<section class="company-story" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
				<div class="profile-copy">
					<h2 id="<?php echo esc_attr( $heading_id ); ?>"><?php echo esc_html( hdia_copy( $key . '_title' ) ); ?></h2>
					<p><?php echo esc_html( hdia_copy( $key ) ); ?></p>
				</div>
				<figure class="document-photo">
					<img src="<?php echo esc_url( hdia_asset( 'images/' . str_replace( '_', '-', $key ) . '.jpg' ) ); ?>" width="1240" height="<?php echo esc_attr( (string) $height ); ?>" loading="lazy" decoding="async" alt="<?php echo esc_attr( $alt ); ?>">
				</figure>
			</section>
		<?php endforeach; ?>
		<section class="company-facts">
			<h2><?php echo esc_html( hdia_t( 'Fiche entreprise', 'Company details' ) ); ?></h2>
			<dl>
				<div>
					<dt><?php echo esc_html( hdia_t( 'Siège social', 'Registered office' ) ); ?></dt>
					<dd><?php echo esc_html( hdia_copy( 'address' ) ); ?></dd>
				</div>
				<div>
					<dt><?php echo esc_html( hdia_t( 'Année de création', 'Year founded' ) ); ?></dt>
					<dd><?php echo esc_html( hdia_copy( 'founding_year' ) ); ?></dd>
				</div>
				<div>
					<dt><?php echo esc_html( hdia_t( 'Identifiant unique', 'Company registration' ) ); ?></dt>
					<dd><?php echo esc_html( hdia_copy( 'registration' ) ); ?></dd>
				</div>
				<div>
					<dt><?php echo esc_html( hdia_t( 'Collaborateurs qualifiés', 'Skilled personnel' ) ); ?></dt>
					<dd><?php echo esc_html( hdia_copy( 'workforce' ) ); ?></dd>
				</div>
			</dl>
		</section>
	</div>
	<?php get_template_part( 'template-parts/contact' ); ?>
</main>
<?php get_footer(); ?>
