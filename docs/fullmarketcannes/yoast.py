import sys, os, re, time
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from wp import BASE
from bs4 import BeautifulSoup

KEEP = ("_wpnonce", "post_ID", "action", "originalaction", "post_type", "user_ID", "_wp_http_referer", "yoast_free_metabox_nonce")

def set_post_seo(s, pid, **fields):
    """fields: title, metadesc, focuskw, opengraph-title, ... (yoast_wpseo_ prefix added)."""
    for attempt in range(4):
        r = s.get(f"{BASE}/wp-admin/post.php?post={pid}&action=edit", timeout=120)
        if "yoast_free_metabox_nonce" in r.text: break
        time.sleep(10)
    b = BeautifulSoup(r.text, "html.parser")
    data = {}
    for i in b.find_all(["input", "textarea"]):
        n = i.get("name") or ""
        if n.startswith("yoast_wpseo_") or n in KEEP:
            if n == "action" and n in data: continue
            if n == "_wp_http_referer" and n in data: continue
            data[n] = i.text if i.name == "textarea" else (i.get("value") or "")
    data["action"] = "editpost"
    for k, v in fields.items():
        data["yoast_wpseo_" + k] = v
    mbn = re.search(r"meta-box-loader-nonce=([0-9a-f]+)", r.text).group(1)
    url = f"{BASE}/wp-admin/post.php?post={pid}&action=edit&meta-box-loader=1&meta-box-loader-nonce={mbn}&_locale=user"
    resp = s.post(url, data=data, timeout=120, headers={"X-WP-Nonce": s.headers.get("X-WP-Nonce", "")})
    time.sleep(1)
    return resp.status_code
