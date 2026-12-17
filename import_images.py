#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""Загрузка изображений товаров: извлечение из снапшота, аплоад в медиатеку WP.
Результат: image_map.json {filename: media_id}. Возобновляемый."""
import csv, io, json, zipfile, os, base64, ssl, time
import urllib.request, urllib.error, urllib.parse
from concurrent.futures import ThreadPoolExecutor

ROOT = os.path.dirname(os.path.abspath(__file__))
CTX = ssl.create_default_context(); CTX.check_hostname = False; CTX.verify_mode = ssl.CERT_NONE
WP = "https://beta.ink-master.ru/wp-json/wp/v2"
AUTH = "Basic " + base64.b64encode(b"admin:MyV1 Tjt7 kWuw niHj U9Ps cQE5").decode()
IMG_DIR = os.path.join(ROOT, 'images')
os.makedirs(IMG_DIR, exist_ok=True)

def load_json(name, default):
    p = os.path.join(ROOT, name)
    return json.load(open(p, encoding='utf-8')) if os.path.exists(p) else default

def save_json(name, obj):
    json.dump(obj, open(os.path.join(ROOT, name), 'w', encoding='utf-8'), ensure_ascii=False)

# --- читаем соответствие snapshot path -> filename ---
pairs = []
zf = zipfile.ZipFile(os.path.join(ROOT, 'inkmaster-wordpress-2026-12-17.zip'))
f = io.TextIOWrapper(zf.open('inkmaster-wordpress/media-files.csv'), encoding='utf-8-sig')
for row in csv.DictReader(f):
    pairs.append((row['Snapshot path'].strip(), row['Filename'].strip()))
print('media refs:', len(pairs), flush=True)

# --- извлекаем недостающие файлы из снапшота ---
need = {sp: fn for sp, fn in pairs if not os.path.exists(os.path.join(IMG_DIR, fn))}
print('to extract:', len(need), flush=True)
if need:
    snap = zipfile.ZipFile(os.path.join(ROOT, 'inkmaster-site-snapshot-2026-12-17.zip'))
    n = 0
    for info in snap.infolist():
        # нормализуем: в архиве пути вида site/upload/...
        p = '/' + info.filename.split('/', 1)[-1] if info.filename.startswith('site/') else '/' + info.filename
        if p in need:
            fn = need.pop(p)
            with open(os.path.join(IMG_DIR, fn), 'wb') as out:
                out.write(snap.read(info))
            n += 1
            if n % 500 == 0: print('extracted', n, flush=True)
        if not need: break
    print('extracted total:', n, 'missing:', len(need), flush=True)

# --- загрузка в медиатеку ---
image_map = load_json('image_map.json', {})
todo = [fn for sp, fn in pairs if fn not in image_map and os.path.exists(os.path.join(IMG_DIR, fn))]
print('to upload:', len(todo), flush=True)
lock_count = [0]

def upload(fn):
    path = os.path.join(IMG_DIR, fn)
    for attempt in range(3):
        try:
            data = open(path, 'rb').read()
            req = urllib.request.Request(WP + '/media', data=data, method='POST')
            req.add_header('Authorization', AUTH)
            req.add_header('Content-Type', 'image/jpeg')
            req.add_header('Content-Disposition', f'attachment; filename="{fn}"')
            with urllib.request.urlopen(req, timeout=120, context=CTX) as r:
                mid = json.loads(r.read())['id']
            return fn, mid
        except Exception as e:
            time.sleep(2 * (attempt + 1))
    print('FAILED', fn, flush=True)
    return fn, None

t0 = time.time()
with ThreadPoolExecutor(max_workers=6) as ex:
    for i, (fn, mid) in enumerate(ex.map(upload, todo)):
        if mid: image_map[fn] = mid
        if (i + 1) % 200 == 0:
            save_json('image_map.json', image_map)
            print(f'uploaded {i+1}/{len(todo)}, {time.time()-t0:.0f}s', flush=True)
save_json('image_map.json', image_map)
print('TOTAL images:', len(image_map), flush=True)
print('DONE', flush=True)
