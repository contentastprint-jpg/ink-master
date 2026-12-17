#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""Установка обложек категорий (через WC API)."""
import json, base64, ssl, time, urllib.request

CTX = ssl.create_default_context(); CTX.check_hostname = False; CTX.verify_mode = ssl.CERT_NONE
WP = "https://beta.ink-master.ru/wp-json/wp/v2"
WC = "https://beta.ink-master.ru/wp-json/wc/v3"
AUTH = "Basic " + base64.b64encode(b"admin:MyV1 Tjt7 kWuw niHj U9Ps cQE5").decode()

def get(url):
    req = urllib.request.Request(url)
    req.add_header('Authorization', AUTH)
    try:
        with urllib.request.urlopen(req, timeout=90, context=CTX) as r:
            return json.loads(r.read())
    except Exception as e:
        print('ERR', url, e); return None

terms = get(WP + '/product_cat?per_page=100') or []
for t in terms:
    tid = t['id']
    prods = get(WC + f'/products?category={tid}&per_page=1') or []
    if not prods: print('empty:', t['name']); continue
    imgs = prods[0].get('images') or []
    if not imgs: print('no photo:', t['name']); continue
    img_id = imgs[0].get('id')
    if not img_id: print('no media id:', t['name']); continue
    req = urllib.request.Request(WP + f'/product_cat/{tid}',
        data=json.dumps({'meta': {'thumbnail_id': img_id}}).encode(), method='POST')
    req.add_header('Authorization', AUTH); req.add_header('Content-Type', 'application/json')
    try:
        with urllib.request.urlopen(req, timeout=90, context=CTX) as r:
            json.loads(r.read())
        print('cover set:', t['name'])
    except Exception as e:
        print('ERR set', t['name'], e)
    time.sleep(0.15)
print('DONE')
