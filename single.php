<?php
/**
 * Article seul (actualités, travaux des élèves) et projet, d'après la maquette Figma « Page article » :
 * image à la une en pleine largeur, titre centré (Ledger) et chapeau (extrait), texte dans un cadre orange,
 * « Article publié le … », puis articles précédent / suivant, articles de la même rubrique
 * et retour aux travaux.
 *
 * Styles : assets/sass/_article.scss. Paragraphes vides et signature : les_renardiere_contenu_article()
 * dans inc/template-functions.php. Cartes « Aussi en … » : _matieres.scss.
 *
 * @package Les_Renardiere
 */

get_header();

$les_renardiere_travaux = les_renardiere_page_url( 'travaux-des-eleves' );
?>

	<main id="primary" class="site-main article-page">

		<?php
		while ( have_posts() ) :
			the_post();

			$les_renardiere_est_article = 'post' === get_post_type();
			$les_renardiere_rubrique    = $les_renardiere_est_article ? les_renardiere_rubrique_principale() : null;
			?>

			<article id="post-<?php the_ID(); ?>" <?php post_class( 'article' ); ?>>

				<?php
				// Image à la une : seulement si le fichier existe vraiment (sinon pas de cadre vide).
				$les_renardiere_couverture = get_the_post_thumbnail( null, 'full', array( 'sizes' => '100vw' ) );
				if ( $les_renardiere_couverture ) :
					?>
					<figure class="article-couverture"><?php echo $les_renardiere_couverture; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></figure>
				<?php endif; ?>

				<header class="article-entete">
					<?php the_title( '<h1 class="article-titre">', '</h1>' ); ?>

					<?php if ( has_excerpt() ) : ?>
						<p class="article-chapeau"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>

					<?php if ( 'projet' === get_post_type() ) : ?>
						<p class="article-meta">
							<?php the_terms( get_the_ID(), 'technologie', '<span>', ', ', '</span>' ); ?>
							<span class="projet-vues"><?php echo esc_html( les_renardiere_vues_texte() ); ?></span>
						</p>
					<?php endif; ?>
				</header>

				<?php
				// Bandeaux bleus en haut et en bas du cadre (maquette) : une phrase à saisir dans les champs
				// personnalisés « citation_haut » et « citation_bas » de l'article.
				// Sans phrase : la rubrique en haut, la date de publication en bas.
				$les_renardiere_citation_haut = get_post_meta( get_the_ID(), 'citation_haut', true );
				$les_renardiere_citation_bas  = get_post_meta( get_the_ID(), 'citation_bas', true );
				$les_renardiere_date          = sprintf(
					/* translators: %s: date de publication. */
					esc_html__( 'Article publié le %s', 'les-renardiere' ),
					'<time datetime="' . esc_attr( get_the_date( DATE_W3C ) ) . '">' . esc_html( get_the_date( 'j F Y' ) ) . '</time>'
				);

				// Photos de l'article : sorties du texte et placées dans les bandeaux bleus (haut et bas).
				$les_renardiere_contenu = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) );
				$les_renardiere_photos  = les_renardiere_extraire_photos( $les_renardiere_contenu );
				?>
				<div class="article-cadre">
					<div class="article-bandeau">
						<p class="article-bandeau__texte">
							<?php
							if ( $les_renardiere_citation_haut ) {
								echo esc_html( '“' . $les_renardiere_citation_haut . '”' );
							} else {
								echo esc_html( $les_renardiere_rubrique ? $les_renardiere_rubrique->name : __( 'Actualité du collège', 'les-renardiere' ) );
							}
							?>
						</p>
						<?php if ( $les_renardiere_photos['haut'] ) : ?>
							<div class="article-photos"><?php echo implode( '', $les_renardiere_photos['haut'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML de the_content. ?></div>
						<?php endif; ?>
					</div>

					<div class="entry-content article-contenu">
						<?php
						echo $les_renardiere_photos['contenu']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML de the_content.

						wp_link_pages(
							array(
								'before' => '<div class="page-links">' . esc_html__( 'Pages :', 'les-renardiere' ),
								'after'  => '</div>',
							)
						);
						?>
					</div><!-- .entry-content -->

					<div class="article-bandeau<?php echo $les_renardiere_citation_bas ? '' : ' article-bandeau--date'; ?>">
						<?php if ( $les_renardiere_photos['bas'] ) : ?>
							<div class="article-photos"><?php echo implode( '', $les_renardiere_photos['bas'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML de the_content. ?></div>
						<?php endif; ?>
						<p class="article-bandeau__texte">
							<?php
							if ( $les_renardiere_citation_bas ) {
								echo esc_html( '“' . $les_renardiere_citation_bas . '”' );
							} else {
								echo $les_renardiere_date; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé plus haut.
							}
							?>
						</p>
					</div>
				</div>

				<?php if ( $les_renardiere_citation_bas ) : ?>
					<footer class="article-pied">
						<p class="article-date"><?php echo $les_renardiere_date; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé plus haut. ?></p>
					</footer>
				<?php endif; ?>

			</article><!-- #post-<?php the_ID(); ?> -->

			<div class="article-suite">
				<?php
				// Précédent / suivant : dans la même rubrique pour les articles.
				$les_renardiere_meme = $les_renardiere_est_article && $les_renardiere_rubrique;
				the_post_navigation(
					array(
						'prev_text'          => '<span class="nav-subtitle">' . esc_html__( '← Article précédent', 'les-renardiere' ) . '</span> <span class="nav-title">%title</span>',
						'next_text'          => '<span class="nav-subtitle">' . esc_html__( 'Article suivant →', 'les-renardiere' ) . '</span> <span class="nav-title">%title</span>',
						'in_same_term'       => $les_renardiere_meme,
						'taxonomy'           => 'category',
						'screen_reader_text' => __( 'Navigation entre les articles', 'les-renardiere' ),
					)
				);

				// Autres articles de la même rubrique.
				if ( $les_renardiere_rubrique ) :
					$les_renardiere_autres = get_posts(
						array(
							'cat'                    => $les_renardiere_rubrique->term_id,
							'post__not_in'           => array( get_the_ID() ),
							'posts_per_page'         => 3,
							'ignore_sticky_posts'    => true,
							'no_found_rows'          => true,
							'update_post_term_cache' => false,
						)
					);

					if ( $les_renardiere_autres ) :
						?>
						<section class="article-autres" aria-labelledby="article-autres-titre">
							<div class="section-matiere__entete">
								<h2 id="article-autres-titre">
									<?php
									/* translators: %s: nom de la rubrique. */
									echo esc_html( sprintf( __( 'Aussi en %s', 'les-renardiere' ), $les_renardiere_rubrique->name ) );
									?>
								</h2>
								<a class="section-matiere__tout" href="<?php echo esc_url( get_category_link( $les_renardiere_rubrique ) ); ?>"><?php esc_html_e( 'Tout voir', 'les-renardiere' ); ?> <span aria-hidden="true">→</span></a>
							</div>
							<ul class="matiere-grille">
								<?php foreach ( $les_renardiere_autres as $les_renardiere_autre ) : ?>
									<?php get_template_part( 'template-parts/carte-article', null, array( 'article' => les_renardiere_article_resume( $les_renardiere_autre ) ) ); ?>
								<?php endforeach; ?>
							</ul>
						</section>
						<?php
					endif;
				endif;
				?>

				<?php if ( $les_renardiere_est_article && $les_renardiere_travaux ) : ?>
					<p class="article-retour">
						<a class="bouton" href="<?php echo esc_url( $les_renardiere_travaux ); ?>"><span aria-hidden="true">←</span> <?php esc_html_e( 'Tous les travaux des élèves', 'les-renardiere' ); ?></a>
					</p>
				<?php endif; ?>

				<?php
				if ( comments_open() || get_comments_number() ) :
					comments_template();
				endif;
				?>
			</div>

		<?php endwhile; ?>

	</main><!-- #primary -->

<?php
get_footer();
