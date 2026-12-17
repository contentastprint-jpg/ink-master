#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""Импорт каталога InkMaster: товары + совместимость с принтерами через WooCommerce REST API.
Возобновляемый: sku_map.json хранит SKU -> product_id; прогресс в import_state.json."""
import csv, io, json, zipfile, base64, ssl, time, sys, os
import urllib.request, urllib.error

ROOT = os.path.dirname(os.path.abspath(__file__))
ZIP = os.path.join(ROOT, 'inkmaster-wordpress-2026-12-17.zip')
CTX = ssl.create_default_context(); CTX.check_hostname = False; CTX.verify_mode = ssl.CERT_NONE
WC = "https://beta.ink-master.ru/wp-json/wc/v3"
WP = "https://beta.ink-master.ru/wp-json/wp/v2"
AUTH = "Basic " + base64.b64encode(b"admin:MyV1 Tjt7 kWuw niHj U9Ps cQE5").decode()

def api(method, url, data=None, retries=4):
    for attempt in range(retries):
        body = json.dumps(data).encode("utf-8") if data is not None else None
        req = urllib.request.Request(url, data=body, method=method)
        req.add_header("Authorization", AUTH)
        req.add_header("Content-Type", "application/json")
        try:
            with urllib.request.urlopen(req, timeout=120, context=CTX) as r:
                return json.loads(r.read().decode("utf-8"))
        except urllib.error.HTTPError as e:
            txt = e.read()[:400]
            if e.code in (429, 500, 502, 503, 504) and attempt < retries - 1:
                time.sleep(3 * (attempt + 1)); continue
            print("ERR", method, url, e.code, txt, flush=True); return None
        except Exception as e:
            if attempt < retries - 1:
                time.sleep(3 * (attempt + 1)); continue
            print("ERR", method, url, repr(e), flush=True); return None

def load_json(name, default):
    p = os.path.join(ROOT, name)
    return json.load(open(p, encoding='utf-8')) if os.path.exists(p) else default

def save_json(name, obj):
    json.dump(obj, open(os.path.join(ROOT, name), 'w', encoding='utf-8'), ensure_ascii=False)

# ---------- 1. Совместимость по SKU ----------
compat = {}
zf = zipfile.ZipFile(ZIP)
f = io.TextIOWrapper(zf.open('inkmaster-wordpress/printer-compatibility.csv'), encoding='utf-8-sig')
for row in csv.DictReader(f):
    sku, model = row['SKU'].strip(), row['Model'].strip()
    if sku and model:
        compat.setdefault(sku, set()).add(model)
print('compat skus:', len(compat), flush=True)

# ---------- 2. Товары ----------
products = []
f = io.TextIOWrapper(zf.open('inkmaster-wordpress/woocommerce-products.csv'), encoding='utf-8-sig')
for row in csv.DictReader(f):
    products.append(row)
print('products:', len(products), flush=True)

# ---------- 3. Категории (иерархия из строки "A > B > C") ----------
cat_map = load_json('cat_map.json', {})  # path -> id

def ensure_category(path):
    if path in cat_map: return cat_map[path]
    parts = [p.strip() for p in path.split('>') if p.strip()]
    parent = 0; cur = ''
    for part in parts:
        cur = (cur + ' > ' + part).strip(' >')
        if cur in cat_map:
            parent = cat_map[cur]; continue
        found = api('GET', WP + '/product_cat?search=' + urllib.parse.quote(part) + '&per_page=100')
        cid = None
        for t in found or []:
            if t['name'] == part and t.get('parent', 0) == parent:
                cid = t['id']; break
        if cid is None:
            t = api('POST', WP + '/product_cat', {'name': part, 'parent': parent})
            if t and 'id' in t: cid = t['id']
            else:
                # возможно уже существует
                print('cat create failed:', cur, flush=True); cid = None
        if cid:
            cat_map[cur] = cid; save_json('cat_map.json', cat_map); parent = cid
    return cat_map.get(path, parent)

cat_ids = {}
for row in products:
    c = row['Categories'].strip()
    if c and c not in cat_ids:
        cat_ids[c] = ensure_category(c)
print('categories:', len(cat_ids), flush=True)

# ---------- 4. Пакетный импорт ----------
sku_map = load_json('sku_map.json', {})
batch_payload = []
done = 0
t0 = time.time()

def flush():
    global batch_payload, done
    if not batch_payload: return
    res = api('POST', WC + '/products/batch', {'create': batch_payload})
    if res:
        for p in res.get('create', []):
            if p.get('sku') and p.get('id'):
                sku_map[p['sku']] = p['id']
            else:
                print('  batch item failed:', str(p)[:300], flush=True)
        save_json('sku_map.json', sku_map)
        done += len(batch_payload)
        print(f'imported {done}, {time.time()-t0:.0f}s', flush=True)
    batch_payload = []

for row in products:
    sku = row['SKU'].strip()
    if sku in sku_map: continue
    models = sorted(compat.get(sku, []))
    meta = [
        {'key': '_compatible', 'value': ', '.join(models)},
        {'key': 'inkmaster_brand', 'value': row.get('Meta: inkmaster_brand', '')},
        {'key': 'inkmaster_source_path', 'value': row.get('Meta: inkmaster_source_path', '')},
    ]
    item = {
        'name': row['Name'],
        'sku': sku,
        'status': 'publish',
        'catalog_visibility': 'visible',
        'description': row['Description'],
        'short_description': row['Short description'],
        'regular_price': row['Regular price'],
        'stock_status': 'instock' if row.get('In stock?') == '1' else 'outofstock',
        'categories': [{'id': cat_ids[row['Categories']]}] if row['Categories'] in cat_ids else [],
        'meta_data': meta,
    }
    batch_payload.append(item)
    if len(batch_payload) >= 100: flush()
flush()
print('TOTAL imported:', len(sku_map), flush=True)
print('DONE', flush=True)
