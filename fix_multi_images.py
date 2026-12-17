#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""Доустановка изображений для товаров, где в CSV несколько файлов через запятую."""
import csv, io, json, zipfile, base64, ssl, time, os
import urllib.request, urllib.error

ROOT = os.path.dirname(os.path.abspath(__file__))
CTX = ssl.create_default_context(); CTX.check_hostname = False; CTX.verify_mode = ssl.CERT_NONE
WC = "https://beta.ink-master.ru/wp-json/wc/v3"
AUTH = "Basic " + base64.b64encode(b"admin:MyV1 Tjt7 kWuw niHj U9Ps cQE5").decode()

sku_map = json.load(open(os.path.join(ROOT, 'sku_map.json'), encoding='utf-8'))
image_map = json.load(open(os.path.join(ROOT, 'image_map.json'), encoding='utf-8'))
linked = set(json.load(open(os.path.join(ROOT, 'linked.json'), encoding='utf-8')))

zf = zipfile.ZipFile(os.path.join(ROOT, 'inkmaster-wordpress-2026-12-17.zip'))
f = io.TextIOWrapper(zf.open('inkmaster-wordpress/woocommerce-products.csv'), encoding='utf-8-sig')

batch, n = [], 0
def flush():
    global batch, n
    if not batch: return
    for a in range(4):
        req = urllib.request.Request(WC + '/products/batch', data=json.dumps({'update': batch}).encode(), method='POST')
        req.add_header('Authorization', AUTH); req.add_header('Content-Type', 'application/json')
        try:
            with urllib.request.urlopen(req, timeout=120, context=CTX) as r:
                res = json.loads(r.read()); break
        except Exception:
            if a == 3: res = None
            time.sleep(3*(a+1))
    if res:
        for p in res.get('update', []):
            if p.get('id'): linked.add(p['id'])
        json.dump(list(linked), open(os.path.join(ROOT, 'linked.json'), 'w'))
        n += len(batch); print('fixed:', n, flush=True)
    batch = []

for row in csv.DictReader(f):
    sku = row['SKU'].strip()
    pid = sku_map.get(sku)
    if not pid or pid in linked: continue
    files = [x.strip() for x in row['Images'].split(',') if x.strip()]
    mids = [image_map.get(fn) for fn in files]
    mids = [m for m in mids if m]
    if not mids: continue
    batch.append({'id': pid, 'images': [{'id': m} for m in mids[:8]]})
    if len(batch) >= 50: flush()
flush()
print('DONE total linked:', len(linked), flush=True)
