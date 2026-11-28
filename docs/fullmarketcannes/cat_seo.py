import sys, os, time
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from wp import session, BASE
from bs4 import BeautifulSoup

# id: (seo title, meta desc, focus kw, description or None to keep existing)
C = {
 145: ("Épicerie Cannes : Pâtes, Riz, Huiles & Biscuits en Livraison | Full Market",
       "Épicerie à Cannes ouverte 24h/24 : pâtes, riz, farine, huiles, pain, biscuits, thé et café livrés rapidement chez vous. Full Market, 56 bd de la République.",
       "épicerie cannes", None),
 74:  ("Eaux & Sodas à Cannes – Livraison de Boissons Fraîches | Full Market",
       "Coca-Cola, Oasis, Schweppes, Evian, Cristaline… Eaux, sodas, jus et thés glacés livrés frais à Cannes 24h/24 par l'épicerie Full Market.",
       "boissons cannes", None),
 138: ("Eau Minérale & Eau de Source – Livraison à Cannes | Full Market",
       "Evian, Cristaline, Perrier : eaux plates et gazeuses en bouteille ou en pack, livrées chez vous à Cannes 24h/24 par Full Market.", "eau livraison cannes", None),
 139: ("Sodas Coca-Cola, Fanta, Schweppes – Livraison Cannes | Full Market",
       "Tous les sodas en canette et bouteille : Coca-Cola, Fanta, Sprite, Schweppes, Orangina. Livraison rapide et fraîche à Cannes, jour et nuit.", "sodas cannes", None),
 140: ("Jus & Boissons aux Fruits Oasis, Caraïbos – Cannes | Full Market",
       "Oasis, Caraïbos et boissons aux fruits en canette ou en 2L, livrées à Cannes par l'épicerie Full Market, ouverte 24h/24.", "jus de fruits cannes", None),
 141: ("Thé Glacé Lipton Ice Tea & Estathé – Livraison Cannes | Full Market",
       "Lipton Ice Tea pêche ou framboise, Estathé : thés glacés livrés frais à Cannes 24h/24 par l'épicerie Full Market.", "ice tea cannes", None),
 142: ("Sirops à Diluer – Épicerie Full Market Cannes",
       "Sirops à diluer pour l'eau fraîche et les cocktails sans alcool, disponibles en livraison à Cannes chez Full Market.", "sirop cannes", None),
 143: ("Red Bull & Boissons Énergisantes – Livraison Cannes 24h/24 | Full Market",
       "Red Bull original et éditions limitées, Crazy Tiger : boissons énergisantes livrées fraîches à Cannes, de jour comme de nuit, par Full Market.", "red bull cannes", None),
 144: ("Cocktails Prêts à Boire Vody & Bantu – Livraison Cannes | Full Market",
       "Vody, Bantu : cocktails vodka prêts à boire en canette, livrés à Cannes 24h/24. Vente interdite aux mineurs. À consommer avec modération.", "cocktail prêt à boire cannes", None),
 146: ("Pâtes, Riz & Farine – Épicerie Cannes | Full Market",
       "Pâtes Panzani, riz basmati, farine de blé : les essentiels de l'épicerie salée livrés à Cannes 24h/24 par Full Market.", "pâtes riz cannes", None),
 147: ("Huile d'Olive & Huile de Tournesol – Épicerie Cannes | Full Market",
       "Huile d'olive vierge extra, huile de tournesol : livrées chez vous à Cannes par l'épicerie Full Market, ouverte 24h/24.", "huile d'olive cannes", None),
 148: ("Pain de Mie, Pains Burger & Biscottes – Épicerie Cannes | Full Market",
       "Pain de mie Harrys, pains burger briochés, baguettes précuites, biscottes : livrés à toute heure à Cannes par Full Market.", "pain de mie cannes", None),
 149: ("Biscuits & Gâteaux LU, Prince, Granola – Livraison Cannes | Full Market",
       "Biscuits LU, Prince, Pim's, Granola, Nutella Biscuits pour le goûter, livrés à Cannes 24h/24 par l'épicerie Full Market.", "biscuits cannes", None),
 150: ("Thé & Café Moulu, Capsules – Épicerie Cannes | Full Market",
       "Café moulu Grand'Mère, capsules L'OR, thé vert Lipton : livrés chez vous à Cannes par l'épicerie Full Market.", "café cannes", None),
 137: ("Droguerie, Jeux & Divers – Épicerie Full Market Cannes",
       "Briquets, jeux de cartes, mallette de poker et petits articles du quotidien chez Full Market, épicerie à Cannes ouverte 24h/24.", "épicerie de nuit cannes", None),
 151: ("Briquets BIC – Épicerie Full Market Cannes",
       "Briquets BIC et briquets jetables disponibles à l'épicerie Full Market Cannes, ouverte 24h/24, 56 bd de la République.", "briquet cannes", None),
 152: ("Jeu de Cartes & Mallette de Poker – Livraison Cannes | Full Market",
       "Jeux de 54 cartes et mallettes de poker pour vos soirées, livrés à Cannes 24h/24 par Full Market.", "jeu de cartes cannes", None),
 67:  ("Bières – Livraison de Bière à Cannes 24h/24 | Full Market",
       "Heineken, Corona, Desperados, 8.6 : bières à l'unité ou en pack livrées fraîches à Cannes jour et nuit par Full Market. À consommer avec modération.", "livraison bière cannes", "<p>Envie d'une bière bien fraîche ? Full Market Cannes vous livre <strong>vos bières à domicile à Cannes</strong>, 24h/24 et 7j/7 : Heineken, Corona, Desperados, 8.6 et bien d'autres, à l'unité ou en pack. Livraison rapide à Cannes, Le Cannet, Juan-les-Pins, Mougins et Mandelieu, ou retrait gratuit en magasin au 56 boulevard de la République. Vente d'alcool interdite aux mineurs.</p>"),
 113: ("Champagne – Livraison de Champagne à Cannes 24h/24 | Full Market",
       "Dom Pérignon, Ruinart, Veuve Clicquot, Mumm, Laurent-Perrier : champagne livré frais à Cannes jour et nuit par Full Market.", "livraison champagne cannes", "<p>Une soirée à fêter ? Full Market vous livre <strong>le champagne bien frais à Cannes</strong>, 24h/24 : Dom Pérignon, Ruinart, Veuve Clicquot, Laurent-Perrier, Mumm, Nicolas Feuillatte… Livraison à domicile, à l'hôtel, sur votre yacht ou au bureau à Cannes et alentours. L'abus d'alcool est dangereux pour la santé, à consommer avec modération.</p>"),
 79:  ("Cognac Hennessy – Livraison à Cannes 24h/24 | Full Market",
       "Cognac Hennessy et grandes maisons livrés à Cannes 24h/24 par Full Market, votre épicerie de nuit. À consommer avec modération.", "cognac cannes", "<p>Découvrez notre sélection de <strong>cognacs livrés à Cannes</strong> 24h/24 : Hennessy VS et grandes maisons, pour vos soirées et digestifs. Livraison rapide ou retrait en magasin. Vente interdite aux mineurs, à consommer avec modération.</p>"),
 134: ("Confiseries & Barres Chocolatées – Livraison Cannes | Full Market",
       "Kinder Bueno, bonbons Haribo et confiseries livrés à Cannes 24h/24 par l'épicerie Full Market.", "confiserie cannes", "<p>Kinder Bueno, bonbons Haribo, barres chocolatées : toutes vos <strong>confiseries livrées à Cannes</strong> de jour comme de nuit par l'épicerie Full Market.</p>"),
 80:  ("Packs Apéro & Formules Alcool – Livraison Cannes | Full Market",
       "Packs apéro vodka + Red Bull, whisky + Coca, gin tonic, bières : formules prêtes livrées à Cannes 24h/24 par Full Market.", "pack apéro cannes", "<p>Nos <strong>packs apéro</strong> réunissent tout pour la soirée : vodka + Red Bull, Jack Daniel's + Coca-Cola, rhum + soda, gin tonic, packs de bières, avec chips offertes selon la formule. Livraison rapide à Cannes 24h/24. À consommer avec modération.</p>"),
 129: ("Rhum – Livraison de Rhum à Cannes 24h/24 | Full Market",
       "Bumbu, Diplomático, Saint James, Captain Morgan, Old Nick : rhums livrés à Cannes jour et nuit par Full Market. À consommer avec modération.", "rhum cannes", "<p>Rhums ambrés, blancs, épicés et punchs : Bumbu, Diplomático, Saint James, Captain Morgan, Old Nick… Full Market vous <strong>livre le rhum à Cannes</strong> 24h/24 et 7j/7. Vente interdite aux mineurs.</p>"),
 122: ("Snacks, Chips & Apéritifs – Livraison Cannes 24h/24 | Full Market", None, "snacks cannes", None),
 98:  ("Tequila Don Julio, Clase Azul – Livraison Cannes | Full Market",
       "Don Julio, Clase Azul, San José : tequilas livrées à Cannes 24h/24 par Full Market, votre épicerie de nuit. À consommer avec modération.", "tequila cannes", "<p>Tequilas blanco, reposado et premium (Don Julio 1942, Clase Azul) <strong>livrées à Cannes</strong> 24h/24 par Full Market. Parfait pour vos soirées sur la Croisette. À consommer avec modération.</p>"),
 115: ("Vins – Livraison de Vin à Cannes 24h/24 | Full Market", None, "livraison vin cannes", None),
 118: ("Vin Blanc – Livraison à Cannes | Full Market",
       "Sauvignon, Chardonnay, Prosecco : vins blancs livrés frais à Cannes 24h/24 par Full Market. À consommer avec modération.", "vin blanc cannes", "<p>Notre sélection de <strong>vins blancs livrés à Cannes</strong> : Sauvignon, Chardonnay, effervescents. Servis frais, livrés jour et nuit.</p>"),
 117: ("Vin Rosé de Provence Minuty – Livraison Cannes | Full Market",
       "Minuty, JP. Chenet et rosés de Provence livrés frais à Cannes 24h/24 par Full Market. À consommer avec modération.", "rosé cannes", "<p>Rosés de Provence (Minuty Prestige, M de Minuty) et rosés du Sud <strong>livrés bien frais à Cannes</strong>, pour l'apéritif en terrasse ou à la plage.</p>"),
 116: ("Vin Rouge – Livraison à Cannes | Full Market",
       "Bordeaux Supérieur, Côtes du Rhône bio : vins rouges livrés à Cannes 24h/24 par Full Market. À consommer avec modération.", "vin rouge cannes", "<p>Bordeaux, Côtes du Rhône et vins rouges de caractère <strong>livrés à Cannes</strong> 24h/24 par Full Market.</p>"),
 112: ("Vodka Absolut, Cîroc, Poliakov – Livraison Cannes 24h/24 | Full Market",
       "Absolut, Cîroc, Eristoff, Poliakov, Bantu, Vody : vodkas et prêts-à-boire livrés à Cannes jour et nuit par Full Market.", "vodka cannes", "<p>Vodkas Absolut, Cîroc, Eristoff, Poliakov et cocktails vodka prêts à boire <strong>livrés à Cannes</strong> 24h/24. Ajoutez Red Bull et softs à votre commande pour la soirée. À consommer avec modération.</p>"),
 102: ("Whisky Jack Daniel's, Ballantine's – Livraison Cannes | Full Market", None, "whisky cannes", None),
}

def run():
    s = session()
    from wp import api
    from catalog import CATS
    cur = {c['id']: c['description'] for c in api(s, 'GET', 'wc/v3/products/categories', params={'per_page': 100})}
    st = __import__('json').load(open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'import_state.json')))['cats']
    orig = {st[k]: v[3] for k, v in CATS.items()}
    for tid, (title, desc, kw, html) in C.items():
        r = s.get(f"{BASE}/wp-admin/term.php?taxonomy=product_cat&tag_ID={tid}&post_type=product", timeout=120)
        f = BeautifulSoup(r.text, "html.parser").find("form", id="edittag")
        if f is None:
            print("no form", tid); time.sleep(10); continue
        data = []
        for el in f.find_all(["input", "textarea", "select"]):
            n = el.get("name")
            if not n or el.get("type") in ("submit", "button"): continue
            if el.name == "select":
                o = el.find("option", selected=True) or el.find("option")
                v = o.get("value", "") if o else ""
            elif el.name == "textarea": v = el.text
            else: v = el.get("value", "")
            if n == "description": v = html or cur.get(tid) or ("<p>" + orig[tid] + "</p>" if tid in orig else "")
            if n == "wpseo_title" and title: v = title
            if n == "wpseo_desc" and desc: v = desc
            if n == "wpseo_focuskw" and kw: v = kw
            data.append((n, v))
        # dedupe description (two textareas) keep first
        seen = set(); clean = []
        for n, v in data:
            if n == "description":
                if n in seen: continue
                seen.add(n)
            clean.append((n, v))
        p = s.post(f"{BASE}/wp-admin/edit-tags.php", data=clean, timeout=120, allow_redirects=False)
        print(tid, p.status_code, p.headers.get("location", "")[-40:])
        time.sleep(1.5)

if __name__ == "__main__":
    run()
