<?php
/**
 * Theme functions and definitions.
 */

/* =========================================================
 * Full Market Cannes – SEO local & performance
 * ========================================================= */

/**
 * Précharge l'image principale du slider d'accueil (LCP) :
 * Slider Revolution la charge en JS, ce qui retarde l'affichage.
 */
add_action( 'wp_head', function () {
	if ( ! is_front_page() ) {
		return;
	}
	echo '<link rel="preload" as="image" href="' . esc_url( content_url( '/uploads/2026/07/fmc-p.png' ) ) . '" fetchpriority="high">' . "\n";
}, 1 );

/**
 * Données structurées LocalBusiness (épicerie) pour la page d'accueil,
 * cohérentes avec la fiche Google Business Profile « FULL MARKET CANNES ».
 */
add_action( 'wp_head', function () {
	if ( ! is_front_page() ) {
		return;
	}
	$home   = home_url( '/' );
	$schema = array(
		'@context'                  => 'https://schema.org',
		'@type'                     => array( 'GroceryStore', 'LiquorStore' ),
		'@id'                       => $home . '#localbusiness',
		'name'                      => 'Full Market Cannes',
		'alternateName'             => 'FULL MARKET CANNES',
		'description'               => 'Épicerie à Cannes ouverte 24h/24 et 7j/7 : épicerie, boissons, alcools, snacks, avec livraison rapide à Cannes et alentours.',
		'url'                       => $home,
		'telephone'                 => '+33744470802',
		'email'                     => 'contact@fullmarketcannes.fr',
		'image'                     => content_url( '/uploads/2026/07/fmc-p.png' ),
		'logo'                      => content_url( '/uploads/2026/06/logo-full-market-cannes-300-150.png' ),
		'priceRange'                => '€€',
		'currenciesAccepted'        => 'EUR',
		'paymentAccepted'           => 'Espèces, Carte bancaire',
		'address'                   => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => '56 boulevard de la République',
			'addressLocality' => 'Cannes',
			'postalCode'      => '06400',
			'addressRegion'   => 'Provence-Alpes-Côte d\'Azur',
			'addressCountry'  => 'FR',
		),
		'openingHoursSpecification' => array(
			array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' ),
				'opens'     => '00:00',
				'closes'    => '23:59',
			),
		),
		'hasMap'                    => 'https://www.google.com/maps/search/?api=1&query=FULL+MARKET+CANNES+56+boulevard+de+la+R%C3%A9publique+06400+Cannes',
		'areaServed'                => array( 'Cannes', 'Le Cannet', 'Golfe-Juan', 'Juan-les-Pins', 'Vallauris', 'Mougins', 'Mandelieu-la-Napoule', 'Grasse', 'Mouans-Sartoux', 'Pégomas' ),
		'parentOrganization'        => array( '@id' => $home . '#organization' ),
		'potentialAction'           => array(
			'@type'  => 'OrderAction',
			'target' => home_url( '/boutique/' ),
			'deliveryMethod' => array( 'http://purl.org/goodrelations/v1#DeliveryModeOwnFleet', 'http://purl.org/goodrelations/v1#DeliveryModePickUp' ),
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}, 20 );

/**
 * Bloc de contenu SEO « épicerie Cannes » affiché en bas de la page d'accueil,
 * avant le pied de page (maillage interne vers les catégories + infos locales).
 */
add_action( 'liquory_before_footer', function () {
	if ( ! is_front_page() ) {
		return;
	}
	$cat = function ( $slug, $label ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term || is_wp_error( $term ) ) {
			return esc_html( $label );
		}
		return '<a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $label ) . '</a>';
	};
	?>
	<section class="fmc-seo" aria-labelledby="fmc-seo-title">
		<div class="fmc-seo__inner">
			<h2 id="fmc-seo-title">Votre épicerie à Cannes ouverte 24h/24 et 7j/7</h2>
			<p><strong>Full Market Cannes</strong> est l'épicerie de proximité du <strong>56 boulevard de la République, à Cannes</strong>, à quelques minutes de la Croisette et de la gare. Jour et nuit, nous vous accueillons en magasin et livrons vos courses à domicile, à l'hôtel, au bureau ou sur votre bateau.</p>
			<div class="fmc-seo__cols">
				<div>
					<h3>Tout le nécessaire du quotidien</h3>
					<p>Dans notre rayon <?php echo $cat( 'epicerie', 'épicerie' ); ?>, retrouvez <?php echo $cat( 'pates-riz-farine', 'pâtes, riz et farine' ); ?>, <?php echo $cat( 'huiles', 'huiles' ); ?>, <?php echo $cat( 'pains-biscottes', 'pain de mie et biscottes' ); ?>, <?php echo $cat( 'biscuits-gateaux', 'biscuits et gâteaux' ); ?> ou encore <?php echo $cat( 'thes-cafes', 'thé et café' ); ?>. Pour vous rafraîchir : <?php echo $cat( 'eaux', 'eaux minérales' ); ?>, <?php echo $cat( 'sodas', 'sodas' ); ?>, <?php echo $cat( 'jus-boissons-aux-fruits', 'jus' ); ?>, <?php echo $cat( 'thes-glaces', 'thés glacés' ); ?> et <?php echo $cat( 'boissons-energisantes', 'Red Bull' ); ?>, sans oublier nos <?php echo $cat( 'snacks', 'snacks et confiseries' ); ?>.</p>
				</div>
				<div>
					<h3>Alcools et apéritif livrés la nuit</h3>
					<p>Une soirée qui se prolonge ? Commandez <?php echo $cat( 'champagne', 'champagne' ); ?>, <?php echo $cat( 'vins', 'vins rosés de Provence' ); ?>, <?php echo $cat( 'bieres', 'bières fraîches' ); ?>, <?php echo $cat( 'vodka', 'vodka' ); ?>, <?php echo $cat( 'whiskey', 'whisky' ); ?>, <?php echo $cat( 'rhums', 'rhum' ); ?> ou nos <?php echo $cat( 'packs', 'packs apéro' ); ?> tout prêts. Vente d'alcool réservée aux personnes majeures : une pièce d'identité peut être demandée à la livraison.</p>
				</div>
				<div>
					<h3>Livraison rapide à Cannes et alentours</h3>
					<p>Nous livrons Cannes centre, la Croisette, la République, Cannes La Bocca, Le Cannet, Golfe-Juan, Juan-les-Pins, Vallauris, Mougins, Mandelieu-la-Napoule et jusqu'à Grasse. Consultez nos <a href="<?php echo esc_url( home_url( '/conditions-de-livraison/' ) ); ?>">zones et conditions de livraison</a>, ou passez nous voir : le retrait en magasin est gratuit.</p>
				</div>
			</div>
			<p class="fmc-seo__nap"><strong>Full Market Cannes</strong> · 56 boulevard de la République, 06400 Cannes · <a href="tel:+33744470802">07 44 47 08 02</a> · Ouvert 24h/24, 7j/7</p>
		</div>
	</section>
	<style>
		.fmc-seo{background:#f7f7f7;padding:56px 16px;color:#555}
		.fmc-seo__inner{max-width:1290px;margin:0 auto}
		.fmc-seo h2{font-size:clamp(24px,3vw,34px);margin:0 0 16px;color:#000}
		.fmc-seo h3{font-size:19px;margin:0 0 10px;color:#000}
		.fmc-seo p{line-height:1.7;margin:0 0 14px}
		.fmc-seo a{color:#c8102e;text-decoration:underline}
		.fmc-seo__cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:32px;margin:28px 0}
		.fmc-seo__nap{border-top:1px solid #e3e3e3;padding-top:18px;font-size:15px}
	</style>
	<?php
} );

/**
 * Traduction en français des textes du thème restés en anglais
 * (vérification d'âge, barre d'ajout au panier, connexion, recherche…).
 */
function fmc_fr_strings() {
	static $map = null;
	if ( null === $map ) {
		$map = array(
			'Success!'                                          => 'Bienvenue !',
			'You are now being redirected back to the site ...' => 'Vous allez être redirigé vers le site…',
			'You are now being redirected back to the site...'  => 'Vous allez être redirigé vers le site…',
			'Sorry!'                                            => 'Désolé !',
			'Sorry'                                             => 'Désolé',
			'You are not old enough to view the site ...'       => 'Vous n\'avez pas l\'âge requis pour accéder au site.',
			'You are not old enough to view this site...'       => 'Vous n\'avez pas l\'âge requis pour accéder au site.',
			'You\'re viewing:'                                  => 'Vous consultez :',
			'You&#039;re viewing:'                              => 'Vous consultez :',
			'All category'                                      => 'Toutes les catégories',
			'Create an Account'                                 => 'Créer un compte',
			'Login'                                             => 'Connexion',
			'Lost your password?'                               => 'Mot de passe oublié ?',
			'Password'                                          => 'Mot de passe',
			'Remember me'                                       => 'Se souvenir de moi',
			'Sign in'                                           => 'Se connecter',
			'Username or email'                                 => 'Identifiant ou e-mail',
			'Username or email address'                         => 'Identifiant ou adresse e-mail',
			'Username'                                          => 'Identifiant',
			'Enter your password...'                            => 'Saisissez votre mot de passe…',
			'Enter your username or email address...'           => 'Saisissez votre identifiant ou e-mail…',
			'Search'                                            => 'Rechercher',
			'Search for:'                                       => 'Rechercher :',
			'Search products&hellip;'                           => 'Rechercher un produit…',
			'Search products…'                                  => 'Rechercher un produit…',
			'Shopping cart'                                     => 'Panier',
			'Shopping Cart'                                     => 'Panier',
			'Wishlist'                                          => 'Liste d\'envies',
			'Menu'                                              => 'Menu',
			'Top'                                               => 'Haut',
			'close'                                             => 'fermer',
			'Close'                                             => 'Fermer',
			'New!'                                              => 'Nouveau !',
			'Next'                                              => 'Suivant',
			'Prev'                                              => 'Précédent',
			'Quantity'                                          => 'Quantité',
			'Related products'                                  => 'Produits similaires',
			'Description'                                       => 'Description',
			'Filter'                                            => 'Filtrer',
			'Home Page'                                         => 'Accueil',
			'Your rating'                                       => 'Votre note',
			'Your review'                                       => 'Votre avis',
			'More products'                                     => 'Plus de produits',
			'Shop By Department'                                => 'Nos rayons',
			'View cart'                                         => 'Voir le panier',
			'Checkout'                                          => 'Commander',
			'Subtotal:'                                         => 'Sous-total :',
			'No products in the cart.'                          => 'Votre panier est vide.',
			'Continue shopping'                                 => 'Continuer mes achats',
			'Read more'                                         => 'Lire la suite',
			'Add to cart'                                       => 'Ajouter au panier',
			'Select options'                                    => 'Choisir les options',
			'Sale!'                                             => 'Promo !',
			'Sale'                                              => 'Promo',
			'Out of stock'                                      => 'Rupture de stock',
			'In Stock'                                          => 'En stock',
			'In stock'                                          => 'En stock',
			'Out Of Stock'                                      => 'Rupture de stock',
			'Share:'                                            => 'Partager :',
			'Categories:'                                       => 'Catégories :',
			'Category:'                                         => 'Catégorie :',
			'Tags:'                                             => 'Étiquettes :',
			'Showing all %d results'                            => 'Affichage des %d résultats',
			'Sort by'                                           => 'Trier par',
			'Send your message'                                 => 'Envoyer votre message',
		);
	}
	return $map;
}
add_filter( 'gettext', function ( $translation, $text, $domain ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $translation;
	}
	$map = fmc_fr_strings();
	if ( $translation === $text && isset( $map[ $text ] ) ) {
		return $map[ $text ];
	}
	if ( isset( $map[ $translation ] ) ) {
		return $map[ $translation ];
	}
	return $translation;
}, 20, 3 );
add_filter( 'gettext_with_context', function ( $translation, $text, $context, $domain ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $translation;
	}
	$map = fmc_fr_strings();
	return ( $translation === $text && isset( $map[ $text ] ) ) ? $map[ $text ] : $translation;
}, 20, 4 );

/**
 * Filet de sécurité : textes codés en dur dans le script de vérification d'âge
 * et la barre « ajout au panier » (non traduisibles via gettext).
 */
add_action( 'template_redirect', function () {
	if ( is_admin() || wp_doing_ajax() || is_feed() ) {
		return;
	}
	ob_start( function ( $html ) {
		$map = array(
			'"successTitle": "Success!"'                                          => '"successTitle": "Bienvenue !"',
			'"successText": "You are now being redirected back to the site ..."' => '"successText": "Vous allez être redirigé vers le site…"',
			'"failTitle": "Sorry!"'                                               => '"failTitle": "Désolé !"',
			'"failText": "You are not old enough to view the site ..."'          => '"failText": "Vous n\'avez pas l\'âge requis pour accéder au site."',
			'You&#039;re viewing:'                                                => 'Vous consultez :',
			'</span>In Stock<'                                                    => '</span>En stock<',
			'>In Stock<'                                                          => '>En stock<',
			'>All category<'                                                      => '>Toutes les catégories<',
			'>Shop By Department<'                                                => '>Nos rayons<',
			'<span>Send your message</span>'                                      => '<span>Envoyer votre message</span>',
			'placeholder="Your review *"'                                         => 'placeholder="Votre avis *"',
			'>Rate&hellip;<'                                                      => '>Noter&hellip;<',
			'>Rate…<'                                                             => '>Noter…<',
			'>Perfect<'                                                           => '>Parfait<',
			'>Good<'                                                              => '>Bien<',
			'>Average<'                                                           => '>Moyen<',
			'>Not that bad<'                                                      => '>Pas mal<',
			'>Very poor<'                                                         => '>Très mauvais<',
		);
		$html = strtr( $html, $map );
		return preg_replace( '/(<div class="title">\s*)Shop By Department(\s*<\/div>)/', '$1Nos rayons$2', $html );
	} );
}, 0 );


/**
 * Menu mobile : onglet « Rayons » en tuiles visuelles, sous-menus lisibles,
 * encart livraison en bas du tiroir. Petites retouches du menu PC.
 */
add_action( 'wp_head', function () {
	?>
	<style id="fmc-menu">
	.liquory-mobile-nav .mobile-nav-tabs li span{font-size:15px;letter-spacing:.04em}
	.mobile-categories-menu ul.menu{display:grid;grid-template-columns:1fr 1fr;gap:10px;padding:14px 0 6px}
	.mobile-categories-menu ul.menu>li{border:0!important;margin:0}
	.mobile-categories-menu ul.menu>li>a{display:flex!important;flex-direction:column;align-items:center;justify-content:center;gap:8px;min-height:118px;padding:12px 8px!important;background:#f7f5f2;border-radius:12px;text-align:center;font-size:14px!important;font-weight:600;line-height:1.25;color:#111!important;transition:transform .2s,box-shadow .2s}
	.mobile-categories-menu ul.menu>li>a:active{transform:scale(.97)}
	.mobile-categories-menu ul.menu>li>a::before{content:"";width:58px;height:58px;border-radius:50%;background:#fff center/42px no-repeat;box-shadow:0 2px 8px rgba(0,0,0,.06);background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23c8102e' stroke-width='1.6' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 8h14l-1.5 11h-11z'/%3E%3Cpath d='M9 8V6a3 3 0 0 1 6 0v2'/%3E%3C/svg%3E");background-size:30px}
	.mobile-categories-menu ul.menu>li>a[href*="/produit-categorie/"]::before{background-size:42px}
	.mobile-categories-menu ul.menu>li>a[href$="/produit-categorie/epicerie/"]::before{background-image:url(https://fullmarketcannes.fr/wp-content/uploads/2026/11/huile-tournesol-yarden-1l-300x300.webp)}.mobile-categories-menu ul.menu>li>a[href$="/produit-categorie/boissons-soft/"]::before{background-image:url(https://fullmarketcannes.fr/wp-content/uploads/2026/11/coca-cola-original-1-5l-300x300.webp)}.mobile-categories-menu ul.menu>li>a[href$="/produit-categorie/boissons-energisantes/"]::before{background-image:url(https://fullmarketcannes.fr/wp-content/uploads/2026/11/red-bull-energy-drink-original-250ml-300x300.webp)}.mobile-categories-menu ul.menu>li>a[href$="/produit-categorie/bieres/"]::before{background-image:url(https://fullmarketcannes.fr/wp-content/uploads/2026/09/packs-corona-300x300.png)}.mobile-categories-menu ul.menu>li>a[href$="/produit-categorie/champagne/"]::before{background-image:url(https://fullmarketcannes.fr/wp-content/uploads/2026/08/Champagne-Dom-Perignon-Brut-75cl-300x300.png)}.mobile-categories-menu ul.menu>li>a[href$="/produit-categorie/vins/"]::before{background-image:url(https://fullmarketcannes.fr/wp-content/uploads/2026/10/produit-7-300x300.png)}.mobile-categories-menu ul.menu>li>a[href$="/produit-categorie/vodka/"]::before{background-image:url(https://fullmarketcannes.fr/wp-content/uploads/2026/07/vodka-absolute-70cl-300x300.webp)}.mobile-categories-menu ul.menu>li>a[href$="/produit-categorie/whiskey/"]::before{background-image:url(https://fullmarketcannes.fr/wp-content/uploads/2026/06/jack-daniel-s-300x300.webp)}.mobile-categories-menu ul.menu>li>a[href$="/produit-categorie/rhums/"]::before{background-image:url(https://fullmarketcannes.fr/wp-content/uploads/2026/10/produit-19-300x300.png)}.mobile-categories-menu ul.menu>li>a[href$="/produit-categorie/packs/"]::before{background-image:url(https://fullmarketcannes.fr/wp-content/uploads/2026/09/Formule-Jack-Coca-Whiskey-Jack-Daniels-70cl-Coca-Cola-125L-Chips-Lays-Nature-300x300.png)}
	.mobile-categories-menu ul.menu>li:first-child{grid-column:1/-1}
	.mobile-categories-menu ul.menu>li:first-child>a{flex-direction:row;min-height:84px;background:#c8102e;color:#fff!important;font-size:16px!important}
	.liquory-mobile-nav .mobile-pages-menu .sub-menu a{font-size:15px!important;color:#555!important}
	.liquory-mobile-nav .mobile-pages-menu .sub-menu{border-left:2px solid #c8102e;margin-left:4px;padding-left:12px}
	.fmc-drawer-cta{margin:18px 0 30px;background:#0d0d0d;color:#cfcfcf;border-radius:12px;padding:16px;font-size:13px;line-height:1.45}
	.fmc-drawer-cta strong{display:block;color:#fff;font-size:16px;margin:6px 0 2px}
	.fmc-drawer-cta .b{display:inline-block;background:#c8102e;color:#fff;font-size:11px;font-weight:700;padding:3px 8px;border-radius:20px}
	.fmc-drawer-cta a{display:block;margin-top:10px;text-align:center;background:#c8102e;color:#fff!important;padding:11px;border-radius:6px;font-weight:700;font-size:15px;text-decoration:none}
	</style>
	<?php
} );
add_action( 'wp_footer', function () {
	?>
	<script>
	(function(){var w=document.querySelector('.liquory-mobile-nav .menu-scroll-mobile');if(!w||w.querySelector('.fmc-drawer-cta'))return;
	var d=document.createElement('div');d.className='fmc-drawer-cta';
	d.innerHTML='<span class="b">24h/24 · 7j/7</span><strong>Livraison rapide à Cannes</strong>Courses, boissons et apéro livrés chez vous.<a href="tel:+33744470802">📞 07 44 47 08 02</a>';
	w.appendChild(d);})();
	</script>
	<?php
}, 99 );

/**
 * Redirections 301 des produits en double supprimés vers la fiche conservée.
 */
add_action( 'template_redirect', function () {
	$map = array(
		'/produit/bumbu-rhum-epice-original-70cl/' => '/produit/bumbu-original-rhum-ambre-epice-des-caraibes-700ml/',
	);
	$path = trailingslashit( wp_parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) );
	if ( isset( $map[ $path ] ) ) {
		wp_safe_redirect( home_url( $map[ $path ] ), 301 );
		exit;
	}
}, 1 );

/**
 * Accueil : supprime le bandeau de fil d'Ariane vide (espace blanc
 * entre l'en-tête et le slider, sur mobile et PC).
 */
add_action( 'wp_head', function () {
	if ( is_front_page() ) {
		echo '<style id="fmc-home-gap">.home .breadcrumb-wrap{display:none!important}</style>' . "\n";
	}
}, 30 );
