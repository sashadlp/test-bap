/**
 * Recherche de l'en-tête (inc/navigation.php).
 *
 * Quand le champ est ouvert, WordPress transforme le bouton loupe en bouton « Rechercher ».
 * Le champ étant obligatoire, cliquer sur le bouton pour refermer affichait la bulle
 * « Veuillez renseigner ce champ » et le champ restait ouvert. Ici, si le champ est vide,
 * le bouton referme simplement le champ (en fondu, voir assets/sass/_header.scss) ;
 * s'il contient du texte, la recherche est lancée normalement.
 */
document.addEventListener( 'click', ( event ) => {
	const bouton = event.target.closest( '.header-recherche .wp-block-search__button' );
	if ( ! bouton ) {
		return;
	}

	const formulaire = bouton.closest( '.header-recherche' );
	const champ = formulaire.querySelector( '.wp-block-search__input' );
	const ouvert = ! formulaire.classList.contains( 'wp-block-search__searchfield-hidden' );

	// Ouverture : WordPress donne le focus au champ alors qu'il est encore invisible (il apparaît
	// en fondu), le curseur n'y arrivait donc pas. On le redonne une fois le champ affiché.
	if ( ! ouvert && champ ) {
		requestAnimationFrame( () => requestAnimationFrame( () => champ.focus() ) );
		return;
	}

	// Fermeture : champ vide, le bouton referme au lieu de chercher.
	if ( champ && champ.value.trim() === '' ) {
		event.preventDefault(); // Ni recherche vide, ni bulle de champ obligatoire.
		event.stopPropagation(); // Sinon WordPress, voyant le champ fermé, le rouvrirait aussitôt.
		champ.value = '';
		// Le bloc Recherche se referme quand il perd le focus.
		if ( formulaire.contains( document.activeElement ) ) {
			document.activeElement.blur();
		}
	}
}, true ); // Phase de capture : avant WordPress, on lit l'état du champ avant le clic.
