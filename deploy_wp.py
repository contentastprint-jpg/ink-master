#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""Деплой InkMaster на beta.ink-master.ru: активация темы, страницы, меню."""
import json, urllib.request, base64, ssl

CTX = ssl.create_default_context()
CTX.check_hostname = False
CTX.verify_mode = ssl.CERT_NONE

BASE = "https://beta.ink-master.ru/wp-json/wp/v2"
AUTH = base64.b64encode(b"admin:MyV1 Tjt7 kWuw niHj U9Ps cQE5").decode()

def api(method, path, data=None, extra_headers=None):
    url = BASE + path
    body = json.dumps(data).encode("utf-8") if data is not None else None
    req = urllib.request.Request(url, data=body, method=method)
    req.add_header("Authorization", "Basic " + AUTH)
    req.add_header("Content-Type", "application/json")
    for k, v in (extra_headers or {}).items():
        req.add_header(k, v)
    try:
        with urllib.request.urlopen(req, timeout=60, context=CTX) as r:
            return json.loads(r.read().decode("utf-8"))
    except urllib.error.HTTPError as e:
        print("ERR", method, path, e.code, e.read()[:300])
        return None

# 1. Активируем тему
themes = api("GET", "/themes?per_page=100")
ink = [t for t in themes if t.get("stylesheet") == "inkmaster"]
if ink and not ink[0].get("status") == "active":
    res = api("POST", "/themes/inkmaster", {"status": "active"})
    print("theme activate:", res and res.get("status"))
else:
    print("theme:", ink[0].get("status") if ink else "NOT FOUND")

# 2. Страницы (тексты — оригинальные, для InkMaster)
PAGES = [
    ("katalog", "Каталог", None, """
<h2>Каталог InkMaster</h2>
<p>Раздел находится в наполнении. Здесь будут размещены картриджи, чернила, тонеры и комплектующие с фильтрами по брендам и моделям устройств.</p>
<p>Популярные разделы:</p>
<ul>
<li><a href="/katalog/kartridzhi-lazernye/">Лазерные картриджи</a></li>
<li><a href="/katalog/kartridzhi-strujnye/">Струйные картриджи</a></li>
<li><a href="/katalog/chernila-i-toner/">Чернила и тонер</a></li>
<li><a href="/katalog/fotobarabany/">Фотобарабаны</a></li>
<li><a href="/katalog/rashodniki-3d/">Расходники для 3D-печати</a></li>
</ul>
<p>Не нашли нужную позицию? Позвоните нам — подберём по модели вашего устройства.</p>
"""),
    ("kartridzhi-lazernye", "Лазерные картриджи", "katalog", "<p>Раздел в наполнении: оригинальные и совместимые лазерные картриджи для HP, Canon, Brother, Kyocera, Pantum, Xerox, Lexmark.</p>"),
    ("kartridzhi-strujnye", "Струйные картриджи", "katalog", "<p>Раздел в наполнении: струйные картриджи и картриджные наборы для Epson, Canon, HP, Brother.</p>"),
    ("chernila-i-toner", "Чернила и тонер", "katalog", "<p>Раздел в наполнении: чернила для заправки струйных картриджей и СНПЧ, тонеры для лазерных картриджей.</p>"),
    ("fotobarabany", "Фотобарабаны", "katalog", "<p>Раздел в наполнении: фотобарабаны (DK, DR, Imaging Unit) для лазерных принтеров и МФУ.</p>"),
    ("rashodniki-3d", "Расходники для 3D-печати", "katalog", "<p>Раздел в наполнении: филаменты PLA, PETG, ABS и комплектующие для 3D-принтеров.</p>"),
    ("zapravka-kartridzhej", "Заправка и восстановление картриджей", None, """
<h2>Заправка лазерных и струйных картриджей</h2>
<p>Заправка картриджа — способ существенно сократить расходы на печать без потери качества. Мы используем тонеры и чернила проверенных производителей и проверяем результат на тестовых отпечатках.</p>
<h3>Что входит в услугу</h3>
<ul>
<li>разборка и очистка картриджа от остатков отработанного тонера;</li>
<li>заправка тонером или чернилами под вашу модель;</li>
<li>замена чипа, фотобарабана, ракеля или магнитного вала при необходимости;</li>
<li>тестовая печать и упаковка.</li>
</ul>
<h3>Почему выбирают нас</h3>
<ul>
<li>гарантия на заправку и установленные комплектующие;</li>
<li>срочное выполнение — от 15 минут в присутствии клиента;</li>
<li>выезд и обслуживание на территории клиента для организаций;</li>
<li>прозрачное ценообразование — цена зависит от модели картриджа.</li>
</ul>
<p>Чтобы узнать стоимость заправки, позвоните нам или пришлите модель картриджа через форму обратной связи.</p>
"""),
    ("servis-orgtehniki", "Сервис и обслуживание оргтехники", None, """
<h2>Ремонт и обслуживание принтеров, МФУ и копиров</h2>
<p>Диагностируем и устраняем неисправности печатающей техники любой сложности: замена термоузлов, роликов захвата, печатающих головок, прошивка, чистка и профилактика.</p>
<h3>Форматы обслуживания</h3>
<ul>
<li>разовый ремонт по прозрачной смете — работы начинаем после согласования стоимости;</li>
<li>выезд специалиста в офис по Москве;</li>
<li>абонентское обслуживание: регламентные работы, приоритетные выезды, запасные расходные материалы.</li>
</ul>
<p>Для расчёта стоимости обслуживания свяжитесь с нами — уточните модель устройства и описание неисправности.</p>
"""),
    ("dlya-biznesa", "Для бизнеса", None, """
<h2>Обслуживание печатной инфраструктуры компаний</h2>
<p>InkMaster работает с корпоративными клиентами по договору: поставки расходных материалов, заправка картриджей, ремонт и обслуживание парка печатающей техники.</p>
<ul>
<li>закреплённый персональный менеджер;</li>
<li>отсрочка платежа и специальные условия при регулярных заказах;</li>
<li>полный пакет закрывающих документов;</li>
<li>отчётность по расходным материалам по каждому устройству.</li>
</ul>
<p>Оставьте заявку — подготовим индивидуальное предложение под ваш парк техники.</p>
"""),
    ("garantiya", "Гарантия и возврат", None, """
<h2>Гарантия и возврат товара</h2>
<p>На все товары и услуги InkMaster действует гарантия. Если товар не подошёл или выявился заводской дефект, мы заменим его или вернём деньги.</p>
<ul>
<li>гарантия на товары — согласно условиям производителя, не менее 1 года на расходные материалы;</li>
<li>гарантия на заправку и ремонт — на выполненную работу и установленные комплектующие;</li>
<li>возврат товара надлежащего качества — в течение 14 дней при сохранении упаковки и товарного вида.</li>
</ul>
<p>По вопросам гарантии обращайтесь по телефону или на электронную почту — указаны в разделе «Контакты».</p>
"""),
    ("kontakty", "Контакты", None, """
<h2>Свяжитесь с нами</h2>
<p>Телефон: <strong>+7 (495) 000-00-00</strong> (пн–пт с 9:00 до 19:00)</p>
<p>Электронная почта: <strong>info@ink-master.ru</strong></p>
<p>Адрес офиса и склада: г. Москва, ул. Примерная, д. 1</p>
<p>Для заявок и вопросов о подборе расходных материалов также можно воспользоваться поиском по модели принтера на главной странице.</p>
"""),
]

existing = {p["slug"]: p for p in (api("GET", "/pages?per_page=100") or [])}
slug_to_id = {}
for slug, title, parent_slug, content in PAGES:
    data = {"title": title, "slug": slug, "content": content, "status": "publish"}
    if parent_slug:
        data["parent"] = slug_to_id[parent_slug]
    if slug in existing:
        p = api("POST", f"/pages/{existing[slug]["id"]}", data)
        action = "updated"
    else:
        p = api("POST", "/pages", data)
        action = "created"
    if p:
        slug_to_id[slug] = p["id"]
        print(action, slug, p["id"])

# 3. Главное меню
menus = api("GET", "/menus") or []
menu = next((m for m in menus if m["name"] == "Главное меню"), None)
if not menu:
    menu = api("POST", "/menus", {"name": "Главное меню"})
print("menu id:", menu["id"])

MENU_ITEMS = [
    ("Главная", "/", None),
    ("Каталог", "/katalog/", None),
    ("Заправка картриджей", "/zapravka-kartridzhej/", None),
    ("Сервис оргтехники", "/servis-orgtehniki/", None),
    ("Для бизнеса", "/dlya-biznesa/", None),
    ("Гарантия", "/garantiya/", None),
    ("Контакты", "/kontakty/", None),
]
existing_items = api("GET", f"/menu-items?menus={menu['id']}&per_page=100") or []
if not existing_items:
    for title, url, parent in MENU_ITEMS:
        it = api("POST", "/menu-items", {
            "menus": menu["id"], "title": title, "url": url,
            "status": "publish", "parent": parent or 0,
        })
        print("menu item:", title, it and it["id"])
else:
    print("menu items already exist:", len(existing_items))

# 4. Закрепить меню за локацией primary
loc = api("GET", "/menu-locations") or {}
print("locations:", loc)
api("POST", "/menu-locations/primary", {"menu": menu["id"]})

# 5. Описание сайта
api("POST", "/settings", {"description": "Картриджи, чернила и услуги печати: подбор, заправка, восстановление и доставка по всей России."})
print("settings updated")
print("DONE")
