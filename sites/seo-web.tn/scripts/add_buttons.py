import re, os, sys, glob

M = sys.argv[1]
SLUG = '/plugin-whatsapp-woocommerce/'
changed = []

ARROW = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>'
DL = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 4v11M7 10l5 5 5-5M5 20h14" stroke-linecap="round" stroke-linejoin="round"/></svg>'


def block(eyebrow, title, text):
    return f'''
<section class="section section--tight" id="plugin-whatsapp">
<div class="wrap">
<div class="promo" data-reveal="scale">
<div class="promo-badge"><span class="promo-days">0</span><span>dinar</span></div>
<div class="promo-body">
<p class="eyebrow">{eyebrow}</p>
<h2>{title}</h2>
<p class="lead">{text}</p>
<div class="btn-row"><a class="btn btn--gold" href="{SLUG}">Découvrir le plugin {ARROW}</a><a class="btn btn--ghost" href="/downloads/commandly-1.0.0.zip" download>Télécharger (zip) {DL}</a></div>
</div>
</div>
</div>
</section>'''


HOME_BLOCK = block('Nouveau · plugin gratuit',
                   'Vos commandes WooCommerce <em>sur WhatsApp</em>.',
                   'Commandly, mon plugin WordPress gratuit, envoie chaque nouvelle commande sur WhatsApp : au vendeur avec toutes les infos de livraison, et au client avec sa confirmation. Idéal pour le paiement à la livraison.')
PAGE_BLOCK = block('Plugin offert à mes clients e-commerce',
                   'Recevez chaque commande <em>sur WhatsApp</em>.',
                   'Avec Commandly, votre boutique WooCommerce vous envoie la commande complète sur WhatsApp et confirme automatiquement au client. Gratuit, en français, installé en une minute.')

for f in glob.glob(os.path.join(M, '**/*.html'), recursive=True):
    rel = os.path.relpath(f, M)
    if rel.startswith('plugin-whatsapp-woocommerce'):
        pass
    s = open(f, encoding='utf-8').read()
    o = s
    # 1. Mobile menu: before Contact.
    if SLUG not in re.search(r'<nav class="mnav".*?</nav>|<nav[^>]*class="mnav"[^>]*>.*?</nav>', s, re.S).group(0):
        s = re.sub(r'(<nav[^>]*class="mnav"[^>]*>.*?)(<li><a href="/contact/"[^>]*>Contact</a></li>)',
                   lambda m: m.group(1) + f'<li><a href="{SLUG}">Plugin WhatsApp</a></li>' + m.group(2), s, count=1, flags=re.S)
    # 2. Footer "Ressources" column.
    s = re.sub(r'(<h2>Ressources</h2><ul>.*?)(</ul>)',
               lambda m: m.group(1) + ('' if SLUG in m.group(1) else f'<li><a href="{SLUG}">Plugin WhatsApp WooCommerce</a></li>\n') + m.group(2),
               s, count=1, flags=re.S)
    # 3. Content blocks.
    if 'id="plugin-whatsapp"' not in s:
        if rel == 'index.html':
            s = re.sub(r'(<section class="section section--tight" id="offre">.*?</section>)', lambda m: m.group(1) + HOME_BLOCK, s, count=1, flags=re.S)
        elif rel in ('referencement-site-ecommerce-tunisie/index.html', 'creation-site-web/index.html'):
            # Insert before the FAQ section (last ivory section containing "faq").
            idx = s.rfind('<section', 0, s.find('class="faq"'))
            if idx > 0:
                s = s[:idx] + PAGE_BLOCK.lstrip('\n') + '\n' + s[idx:]
    if s != o:
        open(f, 'w', encoding='utf-8').write(s)
        changed.append(rel)

# 4. Sitemap.
sm = os.path.join(M, 'sitemap.xml')
x = open(sm, encoding='utf-8').read()
if SLUG not in x:
    entry = f'<url><loc>https://seo-web.tn{SLUG}</loc><lastmod>2026-12-10</lastmod><changefreq>monthly</changefreq><priority>0.7</priority></url>'
    x = x.replace('</urlset>', entry + '\n</urlset>')
    open(sm, 'w', encoding='utf-8').write(x)
    changed.append('sitemap.xml')

print(len(changed), 'fichiers modifiés')
print('\n'.join(sorted(changed)))
