import requests, http.cookiejar, os, time
D = os.path.dirname(os.path.abspath(__file__))
BASE = "https://fullmarketcannes.fr"
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36"

def session():
    path = os.path.join(D, "site/cj")
    txt = open(path).read().replace("#HttpOnly_", "")
    open(path, "w").write(txt)
    cj = http.cookiejar.MozillaCookieJar(path)
    cj.load(ignore_discard=True, ignore_expires=True)
    s = requests.Session(); s.cookies = cj
    s.headers["User-Agent"] = UA
    for i in range(8):
        n = s.get(BASE + "/wp-admin/admin-ajax.php?action=rest-nonce").text.strip()
        if len(n) == 10 and n.isalnum():
            s.headers["X-WP-Nonce"] = n
            return s
        time.sleep(10 * (i + 1))
    raise RuntimeError("no nonce")

def req(s, method, url, **kw):
    for i in range(6):
        try:
            r = s.request(method, url, timeout=120, **kw)
            if r.status_code < 500 and "WordPress &rsaquo; Installation" not in r.text[:2000]:
                if r.status_code < 400:
                    r.json()
                return r
        except (requests.RequestException, ValueError):
            pass
        time.sleep(8 * (i + 1))
    raise RuntimeError(f"{method} {url} failed after retries")

def api(s, method, path, **kw):
    r = req(s, method, BASE + "/wp-json/" + path, **kw)
    if r.status_code >= 400:
        raise RuntimeError(f"{method} {path} -> {r.status_code} {r.text[:400]}")
    time.sleep(0.8)
    return r.json()
