import sys, os, json, io, re, unicodedata
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from wp import session, api, req, D
from catalog import CATS, EXISTING_IDS, P, SKIP_DUP, descriptions
import requests
from PIL import Image

s = session()
state_f = os.path.join(D, "import_state.json")
state = json.load(open(state_f)) if os.path.exists(state_f) else {"cats": {}, "media": {}, "products": {}}
def save(): json.dump(state, open(state_f, "w"), indent=1, ensure_ascii=False)

def slugify(t):
    t = unicodedata.normalize("NFKD", t).encode("ascii", "ignore").decode()
    return re.sub(r"[^a-z0-9]+", "-", t.lower()).strip("-")

# ---- categories
existing = {c["slug"]: c for c in api(s, "GET", "wc/v3/products/categories", params={"per_page": 100})}
for key, (name, slug, parent, desc) in CATS.items():
    pid = parent if isinstance(parent, int) else state["cats"][parent]
    body = {"name": name, "slug": slug, "parent": pid, "description": desc}
    if key in EXISTING_IDS:
        cid = EXISTING_IDS[key]; api(s, "POST", f"wc/v3/products/categories/{cid}", json=body)
    elif slug in existing:
        cid = existing[slug]["id"]; api(s, "POST", f"wc/v3/products/categories/{cid}", json=body)
    else:
        cid = api(s, "POST", "wc/v3/products/categories", json=body)["id"]
    state["cats"][key] = cid; print("cat", key, cid)
save()

# ---- scraped data
items = {}
for r in json.load(open(os.path.join(D, "ue_parsed.json"))):
    for it in r["items"]:
        items.setdefault(it["title"], it)

def make_image(url, fname):
    raw = requests.get(url, timeout=60).content
    im = Image.open(io.BytesIO(raw)).convert("RGB")
    side = max(im.size); canvas = Image.new("RGB", (side, side), "white")
    canvas.paste(im, ((side - im.size[0]) // 2, (side - im.size[1]) // 2))
    canvas = canvas.resize((800, 800), Image.LANCZOS)
    b = io.BytesIO(); canvas.save(b, "WEBP", quality=82); return b.getvalue()

existing_skus = {}
page = 1
while True:
    lst = api(s, "GET", "wc/v3/products", params={"per_page": 100, "page": page, "status": "any"})
    for p in lst:
        if p["sku"]: existing_skus[p["sku"]] = p["id"]
    if len(lst) < 100: break
    page += 1

for title, name, cat, blurb in P:
    if name is None or title in SKIP_DUP: continue
    it = items[title]
    sku = "UE-" + it["uuid"][:8]
    slug = slugify(name)
    if sku in state["products"] or sku in existing_skus:
        print("skip existing", name); continue
    # image
    mid = state["media"].get(sku)
    if not mid and it.get("img"):
        data = make_image(it["img"], slug)
        m = req(s, "POST", "https://fullmarketcannes.fr/wp-json/wp/v2/media", files={"file": (f"{slug}.webp", data, "image/webp")})
        if m.status_code >= 400: raise RuntimeError(m.text[:300])
        mid = m.json()["id"]
        api(s, "POST", f"wp/v2/media/{mid}", json={"alt_text": f"{name} - Full Market Cannes", "title": name})
        state["media"][sku] = mid; save()
    short, long = descriptions(name, cat, blurb)
    body = {
        "name": name, "slug": slug, "type": "simple", "status": "publish",
        "regular_price": f"{it['price']:.2f}", "sku": sku,
        "categories": [{"id": state["cats"][cat]}] + ([{"id": state["cats"]["epicerie"]}] if cat in ("pates","huiles","pains","biscuits","thecafe") else [])
                      + ([{"id": state["cats"]["softs"]}] if cat in ("eaux","sodas","jus","thes_glaces","sirops") else [])
                      + ([{"id": 112}] if cat == "rtd" else [])
                      + ([{"id": state["cats"]["divers"]}] if cat in ("briquets","jeux") else []),
        "short_description": short, "description": long,
        "manage_stock": False, "stock_status": "outofstock" if it.get("soldout") else "instock",
        "images": [{"id": mid}] if mid else [],
        "meta_data": [
            {"key": "_yoast_wpseo_focuskw", "value": f"{name.split('(')[0].strip()} Cannes"},
            {"key": "_yoast_wpseo_metadesc", "value": (f"{name} en livraison rapide à Cannes 24h/24. {blurb[0].upper()+blurb[1:]}. Commandez chez Full Market, votre épicerie à Cannes.")[:156]},
        ],
    }
    p = api(s, "POST", "wc/v3/products", json=body)
    state["products"][sku] = p["id"]; save()
    print("created", p["id"], name, body["regular_price"])
print("done", len(state["products"]))
