<?php
/**
 * Plugin Name: Site HDIA
 * Description: Administration des projets et des contenus bilingues du site HDIA.
 * Version: 1.5.1
 * Requires PHP: 8.0
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/showcase-copy.php';

function hdia_register_projects(): void {
	register_post_type(
		'hdia_project',
		array(
			'labels' => array(
				'name' => 'Projets',
				'singular_name' => 'Projet',
				'menu_name' => 'Site HDIA',
				'add_new_item' => 'Ajouter un projet',
				'edit_item' => 'Modifier le projet',
				'new_item' => 'Nouveau projet',
				'view_item' => 'Voir le projet',
				'all_items' => 'Projets',
				'search_items' => 'Rechercher des projets',
				'not_found' => 'Aucun projet trouvé.',
				'featured_image' => 'Photo du projet',
				'set_featured_image' => 'Choisir la photo du projet',
			),
			'public' => true,
			'has_archive' => 'projets',
			'rewrite' => array( 'slug' => 'projets', 'with_front' => false ),
			'show_in_rest' => true,
			'menu_icon' => 'dashicons-admin-site-alt3',
			'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
		)
	);
	foreach ( hdia_project_fields() as $key => $field ) {
		register_post_meta(
			'hdia_project',
			'_hdia_' . $key,
			array(
				'type' => 'string',
				'single' => true,
				'revisions_enabled' => true,
				'sanitize_callback' => 'textarea' === $field[1] ? 'sanitize_textarea_field' : 'sanitize_text_field',
			)
		);
	}
}
add_action( 'init', 'hdia_register_projects' );

add_action(
	'admin_menu',
	static function (): void {
		$parent = 'edit.php?post_type=hdia_project';
		remove_submenu_page( $parent, 'post-new.php?post_type=hdia_project' );
		add_submenu_page( $parent, 'Contenu du site HDIA', 'Contenu', 'edit_pages', 'hdia-showcase', 'hdia_showcase_admin' );
	}
);

add_filter(
	'submenu_file',
	static function ( $submenu_file ) {
		return 'post-new.php?post_type=hdia_project' === $submenu_file ? 'edit.php?post_type=hdia_project' : $submenu_file;
	}
);

add_action(
	'pre_get_posts',
	static function ( WP_Query $query ): void {
		if ( $query->is_main_query() && 'hdia_project' === $query->get( 'post_type' ) && ! $query->get( 'orderby' )
			&& ( is_admin() || $query->is_post_type_archive( 'hdia_project' ) ) ) {
			$query->set( 'hdia_project_order', true );
		}
	}
);

add_filter(
	'posts_orderby',
	static function ( string $orderby, WP_Query $query ): string {
		if ( ! $query->get( 'hdia_project_order' ) || 'hdia_project' !== $query->get( 'post_type' ) ) {
			return $orderby;
		}

		global $wpdb;
		$posts = $wpdb->posts;
		$order = "CASE WHEN {$posts}.menu_order > 0 THEN {$posts}.menu_order END";
		return "({$order}) IS NULL ASC, {$order} ASC, {$posts}.post_date DESC, {$posts}.ID DESC";
	},
	10,
	2
);

add_filter(
	'manage_hdia_project_posts_columns',
	static function ( array $columns ): array {
		return array_slice( $columns, 0, 2, true ) + array( 'hdia_position' => 'Ordre d’affichage' ) + array_slice( $columns, 2, null, true );
	}
);

add_action(
	'manage_hdia_project_posts_custom_column',
	static function ( string $column, int $post_id ): void {
		if ( 'hdia_position' === $column ) {
			$position = (int) get_post_field( 'menu_order', $post_id );
			echo esc_html( $position > 0 ? (string) $position : 'Automatique' );
		}
	},
	10,
	2
);

register_activation_hook(
	__FILE__,
	static function (): void {
		hdia_register_projects();
		flush_rewrite_rules( false );
	}
);

function hdia_project_categories(): array {
	return array(
		'transmission' => array( 'Lignes électriques', 'Transmission lines' ),
		'substation'   => array( 'Postes électriques', 'Electrical substations' ),
		'steel'        => array( 'Charpente métallique', 'Steel structures' ),
		'piping'       => array( 'Tuyauterie industrielle', 'Industrial piping' ),
	);
}

function hdia_project_fields(): array {
	return array(
		'location'   => array( 'Lieu / Location', 'text' ),
		'year'       => array( 'Année / Year', 'text' ),
		'category'   => array( 'Domaine / Category', 'select' ),
		'title_en'   => array( 'Title (EN)', 'text' ),
		'excerpt_en' => array( 'Summary (EN)', 'textarea' ),
		'content_en' => array( 'Project description (EN)', 'textarea' ),
		'scope_fr'   => array( 'Périmètre des travaux (FR)', 'textarea' ),
		'scope_en'   => array( 'Scope of work (EN)', 'textarea' ),
		'facts_fr'   => array( 'Repères techniques (FR)', 'textarea' ),
		'facts_en'   => array( 'Technical facts (EN)', 'textarea' ),
	);
}

function hdia_project_value( int $id, string $key ): string {
	return (string) get_post_meta( $id, '_hdia_' . $key, true );
}

function hdia_project_editor( WP_Post $post ): void {
	wp_nonce_field( 'hdia_edit_project', 'hdia_project_nonce' );
	?>
	<p>Rédigez le titre, la description et l’extrait en français dans l’éditeur WordPress. Ajoutez la version anglaise ci-dessous. Séparez les paragraphes anglais par une ligne vide.</p>
	<p>Pour placer un projet, renseignez <strong>Ordre</strong> dans <strong>Modification rapide</strong> de la liste des projets. Les positions positives passent en premier, de la plus petite à la plus grande. Utilisez 0 pour retrouver l’ordre par date.</p>
	<p id="hdia-project-scope-help">Périmètre des travaux : une intervention par ligne.</p>
	<p id="hdia-project-facts-help">Repères techniques : une donnée par ligne au format <code>Libellé | Valeur</code>. Exemple : <code>Tension | 225 kV</code>.</p>
	<?php foreach ( hdia_project_fields() as $key => [ $label, $kind ] ) :
		$value = hdia_project_value( $post->ID, $key );
		$name = 'hdia_project[' . $key . ']';
		$input_id = 'hdia-project-' . $key;
		$help = array( 'scope' => 'hdia-project-scope-help', 'facts' => 'hdia-project-facts-help' )[ explode( '_', $key )[0] ] ?? '';
		?>
		<p>
			<label for="<?php echo esc_attr( $input_id ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label><br>
			<?php if ( 'textarea' === $kind ) : ?>
				<textarea class="widefat" rows="<?php echo 'content_en' === $key ? '7' : '4'; ?>" id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( $name ); ?>" lang="<?php echo str_ends_with( $key, '_en' ) ? 'en' : 'fr'; ?>"<?php if ( $help ) : ?> aria-describedby="<?php echo esc_attr( $help ); ?>"<?php endif; ?>><?php echo esc_textarea( $value ); ?></textarea>
			<?php elseif ( 'select' === $kind ) : ?>
				<select id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( $name ); ?>">
					<option value="">—</option>
					<?php foreach ( hdia_project_categories() as $slug => $labels ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $value, $slug ); ?>><?php echo esc_html( $labels[0] ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php else : ?>
				<input class="widefat" type="text" id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
			<?php endif; ?>
		</p>
	<?php endforeach;
}

add_action(
	'add_meta_boxes_hdia_project',
	static function (): void {
		add_meta_box( 'hdia-project-details', 'Informations du projet · FR / EN', 'hdia_project_editor', 'hdia_project', 'normal', 'high' );
	}
);

add_action(
	'save_post_hdia_project',
	static function ( int $post_id ): void {
		$nonce = $_POST['hdia_project_nonce'] ?? '';
		if ( ! is_string( $nonce ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'hdia_edit_project' )
			|| wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$input = isset( $_POST['hdia_project'] ) && is_array( $_POST['hdia_project'] ) ? wp_unslash( $_POST['hdia_project'] ) : array();
		foreach ( hdia_project_fields() as $key => $field ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}
			$value = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? $input[ $key ] : '';
			if ( 'select' === $field[1] && ! array_key_exists( $value, hdia_project_categories() ) ) {
				$value = '';
			}
			update_post_meta( $post_id, '_hdia_' . $key, wp_slash( $value ) );
		}
	}
);
