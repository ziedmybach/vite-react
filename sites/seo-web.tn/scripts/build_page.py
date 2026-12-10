import re, json, os, sys

M = sys.argv[1]
src = open(os.path.join(M, 'creation-site-web/index.html'), encoding='utf-8').read()

SLUG = 'plugin-whatsapp-woocommerce'
URL = f'https://seo-web.tn/{SLUG}/'
TITLE = 'Plugin WhatsApp WordPress gratuit : commandes & formulaires | Commandly'
DESC = "Recevez chaque commande WooCommerce et chaque message de formulaire de contact sur WhatsApp, en quelques secondes. Plugin WordPress gratuit, idéal en Tunisie."
ZIP = '/downloads/commandly.zip'

ARROW = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>'
DL = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 4v11M7 10l5 5 5-5M5 20h14" stroke-linecap="round" stroke-linejoin="round"/></svg>'
WA = re.search(r'(<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 00-8\.6.*?</svg>)', src, re.S).group(1)


def ico(path):
    return f'<div class="ico" style="margin-top:0"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">{path}</svg></div>'


FAQS = [
    ("Le plugin Commandly est-il vraiment gratuit ?", "Oui. Le plugin est gratuit et sans abonnement. Les modes « liens WhatsApp » et CallMeBot sont gratuits ; seule l’API officielle WhatsApp Cloud de Meta devient payante au-delà de son offre gratuite."),
    ("Faut-il un compte WhatsApp Business ?", "Non pour démarrer : le bouton client et les liens WhatsApp fonctionnent avec votre WhatsApp habituel. Un compte WhatsApp Business (API Meta) n’est nécessaire que pour envoyer automatiquement les confirmations aux clients."),
    ("Est-ce adapté au paiement à la livraison en Tunisie ?", "C’est même l’usage idéal : vous recevez immédiatement le nom, le téléphone et l’adresse du client sur WhatsApp, vous confirmez la commande avant d’envoyer le livreur et vous réduisez les colis refusés."),
    ("Est-ce que ça marche sans WooCommerce, pour un simple site vitrine ?", "Oui. Sur un site WordPress sans boutique, Commandly transfère chaque message de vos formulaires de contact (Contact Form 7, WPForms, Elementor Pro, Gravity Forms, Fluent Forms, Ninja Forms) sur votre WhatsApp. Les fonctions de commande s’activent automatiquement si WooCommerce est installé."),
    ("Fonctionne-t-il avec Aramex, First Delivery ou Intigo ?", "Oui. Commandly s’occupe des notifications WhatsApp ; la livraison reste gérée par votre transporteur habituel, sans changement."),
    ("Les numéros tunisiens sont-ils bien gérés ?", "Oui. Un numéro saisi comme « 22 123 456 » est automatiquement converti au format international +216 22 123 456, selon le pays de la commande."),
    ("Est-ce que le plugin ralentit ma boutique ?", "Non. Les messages partent en arrière-plan, après la validation de la commande, sans impact sur le tunnel de paiement."),
    ("Pouvez-vous l’installer et le configurer pour moi ?", "Oui. Je peux installer Commandly, configurer l’API WhatsApp de Meta et créer vos modèles de messages. Écrivez-moi sur WhatsApp ou via le formulaire de contact."),
]
faq_html = ''.join(f'<details><summary>{q}<i aria-hidden="true"></i></summary><div class="ans"><div><p>{a}</p></div></div></details>' for q, a in FAQS)

WA_HELP = 'https://wa.me/21653911385?text=Bonjour%2C%20je%20souhaite%20installer%20le%20plugin%20WhatsApp%20WooCommerce%20Commandly.'

MAIN = f'''<main id="contenu">
<section class="hero page-hero">
<div class="hero-bg" aria-hidden="true"><div class="orb orb--a"></div><div class="grid"></div></div>
<div class="wrap">
<nav aria-label="Fil d’Ariane"><ol class="crumbs"><li><a href="/">Accueil</a></li><li><a href="/referencement-site-ecommerce-tunisie/">E-commerce</a></li><li aria-current="page">Plugin WhatsApp WooCommerce</li></ol></nav>
<div class="hero-grid"><div>
<p class="eyebrow" data-hero style="--i:0">Plugin WordPress gratuit · WooCommerce &amp; formulaires</p>
<h1><span class="line"><span style="--i:0">Commandes et messages</span></span> <span class="line"><span style="--i:1">sur <em>WhatsApp</em>, en direct.</span></span></h1>
<p class="lead" data-hero style="--i:1"><strong>Commandly</strong> envoie sur WhatsApp chaque nouvelle commande WooCommerce (à vous et à votre client) et chaque message de vos formulaires de contact : Contact Form 7, WPForms, Elementor… Fini les demandes oubliées dans les e-mails.</p>
<div class="btn-row" data-hero style="--i:2"><a class="btn btn--gold" href="{ZIP}" download>Télécharger gratuitement {DL}</a><a class="btn btn--ghost" href="#telecharger">Comment l’installer {ARROW}</a></div>
<p class="promo-note" data-hero style="--i:3">Version 1.1.0 · WordPress 6.0+ · PHP 7.4+ · WooCommerce facultatif · licence GPL</p>
</div><figure class="media-frame media-frame--tall" data-hero style="--i:2"><picture class="photo"><source type="image/webp" srcset="/assets/photos/commandly-whatsapp-480.webp 480w, /assets/photos/commandly-whatsapp-960.webp 960w, /assets/photos/commandly-whatsapp-1280.webp 1280w" sizes="(min-width: 1000px) 40vw, 100vw"><img src="/assets/photos/commandly-whatsapp.jpg" width="960" height="1280" alt="Nouvelle commande WooCommerce reçue sur WhatsApp grâce au plugin Commandly" fetchpriority="high" decoding="async"></picture><figcaption>La commande arrive sur votre téléphone</figcaption></figure></div>
</div>
</section>

<section class="section" style="padding-top:0">
<div class="wrap">
<div class="head"><p class="eyebrow">Ce que fait le plugin</p><h2 data-reveal>Vendeur et client, <em>prévenus en même temps</em>.</h2></div>
<div class="grid-3" data-stagger>
<article class="card card--wide">{ico('<path d="M3 6h2l2 10h11l2-7H7" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9" cy="20" r="1.4"/><circle cx="17" cy="20" r="1.4"/>')}<h3>Le vendeur reçoit la commande</h3><p>Dès la validation : client, téléphone, adresse, articles, total et mode de paiement, directement sur votre WhatsApp.</p></article>
<article class="card card--wide">{ico('<circle cx="12" cy="12" r="9"/><path d="M9 12l2 2 4-4" stroke-linecap="round" stroke-linejoin="round"/>')}<h3>Le client est rassuré</h3><p>Il reçoit sa confirmation sur WhatsApp, puis un message « votre commande est en route » quand vous l’expédiez.</p></article>
<article class="card card--wide">{ico('<rect x="7" y="3" width="10" height="18" rx="3"/><path d="M11 17h2" stroke-linecap="round"/>')}<h3>Bouton WhatsApp après l’achat</h3><p>Sur la page de remerciement, le client vous envoie son récapitulatif en un clic. Fonctionne sans aucune API.</p></article>
<article class="card card--wide">{ico('<path d="M4 5h16v11H8l-4 3z" stroke-linejoin="round"/><path d="M8 9h8M8 12h5" stroke-linecap="round"/>')}<h3>Réponse en un clic</h3><p>Dans chaque commande, une boîte WhatsApp ouvre la conversation avec le client, message déjà rédigé.</p></article>
<article class="card card--wide">{ico('<path d="M4 20h4l10-10-4-4L4 16z" stroke-linejoin="round"/><path d="M13 7l4 4" stroke-linecap="round"/>')}<h3>Messages personnalisables</h3><p>Textes, emojis, gras et variables (n° de commande, total, adresse…) : adaptez chaque message à votre marque.</p></article>
<article class="card card--wide">{ico('<path d="M4 6h16v12H4z" stroke-linejoin="round"/><path d="M4 7l8 6 8-6" stroke-linecap="round" stroke-linejoin="round"/>')}<h3>Formulaires de contact</h3><p>Chaque message de Contact Form 7, WPForms, Elementor Pro, Gravity Forms, Fluent Forms ou Ninja Forms arrive sur votre WhatsApp, avec un lien pour répondre au visiteur. Même sans boutique.</p></article>
<article class="card card--wide">{ico('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2" stroke-linecap="round" stroke-linejoin="round"/>')}<h3>Aucun ralentissement</h3><p>Envoi en arrière-plan, une seule fois par commande, avec un historique dans les notes de commande.</p></article>
</div>
</div>
</section>

<section class="section section--tight" id="telecharger">
<div class="wrap">
<div class="promo" data-reveal="scale">
<div class="promo-badge"><span class="promo-days">0</span><span>dinar</span></div>
<div class="promo-body">
<p class="eyebrow">Téléchargement gratuit</p>
<h2>Installez Commandly <em>en 1 minute</em>.</h2>
<ul class="checklist promo-list">
<li><strong>Téléchargez</strong> le fichier commandly.zip.</li>
<li>Dans WordPress : <strong>Extensions → Ajouter → Téléverser une extension</strong>, puis Activer.</li>
<li>Dans le menu <strong>Commandly</strong>, saisissez votre numéro WhatsApp. C’est prêt.</li>
</ul>
<p class="promo-note">Interface en français et en anglais. Compatible avec le stockage des commandes haute performance (HPOS) de WooCommerce.</p>
<div class="btn-row"><a class="btn btn--gold" href="{ZIP}" download>Télécharger Commandly (zip) {DL}</a><a class="btn btn--ghost" href="{WA_HELP}" target="_blank" rel="noopener">{WA} Installation par un expert</a></div>
</div>
</div>
</div>
</section>

<section class="section section--ivory">
<div class="wrap">
<div class="head head--split">
<div><p class="eyebrow">3 modes d’envoi</p><h2 data-reveal>Gratuit pour démarrer, <em>automatique</em> quand vous grandissez.</h2></div>
<p class="lead" data-reveal>Choisissez le mode qui correspond à votre boutique. Vous pouvez en changer à tout moment.</p>
</div>
<div class="grid-3" data-stagger>
<article class="card card--wide"><h3>Liens WhatsApp</h3><p><strong>Gratuit · 1 minute.</strong> Bouton client après l’achat et réponse en un clic depuis chaque commande. Aucune API, aucun compte à créer.</p></article>
<article class="card card--wide"><h3>CallMeBot</h3><p><strong>Gratuit · 5 minutes.</strong> Le vendeur reçoit automatiquement chaque commande sur son WhatsApp. Parfait pour une petite boutique.</p></article>
<article class="card card--wide"><h3>API WhatsApp Cloud (Meta)</h3><p><strong>Officiel · automatique.</strong> Messages automatiques au vendeur et aux clients, avec votre numéro WhatsApp Business et des modèles validés.</p></article>
</div>
</div>
</section>

<section class="section">
<div class="wrap process">
<div class="process-intro"><p class="eyebrow">Pourquoi WhatsApp</p><h2 data-reveal>En Tunisie, <em>tout se confirme</em> sur WhatsApp.</h2><p class="lead" data-reveal>Avec le paiement à la livraison, chaque commande doit être vérifiée avant d’envoyer le livreur. Commandly vous met en contact avec le client dès la première seconde.</p></div>
<ol class="steps"><span class="rail" aria-hidden="true"></span>
<li class="step"><span class="k"></span><h3>Commande passée</h3><p>Le client valide son panier sur votre boutique WooCommerce.</p></li>
<li class="step"><span class="k"></span><h3>Notification instantanée</h3><p>Vous recevez la commande complète sur WhatsApp ; le client reçoit sa confirmation.</p></li>
<li class="step"><span class="k"></span><h3>Confirmation rapide</h3><p>Vous vérifiez l’adresse et le téléphone en un message : moins de colis refusés.</p></li>
<li class="step"><span class="k"></span><h3>« Commande en route »</h3><p>Dès l’expédition, le client est prévenu automatiquement.</p></li>
</ol>
</div>
</section>

<section class="section section--tight">
<div class="wrap">
<div class="grid-3" data-stagger>
<figure class="media-frame"><img src="/assets/photos/commandly-bouton-client.webp" width="1200" height="474" loading="lazy" decoding="async" alt="Bouton Envoyer ma commande sur WhatsApp sur la page de remerciement WooCommerce"><figcaption>Le bouton client après l’achat</figcaption></figure>
<figure class="media-frame"><img src="/assets/photos/commandly-reglages.webp" width="1280" height="900" loading="lazy" decoding="async" alt="Page de réglages du plugin WhatsApp WooCommerce Commandly"><figcaption>Des réglages simples, en français</figcaption></figure>
<figure class="media-frame"><img src="/assets/photos/commandly-whatsapp-960.webp" width="960" height="1280" loading="lazy" decoding="async" alt="Message de nouvelle commande WooCommerce reçu sur WhatsApp"><figcaption>Le message reçu par le vendeur</figcaption></figure>
</div>
</div>
</section>

<section class="section section--ivory">
<div class="wrap">
<div class="head head--split">
<div><p class="eyebrow">FAQ</p><h2 data-reveal>Questions <em>fréquentes</em></h2></div>
<p class="lead" data-reveal>Besoin d’aide pour l’installation ou l’API WhatsApp de Meta ? <a href="/contact/?offre=plugin-whatsapp">Contactez-moi</a>, je réponds en général dans la journée.</p>
</div>
<div class="faq" data-reveal>{faq_html}</div>
<p class="promo-note" style="margin-top:28px">Commandly est un plugin indépendant, non affilié à WhatsApp ni à Meta. WhatsApp est une marque de Meta Platforms, Inc. Pour aller plus loin : <a href="/referencement-site-ecommerce-tunisie/">référencement de site e-commerce en Tunisie</a> et <a href="/creation-site-web/">création de site web</a>.</p>
</div>
</section>
</main>'''

out = re.sub(r'<main id="contenu">.*?</main>', lambda m: MAIN, src, flags=re.S)

# Head
old_title = re.search(r'<title>(.*?)</title>', out, re.S).group(1)
old_desc = re.search(r'<meta name="description" content="([^"]*)"', out).group(1)
out = out.replace(old_title, TITLE).replace(old_desc, DESC)
out = out.replace('https://seo-web.tn/creation-site-web/', URL)
out = out.replace('/assets/img/og-seo-web.jpg', '/assets/img/og-commandly.jpg')
out = re.sub(r'(<meta property="og:image:alt" content=")[^"]*', r'\1Plugin WhatsApp WooCommerce Commandly', out)
out = out.replace('aria-current="page" href="/creation-site-web/"', 'href="/creation-site-web/"')
out = out.replace('href="/creation-site-web/" aria-current="page"', 'href="/creation-site-web/"')

# JSON-LD: keep organisation + website, rebuild page nodes
m = re.search(r'<script type="application/ld\+json">(.*?)</script>', out, re.S)
data = json.loads(m.group(1))
keep = [n for n in data['@graph'] if n.get('@id') in ('https://seo-web.tn/#organisation', 'https://seo-web.tn/#website')]
graph = keep + [
    {"@type": "WebPage", "@id": URL + "#page", "url": URL, "name": TITLE, "description": DESC, "inLanguage": "fr-TN",
     "isPartOf": {"@id": "https://seo-web.tn/#website"}, "about": {"@id": URL + "#software"},
     "primaryImageOfPage": {"@type": "ImageObject", "url": "https://seo-web.tn/assets/photos/commandly-whatsapp.jpg"}},
    {"@type": "BreadcrumbList", "itemListElement": [
        {"@type": "ListItem", "position": 1, "name": "Accueil", "item": "https://seo-web.tn/"},
        {"@type": "ListItem", "position": 2, "name": "E-commerce", "item": "https://seo-web.tn/referencement-site-ecommerce-tunisie/"},
        {"@type": "ListItem", "position": 3, "name": "Plugin WhatsApp WooCommerce", "item": URL}]},
    {"@type": "SoftwareApplication", "@id": URL + "#software", "name": "Commandly – Order & Contact Form Notifications",
     "alternateName": "Commandly", "applicationCategory": "BusinessApplication", "applicationSubCategory": "Plugin WordPress",
     "operatingSystem": "WordPress 6.0+", "softwareVersion": "1.1.0", "inLanguage": ["fr", "en"],
     "description": "Plugin WordPress qui envoie sur WhatsApp les commandes WooCommerce et les messages des formulaires de contact.",
     "downloadUrl": "https://seo-web.tn" + ZIP, "image": "https://seo-web.tn/assets/photos/commandly-whatsapp.jpg",
     "screenshot": ["https://seo-web.tn/assets/photos/commandly-bouton-client.webp", "https://seo-web.tn/assets/photos/commandly-reglages.webp"],
     "offers": {"@type": "Offer", "price": "0", "priceCurrency": "TND", "availability": "https://schema.org/InStock"},
     "publisher": {"@id": "https://seo-web.tn/#organisation"}, "license": "https://www.gnu.org/licenses/gpl-2.0.html"},
    {"@type": "FAQPage", "mainEntity": [{"@type": "Question", "name": q, "acceptedAnswer": {"@type": "Answer", "text": a}} for q, a in FAQS]},
]
data['@graph'] = graph
out = out[:m.start(1)] + json.dumps(data, ensure_ascii=False, separators=(',', ':')) + out[m.end(1):]

os.makedirs(os.path.join(M, SLUG), exist_ok=True)
open(os.path.join(M, SLUG, 'index.html'), 'w', encoding='utf-8').write(out)
print('ok', len(out))
