#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""Постобработка после импорта: транслит slug категорий, бренды, меню, страница Каталог."""
import json, base64, ssl, time, urllib.request, urllib.error, urllib.parse, re, sys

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

# 2. Бренды (опционально, --brands)
if BRANDS:
    brands_from_meta = {}
    page = 1
    while True:
        prods = api('GET', f'/product?per_page=100&page={page}&meta_key=inkmaster_brand') or []
        if not prods: break
        for p in prods:
            for m in p.get('meta_data', []):
                if m['key'] == 'inkmaster_brand' and m['value']:
                    brands_from_meta.setdefault(m['value'], []).append(p['id'])
        page += 1
        if page > 120: break
    print('brands found:', len(brands_from_meta))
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
    for b, ids in brands_from_meta.items():
        tid = term_ids.get(b)
        if not tid: continue
        for pid in ids:
            api('POST', f'/product/{pid}', {'brand': [tid]})
            assigned += 1
        time.sleep(0.05)
    print('brands assigned to products:', assigned)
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
