#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""Импорт признака ассортимента (_assortment) и статуса наличия из CSV."""
import csv, io, json, zipfile, base64, ssl, time, os
import urllib.request, urllib.error

ROOT = os.path.dirname(os.path.abspath(__file__))
CTX = ssl.create_default_context(); CTX.check_hostname = False; CTX.verify_mode = ssl.CERT_NONE
WC = "https://beta.ink-master.ru/wp-json/wc/v3"
AUTH = "Basic " + base64.b64encode(b"admin:MyV1 Tjt7 kWuw niHj U9Ps cQE5").decode()

sku_map = json.load(open(os.path.join(ROOT, 'sku_map.json'), encoding='utf-8'))
done_p = os.path.join(ROOT, 'assort_done.json')
done = set(json.load(open(done_p, encoding='utf-8'))) if os.path.exists(done_p) else set()

STOCK = {'В наличии': 'instock', 'Под заказ': 'onbackorder', 'Нет в наличии': 'outofstock'}

zf = zipfile.ZipFile(os.path.join(ROOT, 'inkmaster-wordpress-2026-12-17.zip'))
f = io.TextIOWrapper(zf.open('inkmaster-wordpress/woocommerce-products.csv'), encoding='utf-8-sig')
rows = {}
for row in csv.DictReader(f):
    sku = row['SKU'].strip()
    if sku in sku_map and sku_map[sku] not in done:
        rows[sku] = row['Meta: inkmaster_archived_availability'].strip() or 'Наличие не указано'
print('to update:', len(rows), flush=True)

def api(url, data):
    for a in range(4):
        req = urllib.request.Request(url, data=json.dumps(data).encode(), method='POST')
        req.add_header('Authorization', AUTH); req.add_header('Content-Type', 'application/json')
        try:
            with urllib.request.urlopen(req, timeout=120, context=CTX) as r:
                return json.loads(r.read())
        except urllib.error.HTTPError as e:
            if e.code in (429,500,502,503,504) and a < 3: time.sleep(3*(a+1)); continue
            print('ERR', e.code, e.read()[:200], flush=True); return None
        except Exception:
            if a < 3: time.sleep(3*(a+1)); continue
            return None

batch, n = [], 0
def flush():
    global batch, n
    if not batch: return
    res = api(WC + '/products/batch', {'update': batch})
    if res:
        for p in res.get('update', []):
            if p.get('id'): done.add(p['id'])
        json.dump(list(done), open(done_p, 'w'))
        n += len(batch); print('assortment updated:', n, flush=True)
    batch = []

for sku, avail in rows.items():
    pid = sku_map[sku]
    batch.append({'id': pid, 'meta_data': [{'key': '_assortment', 'value': avail}],
                  'stock_status': STOCK.get(avail, 'outofstock')})
    if len(batch) >= 100: flush()
flush()
print('DONE', flush=True)
