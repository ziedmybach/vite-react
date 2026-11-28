# Full Market Cannes – optimisation vitesse, catalogue UberEats et SEO (28/11/2026)

## 1. Vitesse / chargement au démarrage
**Problème :** dans WP Rocket, l'option « Retarder l'exécution JavaScript » bloquait Slider Revolution, les carrousels produits Elementor/Slick et la vérification d'âge tant que le visiteur ne bougeait pas la souris. La page restait vide au démarrage.

**Corrections :**
- WP Rocket → exclusions de « Delay JS » ajoutées pour jQuery, Revolution Slider, Elementor, le thème Liquory, Slick et les scripts WooCommerce. Le slider et les produits s'affichent dès le chargement.
- Lazy-load ajouté pour les iframes et les vidéos YouTube.
- Image principale du slider (LCP, `fmc-p.png`) préchargée avec `fetchpriority="high"` (thème enfant).

## 2. Catalogue importé depuis UberEats (75 produits)
Arborescence créée ou mise à jour :
- **Épicerie** → Pâtes, riz & farine · Huiles · Pains & biscottes · Biscuits & gâteaux · Thés & cafés
- **Eaux & Boissons soft** → Eaux · Sodas · Jus & boissons aux fruits · Thés glacés · Sirops
- **Boissons énergisantes**
- **Vodka → Cocktails prêts à boire** (Vody, Bantu)
- **Droguerie, jeux & divers** → Briquets · Jeux de cartes & poker

Chaque produit reprend le prix UberEats et a :
- un nom nettoyé ;
- une photo en WebP 800×800 avec un texte alternatif ;
- une description courte et une description longue (H2/H3, mention de la livraison à Cannes) ;
- un mot-clé et une méta-description Yoast ;
- un SKU `UE-xxxxxxxx`.

Doublons UberEats retirés (Oasis pomme poire 33cl, Oasis PCF 33cl, Schweppes agrumes 1,5L).

**Non importés volontairement :**
- Cigarettes Marlboro : la vente de tabac à distance est interdite en France.
- Miel Black Horse et Miel Supreme Black Horse : la DGCCRF et l'ANSM ont émis des alertes sur ces « miels aphrodisiaques ». C'est au gérant de décider.

## 3. SEO
- **Accueil** (mot-clé « épicerie cannes ») : nouveau titre et nouvelle méta-description Yoast. Un bloc de texte SEO a été ajouté en bas de page, avant le pied de page : présentation, maillage interne vers 18 catégories, zones de livraison et NAP.
- **Données structurées** `GroceryStore`/`LiquorStore` sur l'accueil : adresse, téléphone, horaires 24h/24 7j/7, zones desservies. Les infos sont cohérentes avec la fiche Google Business Profile.
- **Slogan du site** renseigné (il était vide).
- **31 catégories** : titres SEO et méta-descriptions uniques. Descriptions rédigées pour les catégories vides : bières, champagne, rhum, tequila, vodka, vins, whisky, snacks, packs, etc. Les noms ont été corrigés (Champagne, Vins rosés, Whisky…).
- **Pages :**
  - « À propos », « Boutique » et « Conditions de livraison » : titres et méta-descriptions optimisés.
  - « Conditions de livraison » est passée en **index** (elle liste les zones desservies).
  - Panier, Validation de commande, Mon compte et Wishlist sont passées en **noindex**.
- **Images** : textes alternatifs ajoutés aux images de la médiathèque qui n'en avaient pas.

Tout le code ajouté se trouve dans `liquory-child/functions.php` (copie : `liquory-child-functions.php`).

## 4. Actions restantes (à valider par le gérant)
1. **Menu vertical caché de la démo du thème** (menu « Shop By Department », éléments 791 à 800) : il est invisible sur tous les écrans, mais présent dans le code HTML de chaque page. Il contient environ 113 liens vers `source.wpopal.com` et des titres H2 en anglais (« Red wine », « Popular Regions »…). Il faut supprimer ses éléments, ou retirer le widget « Vertical menu » du modèle d'en-tête Elementor (ID 145). Une sauvegarde des éléments a été faite avant toute action.
2. **WP Rocket est une version « nulled »** (licence wpforblogging.com, v3.13.3 obsolète). Risque de sécurité : achetez une licence officielle ou remplacez-le par une extension gratuite.
3. Convertir `fmc-p.png` (127 Ko) en WebP dans Slider Revolution.
4. **Fiche Google Business Profile :**
   - catégorie principale « Épicerie », catégorie secondaire « Magasin de vins et spiritueux » ;
   - lien vers https://fullmarketcannes.fr/ ;
   - horaires 24h/24 ;
   - publications hebdomadaires ;
   - réponse aux avis ;
   - NAP strictement identique : « 56 boulevard de la République, 06400 Cannes – 07 44 47 08 02 ».
5. Mettre à jour WP Rocket et désactiver les extensions inutilisées (Kliken, doublon Facebook Pixel et Facebook for WooCommerce).

## 5. Mise à jour du 28/11 (après-midi)
- **Photos remplacées** (l'image « panier » générique d'UberEats était utilisée) :
  - Francine farine T45, La Fournée Dorée, Huile Yarden, Jacquet demi-baguettes, Red Bull Pêche : photos fournies par le gérant.
  - LU Napolitain, Panzani Coquillettes, Sirop de fraise Belle France : photos tirées d'Open Food Facts.
- **Encore sans vraie photo** (photo à fournir) : Estathé Thé Glacé Pêche (33cl), Vody Vodka Mix Menthe, Jeu de 54 Cartes, Smart & Fun Mallette de Poker.
- **Liens de démo du thème supprimés** :
  - les éléments 791 à 800 du menu vertical caché, qui portaient 113 liens vers source.wpopal.com ;
  - le carrousel de marques fictives sur l'accueil (section Elementor 8a3beba).
  - Résultat : 0 lien wpopal sur le site.
- **Textes anglais traduits en français** (thème enfant) :
  - message après « Oui » à la vérification d'âge (« Bienvenue ! »), « You're viewing » → « Vous consultez » ;
  - connexion, recherche, panier, avis produit, bouton du formulaire de contact, « Shop By Department » → « Nos rayons ».
- **Menus** :
  - nouveau menu « Catégories (mobile) » assigné à l'emplacement *vertical* : avant, l'onglet catégories mobile listait les pages Panier, Validation de commande, Wishlist… ;
  - Épicerie et Boissons énergisantes ajoutées au menu mobile.

## 6. Menus, accueil, e-mails (28/11, fin de journée)
- **Menu PC** : Accueil · Nos rayons · Épicerie ▾ · Boissons ▾ · Alcools ▾ · Packs apéro · Livraison · Contact.
  - « Nos rayons » est un méga-menu refait (modèle Elementor 459) : 4 colonnes avec visuels (Épicerie, Boissons, Vins/bières/champagne, Spiritueux), un encart Packs apéro et un encart livraison 24h/24 avec le téléphone.
  - Code source du méga-menu : `megamenu-nos-rayons.html`.
- **Menu mobile** :
  - onglets renommés « Menu » et « Rayons » ;
  - onglet Menu hiérarchique, avec sous-menus dépliables ;
  - onglet Rayons en tuiles avec photos ;
  - encart « Livraison 24h/24 + téléphone » en bas du tiroir.
- **Accueil** :
  - la section « Offres de la semaine » devient « Nouveaux produits » (12 derniers produits) ;
  - nouvelle section « Produits en promotion » (produits en solde) juste après ;
  - les onglets « Nouveaux produits » affichaient les produits « en vedette » : corrigé.
- **E-mails** :
  - **cause des échecs** : OVH refuse les envois (« Mail quota exceeded for info@fullmarketcannes.fr: limit of 200 messages per hour »). Le site n'envoie que quelques e-mails par semaine, donc la boîte info@ est probablement utilisée ailleurs, voire piratée (spam) ;
  - copie à naccaraali@gmail.com ajoutée sur les e-mails Nouvelle commande, Commande annulée et Commande échouée (destinataire principal : info@) ;
  - formulaire de contact (n° 6798) corrigé : expéditeur de la démo `wordpress@dev2.wpopal.com` remplacé par info@, destinataire info@, sujet et champs en français, messages en français.

## 7. Produits en double
- Revue des 146 fiches : un seul vrai doublon, Bumbu Original.
  - Fiche conservée : n° 7375 à 65 €, avec sa description longue ; la photo du dos de la bouteille de l'autre fiche a été ajoutée à sa galerie.
  - Fiche n° 7145 (41 €) mise à la corbeille, donc récupérable. Son ancienne adresse redirige en 301 vers la fiche conservée (thème enfant).
- Les autres fiches proches sont des formats ou des parfums différents (Coca 33cl/50cl/1,5L, Old Nick pina colada / punch coco, Saint James blanc / ambré…) et sont conservées.
- Aucune page boutique ou catégorie n'affichait un produit deux fois.
- Hennessy VS retiré de la catégorie Whisky (il reste dans Cognac).

## 8. Espace blanc sous l en-tête (accueil)
- Cause : bandeau de fil d Ariane vide (`.breadcrumb-wrap`, 119 px) entre l en-tête et le slider, sur mobile et sur PC.
- Correction : bandeau masqué sur la page d accueil uniquement (thème enfant). Les autres pages gardent leur fil d Ariane.
