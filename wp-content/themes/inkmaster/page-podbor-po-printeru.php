<?php
/** Шаблон страницы: Подбор расходников по модели принтера */
if (!defined('ABSPATH')) exit;
get_header();
$base = get_template_directory_uri() . '/assets/printers/';
?>
<main class="section">
    <div class="container">
        <h1 class="section-title"><span class="title-accent"><?php the_title(); ?></span></h1>
        <p class="section-sub">Выберите бренд и введите модель устройства — покажем подходящие картриджи и расходные материалы.</p>

        <div id="printer-directory">
            <div class="brand-chips" id="brand-chips"></div>
            <div class="model-search">
                <input type="search" id="model-input" placeholder="Начните вводить модель, например: LaserJet Pro M404…" disabled>
            </div>
            <div id="model-results" class="model-results"></div>
            <div id="product-results" class="product-results"></div>
        </div>
    </div>
</main>
<script>
(function () {
    var base = '<?php echo esc_url($base); ?>';
    var chipsEl = document.getElementById('brand-chips');
    var input = document.getElementById('model-input');
    var modelResults = document.getElementById('model-results');
    var productResults = document.getElementById('product-results');
    var currentBrand = null, brandData = null;

    function safeName(b) {
        return b.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    }

    fetch(base + 'index.json').then(function (r) { return r.json(); }).then(function (brands) {
        Object.keys(brands).sort(function (a, b) { return a.localeCompare(b); }).forEach(function (b) {
            var a = document.createElement('a');
            a.href = '#';
            a.className = 'brand-chip';
            a.textContent = b + ' (' + brands[b] + ')';
            a.dataset.brand = b;
            a.onclick = function (e) {
                e.preventDefault();
                selectBrand(b);
            };
            chipsEl.appendChild(a);
        });
    });

    function selectBrand(brand) {
        currentBrand = brand; brandData = null;
        input.value = ''; modelResults.innerHTML = ''; productResults.innerHTML = '';
        input.placeholder = 'Загружаем модели ' + brand + '…';
        Array.prototype.forEach.call(chipsEl.children, function (c) {
            c.classList.toggle('active', c.dataset.brand === brand);
        });
        fetch(base + safeName(brand) + '.json').then(function (r) { return r.json(); }).then(function (data) {
            brandData = data;
            var n = Object.keys(data).length;
            input.disabled = false;
            input.placeholder = 'Введите модель (' + n + ' моделей), например: ' + Object.keys(data)[0];
            input.focus();
        });
    }

    input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase();
        modelResults.innerHTML = '';
        productResults.innerHTML = '';
        if (!q || !brandData) return;
        var matches = Object.keys(brandData).filter(function (m) {
            return m.toLowerCase().indexOf(q) !== -1;
        }).slice(0, 12);
        matches.forEach(function (m) {
            var d = document.createElement('div');
            d.className = 'model-item';
            d.innerHTML = '<strong>' + m + '</strong> <span>' + (brandData[m].type || '') + '</span> <em>' + brandData[m].ids.length + ' товар(ов)</em>';
            d.onclick = function () { showProducts(m); };
            modelResults.appendChild(d);
        });
    });

    function showProducts(model) {
        productResults.innerHTML = '';
        var info = document.createElement('h3');
        info.textContent = 'Совместимые расходные материалы: ' + model;
        productResults.appendChild(info);
        var list = document.createElement('div');
        list.className = 'compat-list';
        brandData[model].ids.forEach(function (id) {
            var a = document.createElement('a');
            a.href = '/?p=' + id;
            a.className = 'compat-link';
            a.textContent = 'Товар #' + id;
            a.dataset.pid = id;
            list.appendChild(a);
        });
        productResults.appendChild(list);
        // подтягиваем названия товаров через REST
        var ids = brandData[model].ids.slice(0, 50);
        fetch('/wp-json/wp/v2/product?include=' + ids.join(',') + '&per_page=50').then(function (r) { return r.json(); }).then(function (items) {
            items.forEach(function (p) {
                var a = list.querySelector('a[data-pid="' + p.id + '"]');
                if (a) a.textContent = p.title.rendered;
            });
        });
        productResults.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
})();
</script>
<?php get_footer(); ?>
