<?php
/**
 * Page « Classe ULIS » (identifiant / slug « classe-ulis ») :
 * insère le slider à l'emplacement exact de [slider_ulis] dans l'éditeur
 * (entre le texte de présentation et les actualités), ou en bas par défaut.
 *
 * Photos : téléverser dans Médias une image nommée ulis-dispositif.jpg, ulis-inclusion.jpg, etc.
 *
 * @package Les_Renardiere
 */

get_header();

// Étapes du slider ULIS : clé (nom de la photo « ulis-{cle}.jpg ») => contenu.
$les_renardiere_ulis_etapes = array(
	'classe' => array(
		'titre' => 'La salle de classe',
		'texte' => 'L’Unité Localisée pour l’Inclusion Scolaire accompagne les élèves en situation de handicap avec un parcours adapté à leurs besoins.',
		'liens' => array(),
	),
	'pictogramme'  => array(
		'titre' => 'Nos aide a la communication',
		'texte' => 'Pour faciliter la communication et l’apprentissage, nous utilisons des pictogrammes et des supports visuels adaptés aux besoins de chaque élève ainsi que des pictogrammes pour leur expliquer les regles en classe.',
		'liens' => array(),
	),
	
);

// Récupération automatique des photos (ulis-dispositif.jpg, ulis-inclusion.jpg, ulis-projets.jpg…).
$les_renardiere_photos     = array();
$les_renardiere_manquantes = array();
foreach ( array_keys( $les_renardiere_ulis_etapes ) as $les_renardiere_cle ) {
	$les_renardiere_photo = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image',
			'name'           => 'ulis-' . $les_renardiere_cle,
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	if ( $les_renardiere_photo ) {
		$les_renardiere_photos[ $les_renardiere_cle ] = $les_renardiere_photo[0];
	} else {
		$les_renardiere_manquantes[] = 'ulis-' . $les_renardiere_cle . '.jpg';
	}
}

$les_renardiere_total = count( $les_renardiere_ulis_etapes );

// Génère le HTML du slider.
$les_renardiere_rendre_slider = function () use ( $les_renardiere_ulis_etapes, $les_renardiere_photos, $les_renardiere_total ) {
	ob_start();
	?>
	<section class="visite-parcours" aria-labelledby="ulis-parcours-titre">
		<h2 id="ulis-parcours-titre"><?php esc_html_e( 'Découvrir le dispositif en images', 'les-renardiere' ); ?></h2>

		<div class="visite-tour">
			<ol class="visite-etapes" role="tablist" aria-label="<?php esc_attr_e( 'Étapes de présentation ULIS', 'les-renardiere' ); ?>">
				<?php
				$les_renardiere_num = 0;
				foreach ( $les_renardiere_ulis_etapes as $les_renardiere_cle => $les_renardiere_etape ) :
					++$les_renardiere_num;
					?>
					<li role="presentation">
						<button type="button" role="tab" id="ulis-onglet-<?php echo esc_attr( $les_renardiere_cle ); ?>" aria-controls="ulis-etape-<?php echo esc_attr( $les_renardiere_cle ); ?>" aria-selected="<?php echo 1 === $les_renardiere_num ? 'true' : 'false'; ?>" tabindex="<?php echo 1 === $les_renardiere_num ? '0' : '-1'; ?>">
							<span class="visite-etapes__num" aria-hidden="true"><?php echo esc_html( $les_renardiere_num ); ?></span>
							<?php echo esc_html( $les_renardiere_etape['titre'] ); ?>
						</button>
					</li>
				<?php endforeach; ?>
			</ol>

			<div class="visite-panneaux">
				<?php
				$les_renardiere_num = 0;
				foreach ( $les_renardiere_ulis_etapes as $les_renardiere_cle => $les_renardiere_etape ) :
					++$les_renardiere_num;
					?>
					<article class="visite-panneau" role="tabpanel" id="ulis-etape-<?php echo esc_attr( $les_renardiere_cle ); ?>" aria-labelledby="ulis-onglet-<?php echo esc_attr( $les_renardiere_cle ); ?>" tabindex="-1">
						<div class="visite-panneau__media">
							<?php if ( isset( $les_renardiere_photos[ $les_renardiere_cle ] ) ) : ?>
								<?php echo wp_get_attachment_image( $les_renardiere_photos[ $les_renardiere_cle ], 'large', false, array( 'loading' => 1 === $les_renardiere_num ? 'eager' : 'lazy' ) ); ?>
							<?php else : ?>
								<div class="visite-panneau__illustration visite-panneau__illustration--<?php echo esc_attr( $les_renardiere_cle ); ?>" aria-hidden="true">
									<span><?php echo esc_html( $les_renardiere_num ); ?></span>
								</div>
							<?php endif; ?>
						</div>
						<div class="visite-panneau__texte">
							<p class="visite-panneau__etape">
								<?php
								printf( esc_html__( 'Étape %1$s sur %2$s', 'les-renardiere' ), esc_html( $les_renardiere_num ), esc_html( $les_renardiere_total ) );
								?>
							</p>
							<h3><?php echo esc_html( $les_renardiere_etape['titre'] ); ?></h3>
							<p><?php echo esc_html( $les_renardiere_etape['texte'] ); ?></p>
							<?php
							$les_renardiere_liens = array_filter(
								array_map(
									function ( $lien ) {
										$url = les_renardiere_page_url( $lien[1] );
										return $url ? array( $lien[0], $url ) : null;
									},
									$les_renardiere_etape['liens']
								)
							);
							?>
							<?php if ( $les_renardiere_liens ) : ?>
								<ul class="visite-panneau__liens">
									<?php foreach ( $les_renardiere_liens as $les_renardiere_lien ) : ?>
										<li><a href="<?php echo esc_url( $les_renardiere_lien[1] ); ?>"><?php echo esc_html( $les_renardiere_lien[0] ); ?> <span aria-hidden="true">→</span></a></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</div>
					</article>
				<?php endforeach; ?>

				<div class="visite-nav" hidden>
					<button type="button" class="bouton" data-pas="-1"><span aria-hidden="true">←</span> <?php esc_html_e( 'Étape précédente', 'les-renardiere' ); ?></button>
					<div class="visite-progression" aria-hidden="true"><span></span></div>
					<button type="button" class="bouton bouton--plein" data-pas="1"><?php esc_html_e( 'Étape suivante', 'les-renardiere' ); ?> <span aria-hidden="true">→</span></button>
				</div>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
};
?>

	<main id="primary" class="site-main page-container page-visite page-ulis">

		<?php
		while ( have_posts() ) :
			the_post();
			$les_renardiere_contenu = apply_filters( 'the_content', get_the_content() );
			$les_renardiere_slider  = $les_renardiere_rendre_slider();
			?>

			<nav class="fil-ariane" aria-label="<?php esc_attr_e( 'Fil d’Ariane', 'les-renardiere' ); ?>">
				<ol>
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Accueil', 'les-renardiere' ); ?></a></li>
					<?php foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $les_renardiere_parent ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $les_renardiere_parent ) ); ?>"><?php echo esc_html( get_the_title( $les_renardiere_parent ) ); ?></a></li>
					<?php endforeach; ?>
					<li aria-current="page"><?php the_title(); ?></li>
				</ol>
			</nav>

			<header class="page-header">
				<?php the_title( '<h1 class="page-title">', '</h1>' ); ?>
			</header>

			<?php if ( current_user_can( 'upload_files' ) && $les_renardiere_manquantes ) : ?>
				<div class="visite-diagnostic" role="note">
					<p>
						<strong><?php esc_html_e( 'Visible seulement par les admins :', 'les-renardiere' ); ?></strong>
						<?php
						printf(
							esc_html__( 'ajoutez ces photos dans Médias pour remplacer les illustrations : %s.', 'les-renardiere' ),
							esc_html( implode( ', ', $les_renardiere_manquantes ) )
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<div class="entry-content">
				<?php
				if ( false !== strpos( $les_renardiere_contenu, '[slider_ulis]' ) ) {
					echo str_replace(
						array( '<p>[slider_ulis]</p>', '[slider_ulis]' ),
						$les_renardiere_slider,
						$les_renardiere_contenu
					);
				} else {
					echo $les_renardiere_contenu; 
					echo $les_renardiere_slider; 
                }
				?>
			</div>

		<?php endwhile; ?>

		<script>
		( function () {
			var tour = document.querySelector( '.visite-tour' );
			if ( ! tour ) {
				return;
			}
			var onglets = Array.prototype.slice.call( tour.querySelectorAll( '[role="tab"]' ) );
			var nav = tour.querySelector( '.visite-nav' );
			var barre = tour.querySelector( '.visite-progression span' );
			var actuel = 0;

			tour.classList.add( 'is-actif' );
			nav.hidden = false;

			function aller( index, focus, defiler ) {
				actuel = ( index + onglets.length ) % onglets.length;
				onglets.forEach( function ( onglet, i ) {
					var actif = i === actuel;
					onglet.setAttribute( 'aria-selected', actif ? 'true' : 'false' );
					onglet.tabIndex = actif ? 0 : -1;
					document.getElementById( onglet.getAttribute( 'aria-controls' ) ).hidden = ! actif;
				} );
				barre.style.width = ( ( actuel + 1 ) / onglets.length * 100 ) + '%';
				nav.querySelector( '[data-pas="-1"]' ).disabled = 0 === actuel;
				nav.querySelector( '[data-pas="1"]' ).disabled = onglets.length - 1 === actuel;
				if ( focus ) {
					onglets[ actuel ].focus();
				} else if ( defiler ) {
					var liste = onglets[ actuel ].closest( 'ol' );
					liste.scrollLeft = onglets[ actuel ].offsetLeft - liste.offsetLeft - 16;
				}
			}

			onglets.forEach( function ( onglet, i ) {
				onglet.addEventListener( 'click', function () {
					aller( i );
				} );
				onglet.addEventListener( 'keydown', function ( e ) {
					var pas = ( 'ArrowDown' === e.key || 'ArrowRight' === e.key ) ? 1 : ( ( 'ArrowUp' === e.key || 'ArrowLeft' === e.key ) ? -1 : 0 );
					if ( pas ) {
						e.preventDefault();
						aller( i + pas, true );
					}
				} );
			} );

			nav.querySelectorAll( '[data-pas]' ).forEach( function ( bouton ) {
				bouton.addEventListener( 'click', function () {
					aller( actuel + parseInt( bouton.dataset.pas, 10 ), false, true );
				} );
			} );

			aller( 0 );
		}() );
		</script>

	</main><!-- #primary -->

<?php
get_footer();