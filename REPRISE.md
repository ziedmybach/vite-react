# Reprise du travail (mis à jour le 10/12/2026)

Tout est sauvegardé sur GitHub : dépôt **ziedmybach/vite-react**, branche **`claude/full-market-cannes-optimization-mb9njy`**.

## Comment reprendre sur un autre ordinateur

- **Le plus simple** : ouvrez https://claude.ai/code (ou l'application Claude). La session « Full Market Cannes site optimization » est dans la liste. Ouvrez-la et continuez la conversation.
- **Nouvelle session** : choisissez le dépôt `ziedmybach/vite-react`, la branche ci-dessus, et dites « lis REPRISE.md et continue ».
- **Accès WordPress de fullmarketcannes.fr** : ils ne sont pas stockés dans le dépôt. Redonnez-les en début de session, idéalement après avoir changé le mot de passe.

## Où sont les fichiers

| Quoi | Où |
|---|---|
| Extension **Commandly 1.1.0** (zip installable) | `wordpress-plugins/commandly-1.1.0.zip` |
| Code source de l'extension | `wordpress-plugins/commandly/` |
| Visuels WordPress.org (icône, bannières, captures) | `wordpress-plugins/wporg-assets/` |
| Tests de l'extension | `wordpress-plugins/commandly-e2e-test.php` |
| Ancienne extension propre à Full Market | `wordpress-plugins/fmc-whatsapp-commandes/` (active sur fullmarketcannes.fr) |
| Site **seo-web.tn** modifié (copie complète) | `sites/seo-web.tn/site/` |
| **Zip prêt à envoyer sur l'hébergement de seo-web.tn** | `sites/seo-web.tn/seo-web-a-envoyer.zip` |
| Liste des fichiers nouveaux et modifiés de seo-web.tn | `sites/seo-web.tn/FICHIERS-A-ENVOYER.txt` |
| Version d'origine de seo-web.tn (pour revenir en arrière) | `sites/seo-web.tn/original-avant-modifs/` |
| Textes marketing (pages, publications Meta) | `docs/commandly/contenu-marketing.md` |
| Rapport Full Market Cannes | `docs/fullmarketcannes/RAPPORT.md` |

## Commandly : état actuel

- **Version 1.1.0 :**
  - commandes WooCommerce envoyées sur WhatsApp au vendeur et au client (en route, bouton client, boîte WhatsApp dans la commande) ;
  - **formulaires de contact** transmis sur WhatsApp : Contact Form 7, WPForms, Elementor Pro, Gravity Forms, Fluent Forms, Ninja Forms ;
  - WooCommerce est **facultatif** ; menu « Commandly » dans l'administration ;
  - interface en anglais avec traduction française incluse.
- **Envoi :**
  - liens wa.me sans API ;
  - CallMeBot (vendeur uniquement) ;
  - API WhatsApp Cloud de Meta (automatique, vendeur et clients).
- **Tests :**
  - Plugin Check (outil officiel WordPress.org) : aucune erreur ;
  - formulaire Contact Form 7 réellement envoyé → message WhatsApp généré, avec et sans WooCommerce ;
  - les 5 autres extensions de formulaires testées en simulant leurs appels ;
  - commandes : 11 tests de bout en bout réussis.
- **Nom pour WordPress.org :** « Commandly – Order & Contact Form Notifications ». Le mot « WhatsApp » est interdit dans le nom.

## seo-web.tn : état actuel

- **Nouvelle page `/plugin-whatsapp-woocommerce/`, dans le design du site :**
  - argumentaire et 7 fonctions ;
  - 3 modes d'envoi ;
  - étapes, captures et FAQ ;
  - données structurées SoftwareApplication, FAQPage et fil d'Ariane ;
  - bouton de téléchargement `/downloads/commandly.zip`.
- **Boutons ajoutés :**
  - menu mobile (« Plugin WhatsApp ») et pied de page (« Plugin WhatsApp gratuit ») sur toutes les pages ;
  - bloc « Nouveau · plugin gratuit » sur l'accueil ;
  - encart sur les pages E-commerce et Création de site web ;
  - URL ajoutée au sitemap.
- **PAS ENCORE EN LIGNE :** le site est en HTML statique sur un hébergement Apache, et je n'ai pas l'accès.
  - Pour publier : envoyez le contenu de `seo-web-a-envoyer.zip` à la racine du site (cPanel → Gestionnaire de fichiers → Téléverser → Extraire), ou donnez-moi un accès FTP/SFTP ou cPanel.
  - Ensuite, soumettez l'URL dans Google Search Console.

## Prochaines étapes

1. Publier les fichiers de seo-web.tn (accès hébergement nécessaire).
2. Soumettre Commandly sur WordPress.org : wordpress.org/plugins/developers/add, avec `commandly-1.1.0.zip`, depuis votre compte.
3. Page Commandly sur marketingduweb.fr (accès administrateur WordPress nécessaire) ; le texte est prêt dans `docs/commandly/contenu-marketing.md`.
4. Publications Meta : les textes sont prêts dans le même fichier. Pensez à y ajouter les formulaires de contact.
5. Full Market Cannes :
   - remplacer l'extension « FMC WhatsApp Commandes » par Commandly ;
   - **changer le mot de passe de la boîte OVH info@fullmarketcannes.fr** : les e-mails de commande sont bloqués par le quota de 200 e-mails par heure, sans doute une boîte piratée.
