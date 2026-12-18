document.addEventListener('DOMContentLoaded', function () {
  var catalogButton = document.getElementById('catalog-toggle');
  var catalogMenu = document.getElementById('catalog-menu');
  var mobileButton = document.getElementById('mobile-menu-toggle');
  var navigation = document.getElementById('primary-navigation');

  function closeCatalog() {
    if (!catalogButton || !catalogMenu) return;
    catalogButton.setAttribute('aria-expanded', 'false');
    catalogMenu.hidden = true;
  }

  if (catalogButton && catalogMenu) {
    catalogButton.addEventListener('click', function (event) {
      event.stopPropagation();
      var open = catalogButton.getAttribute('aria-expanded') === 'true';
      catalogButton.setAttribute('aria-expanded', String(!open));
      catalogMenu.hidden = open;
    });
    catalogMenu.addEventListener('click', function (event) {
      event.stopPropagation();
    });
  }

  function closeMobileMenu() {
    if (!mobileButton || !navigation) return;
    mobileButton.setAttribute('aria-expanded', 'false');
    navigation.classList.remove('is-open');
    document.body.classList.remove('menu-open');
  }

  if (mobileButton && navigation) {
    mobileButton.addEventListener('click', function (event) {
      event.stopPropagation();
      var open = mobileButton.getAttribute('aria-expanded') === 'true';
      if (open) {
        closeMobileMenu();
        return;
      }
      mobileButton.setAttribute('aria-expanded', 'true');
      navigation.classList.add('is-open');
      navigation.style.maxHeight = 'calc(100dvh - ' + document.querySelector('.site-header').offsetHeight + 'px)';
      navigation.scrollTop = 0;
      document.body.classList.add('menu-open');
      closeCatalog();
    });
    navigation.addEventListener('click', function (event) {
      event.stopPropagation();
      if (event.target.closest('a')) closeMobileMenu();
    });
  }

  document.addEventListener('click', function (event) {
    closeCatalog();
    if (navigation && mobileButton && !navigation.contains(event.target) && !mobileButton.contains(event.target)) closeMobileMenu();
    document.querySelectorAll('.header-dropdown[open]').forEach(function (dropdown) {
      if (!dropdown.contains(event.target)) dropdown.removeAttribute('open');
    });
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeCatalog();
      closeMobileMenu();
      document.querySelectorAll('.header-dropdown[open]').forEach(function (dropdown) {
        dropdown.removeAttribute('open');
      });
    }
  });

  window.addEventListener('resize', function () {
    if (window.innerWidth > 860) closeMobileMenu();
  });

  var searchForm = document.querySelector('.header-search[data-printer-base]');
  if (!searchForm) return;
  var searchInput = document.getElementById('header-search-input');
  var suggestions = document.getElementById('header-search-suggestions');
  var printerBase = searchForm.dataset.printerBase;
  var pickerUrl = searchForm.dataset.pickerUrl;
  var brandsIndex = null;
  var printerPacksPromise = null;
  var searchRequest = 0;

  function safeName(brand) {
    var name = brand.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    return name || encodeURIComponent(brand.toLowerCase());
  }

  function loadBrands() {
    if (brandsIndex) return Promise.resolve(brandsIndex);
    return fetch(printerBase + 'index.json').then(function (response) {
      if (!response.ok) throw new Error('Brands unavailable');
      return response.json();
    }).then(function (data) {
      brandsIndex = data;
      return data;
    });
  }

  function loadPrinters() {
    if (printerPacksPromise) return printerPacksPromise;
    printerPacksPromise = loadBrands().then(function (brands) {
      return Promise.all(Object.keys(brands).map(function (brand) {
        return fetch(printerBase + safeName(brand) + '.json').then(function (response) {
          if (!response.ok) throw new Error('Models unavailable');
          return response.json();
        }).then(function (data) {
          return { brand: brand, data: data };
        });
      }));
    });
    return printerPacksPromise;
  }

  function clearSuggestions() {
    suggestions.innerHTML = '';
    suggestions.hidden = true;
  }

  function addHeading(text) {
    var heading = document.createElement('div');
    heading.className = 'search-suggestion-heading';
    heading.textContent = text;
    suggestions.appendChild(heading);
  }

  function addLink(url, title, meta) {
    var link = document.createElement('a');
    link.className = 'search-suggestion-link';
    link.href = url;
    var titleElement = document.createElement('strong');
    titleElement.textContent = title;
    link.appendChild(titleElement);
    if (meta) {
      var metaElement = document.createElement('span');
      metaElement.textContent = meta;
      link.appendChild(metaElement);
    }
    suggestions.appendChild(link);
  }

  function showSuggestions() {
    suggestions.hidden = !suggestions.children.length;
  }

  function renderProducts(products) {
    if (!products.length) return;
    addHeading('Картриджи и товары');
    products.forEach(function (product) {
      var title = typeof product.title === 'string' ? product.title : (product.title && product.title.rendered ? product.title.rendered : '');
      if (title) addLink(product.link, title, 'Перейти к товару');
    });
  }

  function renderModels(query, packs) {
    var matches = [];
    packs.forEach(function (pack) {
      Object.keys(pack.data).forEach(function (model) {
        if (model.toLowerCase().indexOf(query) !== -1) {
          matches.push({ model: model, brand: pack.brand });
        }
      });
    });
    matches.sort(function (a, b) {
      var aStart = a.model.toLowerCase().indexOf(query) === 0 ? 0 : 1;
      var bStart = b.model.toLowerCase().indexOf(query) === 0 ? 0 : 1;
      return aStart - bStart || a.model.localeCompare(b.model);
    });
    if (!matches.length) return;
    addHeading('Модели принтеров');
    matches.slice(0, 6).forEach(function (match) {
      var url = pickerUrl + '?brand=' + encodeURIComponent(match.brand) + '&model=' + encodeURIComponent(match.model);
      addLink(url, match.model, match.brand + ' · подобрать расходники');
    });
  }

  searchInput.addEventListener('input', function () {
    var query = searchInput.value.trim();
    var normalized = query.toLowerCase();
    var currentRequest = ++searchRequest;
    clearSuggestions();
    if (normalized.length < 2) return;

    suggestions.innerHTML = '<div class="search-suggestion-loading">Ищем модели и товары…</div>';
    suggestions.hidden = false;

    fetch('/wp-json/inkmaster/v1/search?query=' + encodeURIComponent(query))
      .then(function (response) { return response.json(); })
      .then(function (products) {
        if (currentRequest !== searchRequest || !Array.isArray(products)) return;
        if (currentRequest === searchRequest && suggestions.querySelector('.search-suggestion-loading')) suggestions.innerHTML = '';
        renderProducts(products);
        showSuggestions();
      })
      .catch(function () {});

    loadPrinters().then(function (packs) {
      if (currentRequest !== searchRequest) return;
      if (suggestions.querySelector('.search-suggestion-loading')) suggestions.innerHTML = '';
      renderModels(normalized, packs);
      showSuggestions();
    }).catch(function () {
      if (currentRequest === searchRequest && suggestions.querySelector('.search-suggestion-loading')) {
        suggestions.innerHTML = '';
        suggestions.hidden = true;
      }
    });
  });

  searchInput.addEventListener('focus', function () {
    if (suggestions.children.length) suggestions.hidden = false;
  });

  document.addEventListener('click', function (event) {
    if (!searchForm.contains(event.target)) clearSuggestions();
  });

  searchInput.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') clearSuggestions();
  });

  document.querySelectorAll('.quick-order-toggle').forEach(function (button) {
    button.addEventListener('click', function () {
      var panel = document.getElementById(button.getAttribute('aria-controls'));
      if (!panel) return;
      var open = button.getAttribute('aria-expanded') === 'true';
      button.setAttribute('aria-expanded', String(!open));
      panel.hidden = open;
      if (!open) {
        var nameInput = panel.querySelector('input[name="name"]');
        if (nameInput) nameInput.focus();
      }
    });
  });

  document.querySelectorAll('.quick-order-form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      var button = form.querySelector('.quick-order-submit');
      var status = form.querySelector('.quick-order-status');
      if (!form.elements.terms.checked) {
        status.className = 'quick-order-status is-error';
        status.textContent = 'Подтвердите согласие на обработку персональных данных и принятие Пользовательского соглашения.';
        form.elements.terms.focus();
        return;
      }
      button.disabled = true;
      status.className = 'quick-order-status';
      status.textContent = 'Создаём заказ…';
      fetch(InkMasterQuickOrder.url, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
          nonce: InkMasterQuickOrder.nonce,
          product_id: form.dataset.productId,
          quantity: form.elements.quantity.value,
          name: form.elements.name.value,
          phone: form.elements.phone.value,
          terms: form.elements.terms.checked ? 1 : 0,
          website: form.elements.website.value
        })
      }).then(function (response) {
        return response.json().then(function (data) {
          if (!response.ok) throw new Error(data.message || 'Не удалось создать заказ');
          return data;
        });
      }).then(function (data) {
        status.className = 'quick-order-status is-success';
        status.textContent = data.message;
        form.reset();
        form.elements.quantity.value = 1;
      }).catch(function (error) {
        status.className = 'quick-order-status is-error';
        status.textContent = error.message;
      }).finally(function () {
        button.disabled = false;
      });
    });
  });
});
