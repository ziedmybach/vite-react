=== FMC WhatsApp Commandes ===
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 1.0.0

Envoie chaque commande WooCommerce sur WhatsApp au client et au vendeur.

== Fonctionnement ==
* Sans API : bouton « Envoyer ma commande sur WhatsApp » sur la page Commande reçue, boîte WhatsApp dans chaque commande (liens wa.me préremplis vers le client).
* WhatsApp Cloud API (Meta) : envoi automatique au vendeur et au client à la validation de la commande, puis « commande en route » quand elle passe en Terminée.
* CallMeBot : envoi automatique gratuit au vendeur uniquement.
* Réglages : WooCommerce → WhatsApp Commandes (numéros, fournisseur, modèles de messages, test d'envoi).
* Journal : WooCommerce → État → Journaux (source « fmc-whatsapp ») + notes de commande.
