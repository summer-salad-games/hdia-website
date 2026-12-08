<?php
/**
 * Template Name: HDIA Expertises
 */

get_header();
?>
<main id="main">
	<header class="interior-heading">
		<div class="shell">
			<a class="back-link" href="<?php echo esc_url( hdia_home() ); ?>"><?php hdia_icon( 'back' ); ?> <?php echo esc_html( hdia_t( 'Accueil', 'Home' ) ); ?></a>
			<h1><?php echo esc_html( hdia_copy( 'services_title' ) ); ?></h1>
			<p><?php echo esc_html( hdia_copy( 'services_intro' ) ); ?></p>
		</div>
	</header>

	<div class="shell capability-list">
		<?php foreach ( hdia_capabilities() as $key => $capability ) : ?>
			<section class="capability-detail" id="<?php echo esc_attr( $capability['slug'] ); ?>">
				<div class="profile-copy">
					<h2><?php echo esc_html( hdia_copy( $key . '_title' ) ); ?></h2>
					<p><?php echo esc_html( hdia_copy( $key . '_copy' ) ); ?></p>
					<p><?php echo esc_html( hdia_copy( $key . '_detail' ) ); ?></p>
					<ul class="scope-list">
						<?php foreach ( preg_split( '/\R/u', hdia_copy( $key . '_scope' ), -1, PREG_SPLIT_NO_EMPTY ) as $item ) : ?>
							<li><?php echo esc_html( $item ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
				<figure class="document-photo">
					<img src="<?php echo esc_url( hdia_asset( 'images/' . $capability['image'] ) ); ?>" width="1100" height="760" loading="lazy" decoding="async" alt="<?php echo esc_attr( $capability['alt'] ); ?>">
				</figure>
			</section>
		<?php endforeach; ?>
	</div>
	<?php get_template_part( 'template-parts/contact' ); ?>
</main>
<?php get_footer(); ?>
