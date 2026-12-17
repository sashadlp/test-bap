<?php
/**
 * Functions which enhance the theme by hooking into WordPress
 *
 * @package Les_Renardiere
 */

/**
 * Adds custom classes to the array of body classes.
 *
 * @param array $classes Classes for the body element.
 * @return array
 */
function les_renardiere_body_classes( $classes ) {
	// Adds a class of hfeed to non-singular pages.
	if ( ! is_singular() ) {
		$classes[] = 'hfeed';
	}

	// Le thème n'a pas de barre latérale.
	$classes[] = 'no-sidebar';

	return $classes;
}
add_filter( 'body_class', 'les_renardiere_body_classes' );

/**
 * Adresse d'une page publiée à partir de son slug (ex. « contact »).
 *
 * Utilise le vrai permalien de la page : le lien reste bon si WordPress est dans un sous-dossier
 * ou si la structure des permaliens change.
 *
 * @param string $slug Slug (ou chemin, ex. « parent/enfant ») de la page.
 * @return string Adresse de la page, ou chaîne vide si elle n'existe pas ou n'est pas publiée.
 */
function les_renardiere_page_url( $slug ) {
	$page = get_page_by_path( $slug );

	// Page rangée sous une autre (ex. « le-college/travaux-des-eleves ») : recherche par identifiant seul.
	if ( ! $page && false === strpos( $slug, '/' ) ) {
		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'name'           => $slug,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'no_found_rows'  => true,
			)
		);
		$page  = $pages ? $pages[0] : null;
	}

	if ( ! $page || 'publish' !== get_post_status( $page ) ) {
		return '';
	}

	return get_permalink( $page );
}

/**
 * Add a pingback url auto-discovery header for single posts, pages, or attachments.
 */
function les_renardiere_pingback_header() {
	if ( is_singular() && pings_open() ) {
		printf( '<link rel="pingback" href="%s">', esc_url( get_bloginfo( 'pingback_url' ) ) );
	}
}
add_action( 'wp_head', 'les_renardiere_pingback_header' );

/**
 * Menus (en-tête et pied de page) : marque le lien de la page actuelle.
 *
 * Les liens du menu sont souvent des adresses personnalisées, donc WordPress ne sait pas
 * lequel correspond à la page affichée. On compare le chemin du lien à celui de la page :
 * le lien reçoit aria-current="page" et son <li> la classe « is-current »
 * (la rubrique parente, qui n'est pas une page, est repérée en CSS avec :has(), voir _header.scss).
 *
 * @param string $block_content HTML du bloc.
 * @param array  $block         Bloc (nom et attributs).
 * @return string
 */
function les_renardiere_nav_lien_actuel( $block_content, $block ) {
	if ( 'core/navigation-link' !== $block['blockName'] || empty( $block['attrs']['url'] ) ) {
		return $block_content;
	}

	$chemin_lien = wp_parse_url( $block['attrs']['url'], PHP_URL_PATH );
	$chemin_page = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';

	if ( ! $chemin_lien || ! $chemin_page || trailingslashit( $chemin_lien ) !== trailingslashit( $chemin_page ) ) {
		return $block_content;
	}

	$html = new WP_HTML_Tag_Processor( $block_content );
	if ( $html->next_tag( 'li' ) ) {
		$html->add_class( 'is-current' );
		if ( $html->next_tag( 'a' ) ) {
			$html->set_attribute( 'aria-current', 'page' );
		}
	}

	return $html->get_updated_html();
}
add_filter( 'render_block', 'les_renardiere_nav_lien_actuel', 10, 2 );

/**
 * Menus : une entrée qui a des sous-menus (Vie scolaire, Vie au collège…) n'est pas une page.
 *
 * Son libellé n'a plus de lien, quelle que soit l'adresse saisie dans l'éditeur (page, « # »…) :
 * au survol, il ouvre seulement le sous-menu. Pour le clavier : le bouton flèche, ou, sans flèche
 * (menu de l'en-tête, inc/navigation.php), le libellé lui-même peut recevoir le focus.
 *
 * @param string        $block_content HTML du bloc.
 * @param array         $block         Bloc (nom et attributs).
 * @param WP_Block|null $instance      Bloc rendu (pour savoir si la flèche est affichée).
 * @return string
 */
function les_renardiere_nav_rubrique_sans_lien( $block_content, $block, $instance = null ) {
	if ( 'core/navigation-submenu' !== $block['blockName'] ) {
		return $block_content;
	}

	$html = new WP_HTML_Tag_Processor( $block_content );

	// Le premier lien après le <li> est le libellé de la rubrique (ses sous-liens viennent après).
	if ( $html->next_tag( 'li' ) && $html->next_tag() && 'A' === $html->get_tag() && $html->has_class( 'wp-block-navigation-item__content' ) ) {
		$html->remove_attribute( 'href' );
		$html->remove_attribute( 'aria-current' );

		if ( $instance instanceof WP_Block && empty( $instance->context['showSubmenuIcon'] ) ) {
			$html->set_attribute( 'tabindex', '0' );
		}
	}

	return $html->get_updated_html();
}
add_filter( 'render_block', 'les_renardiere_nav_rubrique_sans_lien', 10, 3 );

/**
 * Rubrique principale d'un article : sa catégorie la plus précise (une sous-catégorie si
 * possible, ex. « SI Américaine » plutôt que « Pédagogie »), hors catégorie par défaut et « Non classé ».
 *
 * @param int|WP_Post|null $post Article (par défaut : l'article courant).
 * @return WP_Term|null
 */
function les_renardiere_rubrique_principale( $post = null ) {
	$post       = get_post( $post );
	$par_defaut = (int) get_option( 'default_category' );
	$categories = $post ? get_the_category( $post->ID ) : array();
	$categories = array_values(
		array_filter(
			$categories,
			function ( $categorie ) use ( $par_defaut ) {
				return $categorie->term_id !== $par_defaut && ! in_array( $categorie->slug, array( 'non-classe', 'uncategorized' ), true );
			}
		)
	);

	foreach ( $categories as $categorie ) {
		if ( $categorie->parent ) {
			return $categorie;
		}
	}

	return $categories ? $categories[0] : null;
}

/**
 * Temps de lecture estimé (200 mots par minute), ex. « 2 min de lecture ».
 *
 * @param int|WP_Post|null $post Article (par défaut : l'article courant).
 * @return string
 */
function les_renardiere_temps_lecture( $post = null ) {
	$texte   = trim( wp_strip_all_tags( strip_shortcodes( (string) get_post_field( 'post_content', $post ) ) ) );
	$mots    = '' === $texte ? 0 : count( preg_split( '/\s+/u', $texte ) );
	$minutes = max( 1, (int) ceil( $mots / 200 ) );

	/* translators: %s: nombre de minutes. */
	return sprintf( __( '%s min de lecture', 'les-renardiere' ), number_format_i18n( $minutes ) );
}

/**
 * Photos d'un article (single.php) : retirées du texte pour aller dans les bandeaux bleus du cadre.
 * Première moitié en haut (sous la citation), seconde moitié en bas (avant la citation).
 * Nombre impair : la photo du milieu reste à sa place dans le texte. Une seule photo : en haut.
 *
 * Photos reconnues : blocs Image, photos d'un bloc Galerie, paragraphes ne contenant que des images.
 *
 * @param string $content Contenu de l'article (après the_content).
 * @return array { contenu, haut, bas } : texte sans les photos déplacées, et HTML des photos (<figure>).
 */
function les_renardiere_extraire_photos( $content ) {
	$image = '(?:<a\b[^>]*>\s*<img\b[^>]*>\s*</a>|<img\b[^>]*>)';
	$blocs = '#<figure\b[^>]*\bwp-block-gallery\b.*?</figure>\s*(?:<figcaption\b.*?</figcaption>\s*)?</figure>'
		. '|<figure\b[^>]*\bwp-block-image\b[^>]*>(?:(?!</?figure\b).)*</figure>'
		. '|<p\b[^>]*>(?:\s|&nbsp;|<br\s*/?>|' . $image . ')+</p>#is';

	if ( ! preg_match_all( $blocs, $content, $trouves, PREG_OFFSET_CAPTURE ) ) {
		return array( 'contenu' => $content, 'haut' => array(), 'bas' => array() );
	}

	// Chaque bloc trouvé => ses photos, une <figure> par photo (légende comprise).
	$photos = array();
	foreach ( $trouves[0] as $n => $bloc ) {
		if ( preg_match( '#^<figure\b[^>]*\bwp-block-gallery\b#i', $bloc[0] ) ) {
			preg_match_all( '#<figure\b[^>]*\bwp-block-image\b[^>]*>.*?</figure>#is', $bloc[0], $unites );
			$unites = $unites[0];
		} elseif ( 0 === stripos( $bloc[0], '<figure' ) ) {
			$unites = array( $bloc[0] );
		} else {
			preg_match_all( '#' . $image . '#is', $bloc[0], $unites );
			$unites = array_map(
				function ( $img ) {
					return '<figure>' . $img . '</figure>';
				},
				$unites[0]
			);
		}
		foreach ( $unites as $unite ) {
			$photos[] = array( 'bloc' => $n, 'html' => $unite );
		}
	}

	$total  = count( $photos );
	$moitie = intdiv( $total, 2 );
	$haut   = array_slice( $photos, 0, $moitie );
	$bas    = array_slice( $photos, $total - $moitie );
	$reste  = $total % 2 ? array( $photos[ $moitie ] ) : array();

	// Une seule photo : dans le bandeau du haut.
	if ( 1 === $total ) {
		$haut  = $photos;
		$reste = array();
	}

	// Remplace chaque bloc par la photo qui reste dans le texte (ou rien), de la fin vers le début.
	foreach ( array_reverse( $trouves[0], true ) as $n => $bloc ) {
		$garde = '';
		foreach ( $reste as $photo ) {
			if ( $photo['bloc'] === $n ) {
				$garde .= $photo['html'];
			}
		}
		$content = substr_replace( $content, $garde, $bloc[1], strlen( $bloc[0] ) );
	}

	return array(
		'contenu' => $content,
		'haut'    => array_map( 'les_renardiere_photo_nette', wp_list_pluck( $haut, 'html' ) ),
		'bas'     => array_map( 'les_renardiere_photo_nette', wp_list_pluck( $bas, 'html' ) ),
	);
}

/**
 * Photo d'un bandeau d'article : remplace l'image insérée dans le texte (souvent en taille « moyenne »,
 * 300 px) par l'image de la médiathèque en grand. Sans ça, le navigateur charge le petit fichier
 * et l'agrandit dans le bandeau : la photo est floue.
 *
 * @param string $html <figure> contenant une image.
 * @return string
 */
function les_renardiere_photo_nette( $html ) {
	if ( ! preg_match( '#<img\b[^>]*>#i', $html, $img ) ) {
		return $html;
	}
	$balise = $img[0];

	// Identifiant de l'image : classe « wp-image-123 », sinon retrouvé à partir de l'adresse du fichier
	// (en retirant le suffixe de taille, ex. photo-300x225.jpg => photo.jpg).
	$id = preg_match( '#\bwp-image-(\d+)\b#', $balise, $m ) ? (int) $m[1] : 0;
	if ( ! $id && preg_match( '#\bsrc=["\']([^"\']+)["\']#i', $balise, $src ) ) {
		$original = preg_replace( '#-\d+x\d+(\.[a-z0-9]+)$#i', '$1', $src[1] );
		$id       = attachment_url_to_postid( $original );
		if ( ! $id ) {
			$id = attachment_url_to_postid( preg_replace( '#(\.[a-z0-9]+)$#i', '-scaled$1', $original ) );
		}
	}
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		// Image inconnue de la médiathèque : on la garde, sans l'agrandir au-delà de sa largeur.
		$largeur = preg_match( '#\bwidth=["\']?(\d+)#i', $balise, $w ) ? (int) $w[1] : 0;
		return les_renardiere_photo_largeur_max( $html, $largeur );
	}

	// Largeur réelle du fichier d'origine : la photo ne sera jamais affichée plus grande (sinon floue).
	$meta    = wp_get_attachment_metadata( $id );
	$largeur = isset( $meta['width'] ) ? (int) $meta['width'] : 0;
	$html    = les_renardiere_photo_largeur_max( $html, $largeur );

	$alt   = preg_match( '#\balt=["\']([^"\']*)["\']#i', $balise, $a ) ? html_entity_decode( $a[1], ENT_QUOTES, 'UTF-8' ) : '';
	$nette = wp_get_attachment_image(
		$id,
		'large',
		false,
		array(
			'alt'     => $alt,
			'loading' => 'lazy',
			// Largeur réelle dans le bandeau : toute la largeur sur téléphone, environ 700 px au-delà.
			'sizes'   => '(max-width: 700px) 100vw, 700px',
		)
	);

	return $nette ? str_replace( $balise, $nette, $html ) : $html;
}

/**
 * Ajoute à la <figure> sa largeur maximale (variable CSS --photo-max, lue dans _article.scss).
 *
 * @param string $html    <figure> d'une photo.
 * @param int    $largeur Largeur réelle de l'image en pixels (0 : inconnue, rien n'est ajouté).
 * @return string
 */
function les_renardiere_photo_largeur_max( $html, $largeur ) {
	if ( $largeur <= 0 ) {
		return $html;
	}
	// Petite photo (moins de 500 px) : agrandie légèrement, 1,4 fois au plus et jamais au-delà
	// de 500 px, pour qu'elle reste nette. Les autres gardent leur taille d'origine.
	if ( $largeur < 500 ) {
		$largeur = min( (int) round( $largeur * 1.4 ), 500 );
	}
	$style = '--photo-max:' . $largeur . 'px;';
	if ( preg_match( '#^<figure\b[^>]*\bstyle=["\']#i', $html ) ) {
		return preg_replace( '#^(<figure\b[^>]*\bstyle=["\'])#i', '$1' . $style, $html, 1 );
	}
	return preg_replace( '#^<figure\b#i', '<figure style="' . $style . '"', $html, 1 );
}

/**
 * Texte d'un article seul : retire les paragraphes vides (souvent laissés par un copier-coller)
 * et met en forme la signature finale (dernier paragraphe très court, ex. « A.S »).
 *
 * @param string $content Contenu de l'article.
 * @return string
 */
function les_renardiere_contenu_article( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$content = preg_replace( '#<p>(?:\s|&nbsp;|&\#160;|\x{00A0}|<br\s*/?>)*</p>#iu', '', $content );

	// Espaces laissés en début de paragraphe par un copier-coller : retirés, pour que la première lettre
	// (agrandie, voir _article.scss) soit bien une lettre.
	$content = preg_replace( '#<p>(?:\s|&nbsp;|&\#160;|\x{00A0})+#iu', '<p>', $content );

	if ( ! preg_match_all( '#<p>(.*?)</p>#is', $content, $paragraphes, PREG_OFFSET_CAPTURE ) ) {
		return $content;
	}

	$dernier = end( $paragraphes[0] );
	$debut   = $dernier[1];
	$apres   = substr( $content, $debut + strlen( $dernier[0] ) );
	$texte   = trim( str_replace( "\xC2\xA0", ' ', html_entity_decode( wp_strip_all_tags( $dernier[0] ), ENT_QUOTES, 'UTF-8' ) ) );
	$mots    = '' === $texte ? 0 : count( preg_split( '/\s+/u', $texte ) );

	// Rien après ce paragraphe, texte court, sans ponctuation de fin de phrase (sauf des initiales « A.S. »).
	$initiales = (bool) preg_match( '/^(\p{Lu}\.\s?)+\p{Lu}?\.?$/u', $texte );
	$signature = '' === trim( wp_strip_all_tags( $apres ) )
		&& $mots > 0 && $mots <= 6 && mb_strlen( $texte ) <= 40
		&& ( $initiales || ! preg_match( '/[.!?:…]$/u', $texte ) );

	if ( $signature ) {
		$content = substr_replace( $content, '<p class="article-signature">', $debut, 3 );
	}

	return $content;
}
add_filter( 'the_content', 'les_renardiere_contenu_article', 20 );
