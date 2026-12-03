<?php
/**
 * Navigation de l'en-tête : liens définis dans le thème + bouton de recherche.
 *
 * Le reste de l'en-tête (logo, fond, taille) vient toujours de la partie de modèle « header ».
 * Seul le bloc Navigation qui a la classe « header-nav » est remplacé : le menu est le même sur
 * tous les sites (local, site de l'équipe), quel que soit le menu enregistré dans WordPress.
 * Une page absente ou non publiée est simplement retirée du menu.
 *
 * @package Les_Renardiere
 */

/**
 * Liens du menu principal.
 *
 * Chaque entrée : [ libellé, slug de la page ] ou [ libellé, null, sous-menu ].
 * Une entrée avec sous-menu n'est pas une page (voir les_renardiere_nav_rubrique_sans_lien()).
 *
 * @return array
 */
function les_renardiere_menu_principal() {
	return array(
		array(
			'Le collège',
			null,
			array(
				array(
					'Vie scolaire',
					null,
					array(
						array( 'Visite guidée de l’établissement', 'le-college/visite' ),
						array( 'Infos pratiques', 'le-college/infos-pratiques' ),
						array( 'Le mot de la principale', 'le-mot-du-principal' ),
						array( 'Orientation', 'orientation' ),
						array( 'Découverte des métiers', 'decouverte-des-metiers' ),
					),
				),
				array(
					'Vie au collège',
					null,
					array(
						array( 'Les travaux des élèves', 'le-college/travaux-des-eleves' ),
						array( 'Atelier Journalisme', 'atelier-journalisme' ),
						array( 'Atelier Robotique', 'atelier-robotique' ),
						array( 'Web Radio', 'web-radio' ),
						array( 'Les éco-délégués', 'les-eco-delegues' ),
						array( 'Conseil de la vie collégienne', 'conseil-de-la-vie-collegiene' ),
						array( 'CHAM', 'cham' ),
					),
				),
				array( 'Matières enseignées', 'actualite-matiere' ),
			),
		),
		array(
			'Section internationale',
			null,
			array(
				array( 'Section internationale arabe', 'section-international-arabe' ),
				array( 'Section internationale américaine', 'si-anglais' ),
			),
		),
		array( 'Classe ULIS', 'classe-ulis' ),
		array( 'Actualités', 'actualites' ), // Page des articles (Réglages → Lecture).
		array( 'Contact', 'contact' ),
	);
}

/**
 * Adresse d'une entrée du menu (« actualites » = page des articles).
 *
 * @param string $slug Slug de la page.
 * @return string Adresse, ou chaîne vide si la page n'existe pas.
 */
function les_renardiere_menu_url( $slug ) {
	if ( 'actualites' === $slug ) {
		$page = (int) get_option( 'page_for_posts' );
		return $page ? get_permalink( $page ) : home_url( '/' );
	}

	return les_renardiere_page_url( $slug );
}

/**
 * Convertit les entrées du menu en blocs Navigation (lien ou sous-menu).
 *
 * @param array $entrees Entrées (voir les_renardiere_menu_principal()).
 * @return array Blocs analysés, prêts pour render_block().
 */
function les_renardiere_menu_blocs( $entrees ) {
	$blocs = array();

	foreach ( $entrees as $entree ) {
		if ( ! empty( $entree[2] ) ) {
			$enfants = les_renardiere_menu_blocs( $entree[2] );
			if ( ! $enfants ) {
				continue;
			}
			$nom   = 'core/navigation-submenu';
			$attrs = array( 'label' => $entree[0] );
		} else {
			$url = les_renardiere_menu_url( $entree[1] );
			if ( ! $url ) {
				continue;
			}
			$nom     = 'core/navigation-link';
			$attrs   = array(
				'label' => $entree[0],
				'url'   => $url,
				'kind'  => 'post-type',
				'type'  => 'page',
			);
			$enfants = array();
		}

		$blocs[] = array(
			'blockName'    => $nom,
			'attrs'        => $attrs,
			'innerBlocks'  => $enfants,
			'innerHTML'    => '',
			'innerContent' => array_fill( 0, count( $enfants ), null ),
		);
	}

	return $blocs;
}

/**
 * Remplace le menu du bloc Navigation de l'en-tête et ajoute le bouton de recherche à sa droite.
 *
 * @param string|null $pre_render  Rendu déjà fourni par un autre filtre.
 * @param array       $parsed_block Bloc analysé.
 * @return string|null
 */
function les_renardiere_nav_entete( $pre_render, $parsed_block ) {
	static $en_cours = false;

	if ( null !== $pre_render || $en_cours || 'core/navigation' !== $parsed_block['blockName'] ) {
		return $pre_render;
	}

	$classes = isset( $parsed_block['attrs']['className'] ) ? $parsed_block['attrs']['className'] : '';
	if ( ! in_array( 'header-nav', explode( ' ', $classes ), true ) ) {
		return $pre_render;
	}

	$enfants = les_renardiere_menu_blocs( les_renardiere_menu_principal() );

	$nav = $parsed_block;
	unset( $nav['attrs']['ref'] );
	$nav['attrs']['showSubmenuIcon']     = false; // Pas de flèche à côté des rubriques.
	$nav['attrs']['openSubmenusOnClick'] = false; // Sous-menus ouverts au survol.
	$nav['innerBlocks']                  = $enfants;
	$nav['innerHTML']                    = '';
	$nav['innerContent']                 = array_fill( 0, count( $enfants ), null );

	$recherche = array(
		'blockName'    => 'core/search',
		'attrs'        => array(
			'label'               => __( 'Rechercher', 'les-renardiere' ),
			'showLabel'           => false,
			'placeholder'         => __( 'Rechercher sur le site…', 'les-renardiere' ),
			'buttonText'          => __( 'Rechercher', 'les-renardiere' ),
			'buttonPosition'      => 'button-only',
			'buttonUseIcon'       => true,
			'isSearchFieldHidden' => true,
			'className'           => 'header-recherche',
		),
		'innerBlocks'  => array(),
		'innerHTML'    => '',
		'innerContent' => array(),
	);

	$en_cours = true;
	$html     = render_block( $nav ) . render_block( $recherche );
	$en_cours = false;

	return $html;
}
add_filter( 'pre_render_block', 'les_renardiere_nav_entete', 10, 2 );
