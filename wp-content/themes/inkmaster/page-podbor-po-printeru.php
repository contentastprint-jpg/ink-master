<?php
if (!defined('ABSPATH')) exit;
get_header();
$base = get_template_directory_uri() . '/assets/printers/';
?>
<main class="section">
    <div class="container">
        <h1 class="section-title"><span class="title-accent"><?php the_title(); ?></span></h1>
        <p class="section-sub">Введите модель устройства сразу или выберите бренд, чтобы сузить результаты. Покажем подходящие картриджи и расходные материалы.</p>

        <div id="printer-directory">
            <div class="brand-chips" id="brand-chips"></div>
            <div class="model-search">
                <input type="search" id="model-input" placeholder="Например: LaserJet Pro M404 или Canon MF4410" autocomplete="off">
            </div>
            <p class="picker-help" id="picker-help">Поиск работает по всем брендам</p>
            <div id="model-results" class="model-results" aria-live="polite"></div>
            <div id="product-results" class="product-results"></div>
        </div>
    </div>
</main>
<script>
(function () {
    var base = '<?php echo esc_url($base); ?>';
    var chipsEl = document.getElementById('brand-chips');
    var input = document.getElementById('model-input');
    var help = document.getElementById('picker-help');
    var modelResults = document.getElementById('model-results');
    var productResults = document.getElementById('product-results');
    var currentBrand = null;
    var brandData = null;
    var brandsIndex = {};
    var allBrandsPromise = null;
    var requestNumber = 0;
    var urlParams = new URLSearchParams(window.location.search);
    var initialBrand = urlParams.get('brand') || '';
    var initialModel = urlParams.get('model') || '';

    function safeName(brand) {
        var name = brand.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        return name || encodeURIComponent(brand.toLowerCase());
    }

    function setActiveBrand(brand) {
        Array.prototype.forEach.call(chipsEl.children, function (chip) {
            chip.classList.toggle('active', chip.dataset.brand === brand);
        });
    }

    function addBrandChip(brand, label) {
        var link = document.createElement('a');
        link.href = '#';
        link.className = 'brand-chip';
        link.textContent = label;
        link.dataset.brand = brand;
        link.addEventListener('click', function (event) {
            event.preventDefault();
            if (brand) selectBrand(brand);
            else resetBrand();
        });
        chipsEl.appendChild(link);
    }

    addBrandChip('', 'Все бренды');
    setActiveBrand('');

    fetch(base + 'index.json').then(function (response) { return response.json(); }).then(function (brands) {
        brandsIndex = brands;
        Object.keys(brands).sort(function (a, b) { return a.localeCompare(b); }).forEach(function (brand) {
            addBrandChip(brand, brand + ' (' + brands[brand] + ')');
        });
        if (initialBrand && brandsIndex[initialBrand]) {
            selectBrand(initialBrand);
        } else if (initialModel) {
            input.value = initialModel;
            initialModel = null;
            input.dispatchEvent(new Event('input'));
        }
    }).catch(function () {
        help.textContent = 'Не удалось загрузить список брендов. Обновите страницу.';
    });

    function resetBrand() {
        currentBrand = null;
        brandData = null;
        input.value = '';
        input.placeholder = 'Например: LaserJet Pro M404 или Canon MF4410';
        help.textContent = 'Поиск работает по всем брендам';
        modelResults.innerHTML = '';
        productResults.innerHTML = '';
        setActiveBrand('');
        input.focus();
    }

    function selectBrand(brand) {
        currentBrand = brand;
        brandData = null;
        input.value = '';
        modelResults.innerHTML = '';
        productResults.innerHTML = '';
        input.placeholder = 'Загружаем модели ' + brand + '…';
        help.textContent = 'Выбран бренд ' + brand;
        setActiveBrand(brand);
        fetch(base + safeName(brand) + '.json').then(function (response) { return response.json(); }).then(function (data) {
            brandData = data;
            input.placeholder = 'Введите модель ' + brand;
            if (initialModel) {
                input.value = initialModel;
                initialModel = null;
                renderMatches(input.value.trim().toLowerCase(), [{ brand: brand, data: data }]);
            }
            input.focus();
        }).catch(function () {
            help.textContent = 'Не удалось загрузить модели. Попробуйте ещё раз.';
        });
    }

    function loadAllBrands() {
        if (allBrandsPromise) return allBrandsPromise;
        allBrandsPromise = Promise.all(Object.keys(brandsIndex).map(function (brand) {
            return fetch(base + safeName(brand) + '.json').then(function (response) { return response.json(); }).then(function (data) {
                return { brand: brand, data: data };
            });
        }));
        return allBrandsPromise;
    }

    function addModelResult(model, data, brand) {
        var item = document.createElement('div');
        item.className = 'model-item';
        item.setAttribute('role', 'button');
        item.setAttribute('tabindex', '0');
        var name = document.createElement('strong');
        name.textContent = model;
        var type = document.createElement('span');
        type.textContent = (data[model].type || '') + (brand ? ' · ' + brand : '');
        var count = document.createElement('em');
        count.textContent = data[model].ids.length + ' товар(ов)';
        item.appendChild(name);
        item.appendChild(type);
        item.appendChild(count);
        function choose() { showProducts(model, data); }
        item.addEventListener('click', choose);
        item.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                choose();
            }
        });
        modelResults.appendChild(item);
    }

    function renderMatches(query, packs) {
        var matches = [];
        packs.forEach(function (pack) {
            Object.keys(pack.data).forEach(function (model) {
                if (model.toLowerCase().indexOf(query) !== -1) {
                    matches.push({ model: model, data: pack.data, brand: pack.brand });
                }
            });
        });
        matches.sort(function (a, b) {
            var aStart = a.model.toLowerCase().indexOf(query) === 0 ? 0 : 1;
            var bStart = b.model.toLowerCase().indexOf(query) === 0 ? 0 : 1;
            return aStart - bStart || a.model.localeCompare(b.model);
        });
        modelResults.innerHTML = '';
        if (!matches.length) {
            help.textContent = 'Модель не найдена. Проверьте написание или укажите только часть модели.';
            return;
        }
        help.textContent = matches.length > 12 ? 'Показаны первые 12 совпадений. Уточните модель для более точного поиска.' : 'Найдено моделей: ' + matches.length;
        matches.slice(0, 12).forEach(function (match) {
            addModelResult(match.model, match.data, currentBrand ? '' : match.brand);
        });
    }

    input.addEventListener('input', function () {
        var query = input.value.trim().toLowerCase();
        var currentRequest = ++requestNumber;
        modelResults.innerHTML = '';
        productResults.innerHTML = '';
        if (!query) {
            help.textContent = currentBrand ? 'Выбран бренд ' + currentBrand : 'Поиск работает по всем брендам';
            return;
        }
        help.textContent = 'Ищем совпадения…';
        if (currentBrand) {
            if (brandData) renderMatches(query, [{ brand: currentBrand, data: brandData }]);
            return;
        }
        loadAllBrands().then(function (packs) {
            if (currentRequest === requestNumber && !currentBrand) renderMatches(query, packs);
        }).catch(function () {
            help.textContent = 'Не удалось выполнить поиск. Проверьте соединение и попробуйте ещё раз.';
        });
    });

    function showProducts(model, data) {
        productResults.innerHTML = '';
        var info = document.createElement('h2');
        info.textContent = 'Совместимые расходные материалы: ' + model;
        productResults.appendChild(info);
        var list = document.createElement('div');
        list.className = 'compat-list';
        data[model].ids.forEach(function (id) {
            var link = document.createElement('a');
            link.href = '/?p=' + id;
            link.className = 'compat-link';
            link.textContent = 'Товар #' + id;
            link.dataset.pid = id;
            list.appendChild(link);
        });
        productResults.appendChild(list);
        var ids = data[model].ids.slice(0, 50);
        fetch('/wp-json/wp/v2/product?include=' + ids.join(',') + '&per_page=50').then(function (response) { return response.json(); }).then(function (items) {
            items.forEach(function (product) {
                var link = list.querySelector('a[data-pid="' + product.id + '"]');
                if (link) link.textContent = product.title.rendered;
            });
        });
        productResults.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
})();
</script>
<?php get_footer(); ?>
