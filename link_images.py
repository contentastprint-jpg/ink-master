#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""Привязка изображений к товарам по SKU после импорта."""
import csv, io, json, zipfile, base64, ssl, time, os
import urllib.request, urllib.error

ROOT = os.path.dirname(os.path.abspath(__file__))
CTX = ssl.create_default_context(); CTX.check_hostname = False; CTX.verify_mode = ssl.CERT_NONE
WC = "https://beta.ink-master.ru/wp-json/wc/v3"
AUTH = "Basic " + base64.b64encode(b"admin:MyV1 Tjt7 kWuw niHj U9Ps cQE5").decode()

sku_map = json.load(open(os.path.join(ROOT, 'sku_map.json'), encoding='utf-8'))
image_map = json.load(open(os.path.join(ROOT, 'image_map.json'), encoding='utf-8'))
linked_path = os.path.join(ROOT, 'linked.json')
linked = json.load(open(linked_path, encoding='utf-8')) if os.path.exists(linked_path) else []

zf = zipfile.ZipFile(os.path.join(ROOT, 'inkmaster-wordpress-2026-12-17.zip'))
f = io.TextIOWrapper(zf.open('inkmaster-wordpress/woocommerce-products.csv'), encoding='utf-8-sig')

def api(method, url, data=None):
    for a in range(4):
        req = urllib.request.Request(url, data=json.dumps(data).encode() if data else None, method=method)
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

batch = []; done = 0
def flush():
    global batch, done
    if not batch: return
    res = api('POST', WC + '/products/batch', {'update': batch})
    if res:
        for p in res.get('update', []):
            if 'id' in p: linked.append(p['id'])
        json.dump(linked, open(linked_path, 'w'))
        done += len(batch); print('linked', done, flush=True)
    batch = []

for row in csv.DictReader(f):
    sku = row['SKU'].strip(); img = row['Images'].strip()
    pid = sku_map.get(sku); mid = image_map.get(img)
    if pid and mid and pid not in linked:
        batch.append({'id': pid, 'images': [{'id': mid}]})
        if len(batch) >= 100: flush()
flush()
print('DONE linked total:', len(linked), flush=True)
