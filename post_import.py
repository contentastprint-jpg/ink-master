#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""Постобработка после импорта: транслит slug категорий, бренды, меню, страница Каталог."""
import json, base64, ssl, time, urllib.request, urllib.error, urllib.parse, re, sys, os

BRANDS = '--brands' in sys.argv

CTX = ssl.create_default_context(); CTX.check_hostname = False; CTX.verify_mode = ssl.CERT_NONE
WP = "https://beta.ink-master.ru/wp-json/wp/v2"
AUTH = "Basic " + base64.b64encode(b"admin:MyV1 Tjt7 kWuw niHj U9Ps cQE5").decode()

def api(method, path, data=None):
    for a in range(4):
        req = urllib.request.Request(WP + path, data=json.dumps(data).encode() if data else None, method=method)
        req.add_header('Authorization', AUTH); req.add_header('Content-Type', 'application/json')
        try:
            with urllib.request.urlopen(req, timeout=90, context=CTX) as r:
                return json.loads(r.read())
        except urllib.error.HTTPError as e:
            if e.code in (429,500,502,503,504) and a < 3: time.sleep(3*(a+1)); continue
            print('ERR', path, e.code, e.read()[:200], flush=True); return None
        except Exception:
            if a < 3: time.sleep(3*(a+1)); continue
            return None

TRANS = {'а':'a','б':'b','в':'v','г':'g','д':'d','е':'e','ё':'e','ж':'zh','з':'z','и':'i','й':'y','к':'k','л':'l','м':'m','н':'n','о':'o','п':'p','р':'r','с':'s','т':'t','у':'u','ф':'f','х':'h','ц':'c','ч':'ch','ш':'sh','щ':'sch','ъ':'','ы':'y','ь':'','э':'e','ю':'yu','я':'ya',' ':'-'}
def translit(s):
    out = ''.join(TRANS.get(ch, ch) for ch in s.lower())
    out = re.sub(r'-{2,}', '-', out).strip('-')
    return out

# 1. Транслит slug категорий товаров
terms = api('GET', '/product_cat?per_page=100') or []
changed = {}
for t in terms:
    slug = urllib.parse.unquote(t['slug'])
    if re.search(r'[а-яА-Я]', slug):
        new = translit(slug)
        r = api('POST', f"/product_cat/{t['id']}", {'slug': new})
        if r: changed[slug] = new; print('cat slug:', slug, '->', new)
print('slugs changed:', len(changed))

# 2. Бренды (опционально, --brands) — через WC API, там есть meta_data
if BRANDS:
    WC = "https://beta.ink-master.ru/wp-json/wc/v3"
    def wcapi(path):
        req = urllib.request.Request(WC + path)
        req.add_header('Authorization', AUTH)
        try:
            with urllib.request.urlopen(req, timeout=90, context=CTX) as r:
                return json.loads(r.read())
        except Exception as e:
            print('ERR wc', path, e, flush=True); return []
    brands_from_meta = {}
    page = 1
    while True:
        prods = wcapi(f'/products?per_page=100&page={page}')
        if not prods: break
        for p in prods:
            for m in p.get('meta_data', []):
                if m['key'] == 'inkmaster_brand' and m['value']:
                    brands_from_meta.setdefault(m['value'], []).append(p['id'])
        if len(prods) < 100: break
        page += 1
    print('brands found:', len(brands_from_meta), flush=True)
    term_ids = {}
    for b in brands_from_meta:
        found = api('GET', '/brand?search=' + urllib.parse.quote(b))
        tid = None
        for t in found or []:
            if t['name'] == b: tid = t['id']; break
        if not tid:
            t = api('POST', '/brand', {'name': b})
            tid = t and t.get('id')
        if tid: term_ids[b] = tid
        time.sleep(0.1)
    print('brand terms:', len(term_ids))
    assigned = 0
    # присвоение через wp/v2/product (таксономия brand), идемпотентно
    assigned_set = set()
    state_p = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'brands_assigned.json')
    if os.path.exists(state_p):
        assigned_set = set(json.load(open(state_p, encoding='utf-8')))
    for b, ids in brands_from_meta.items():
        tid = term_ids.get(b)
        if not tid: continue
        for pid in ids:
            if pid in assigned_set: continue
            r = api('POST', f'/product/{pid}', {'brand': [tid]})
            if r: assigned_set.add(pid)
            assigned += 1
            if assigned % 200 == 0:
                json.dump(list(assigned_set), open(state_p, 'w'))
                print('assigned progress:', len(assigned_set), flush=True)
            time.sleep(0.03)
    json.dump(list(assigned_set), open(state_p, 'w'))
    print('brands assigned to products:', len(assigned_set), flush=True)
else:
    print('brands skipped (use --brands)')

# 3. Страница shop
pages = api('GET', '/pages?search=shop&per_page=10') or []
pages = [p for p in pages if p['slug'] in ('shop','магазин')] or api('GET', '/pages?slug=shop') or []
print('shop page:', [(p['id'], p['slug'], p['link']) for p in pages])

# 4. Пункт меню «Каталог» -> /shop/
items = api('GET', '/menu-items?menus=3&per_page=100') or []
for it in items:
    if it['title'] == 'Каталог':
        url = pages[0]['link'] if pages else '/product-category/kartridzhi/'
        api('POST', f"/menu-items/{it['id']}", {'url': url})
        print('menu Каталог ->', url)
print('DONE')
