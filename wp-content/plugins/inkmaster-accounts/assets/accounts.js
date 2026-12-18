document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.ink-auth').forEach(function (auth) {
    var tabs = Array.from(auth.querySelectorAll('.ink-account-tab'));
    var panels = Array.from(auth.querySelectorAll('.ink-register-panel'));

    function activate(type) {
      if (type !== 'legal') type = 'individual';
      tabs.forEach(function (tab) {
        var active = tab.dataset.type === type;
        tab.classList.toggle('active', active);
        tab.setAttribute('aria-selected', String(active));
      });
      panels.forEach(function (panel) {
        var active = panel.dataset.panel === type;
        panel.classList.toggle('active', active);
        panel.hidden = !active;
      });
    }

    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        activate(tab.dataset.type);
      });
    });
    activate(auth.dataset.activeType);
  });

  document.querySelectorAll('.ink-password-toggle').forEach(function (button) {
    button.addEventListener('click', function () {
      var input = button.parentElement.querySelector('input');
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.textContent = show ? 'Скрыть' : 'Показать';
      button.setAttribute('aria-label', show ? 'Скрыть пароль' : 'Показать пароль');
    });
  });

  function randomInt(max) {
    var values = new Uint32Array(1);
    crypto.getRandomValues(values);
    return values[0] % max;
  }

  function generatePassword() {
    var groups = [
      'ABCDEFGHJKLMNPQRSTUVWXYZ',
      'abcdefghijkmnopqrstuvwxyz',
      '23456789',
      '!@#$%^&*_-+='
    ];
    var all = groups.join('');
    var chars = groups.map(function (group) { return group[randomInt(group.length)]; });
    for (var i = chars.length; i < 20; i++) chars.push(all[randomInt(all.length)]);
    for (var j = chars.length - 1; j > 0; j--) {
      var k = randomInt(j + 1);
      var tmp = chars[j]; chars[j] = chars[k]; chars[k] = tmp;
    }
    return chars.join('');
  }

  document.querySelectorAll('.ink-generate-password').forEach(function (button) {
    button.addEventListener('click', function () {
      var form = button.closest('form');
      var password = generatePassword();
      form.elements.password.type = 'text';
      form.elements.password_confirm.type = 'text';
      form.elements.password.value = password;
      form.elements.password_confirm.value = password;
      var output = form.querySelector('.ink-generated-password');
      var copy = form.querySelector('.ink-copy-password');
      output.textContent = password;
      output.hidden = false;
      copy.hidden = false;
      copy.dataset.password = password;
    });
  });

  document.querySelectorAll('.ink-copy-password').forEach(function (button) {
    button.addEventListener('click', function () {
      navigator.clipboard.writeText(button.dataset.password).then(function () {
        button.textContent = 'Скопировано';
        setTimeout(function () { button.textContent = 'Скопировать'; }, 1500);
      });
    });
  });

  document.querySelectorAll('.ink-register-panel form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      var terms = form.elements.terms;
      if (!terms || terms.checked) return;
      event.preventDefault();
      var error = form.querySelector('.ink-consent-error');
      if (!error) {
        error = document.createElement('div');
        error.className = 'ink-consent-error ink-notice ink-notice-error';
        error.setAttribute('role', 'alert');
        form.querySelector('.ink-checkbox').after(error);
      }
      error.textContent = 'Подтвердите согласие на обработку персональных данных и принятие Пользовательского соглашения.';
      terms.focus();
    });
  });

  var companyInput = document.getElementById('legal-company');
  if (companyInput) {
    var suggestions = document.getElementById('org-suggestions');
    var debounceTimer = null;
    var searchRequest = 0;

    function hideOrganizations() {
      suggestions.hidden = true;
      suggestions.innerHTML = '';
    }

    function showOrganizationMessage(text) {
      suggestions.innerHTML = '<div class="ink-org-message">' + text + '</div>';
      suggestions.hidden = false;
    }

    companyInput.addEventListener('input', function () {
      var query = companyInput.value.trim();
      clearTimeout(debounceTimer);
      if (query.length < 3) {
        hideOrganizations();
        return;
      }
      debounceTimer = setTimeout(function () {
        var request = ++searchRequest;
        showOrganizationMessage('Ищем организации в ЕГРЮЛ…');
        fetch(InkMasterOrganizations.url + '?query=' + encodeURIComponent(query) + '&nonce=' + encodeURIComponent(InkMasterOrganizations.nonce))
          .then(function (response) { return response.json(); })
          .then(function (data) {
            if (request !== searchRequest) return;
            suggestions.innerHTML = '';
            if (!data.items || !data.items.length) {
              showOrganizationMessage('Ничего не найдено. Проверьте название или введите ИНН.');
              return;
            }
            data.items.forEach(function (item) {
              var option = document.createElement('button');
              option.type = 'button';
              option.className = 'ink-org-option';
              option.setAttribute('role', 'option');
              var title = document.createElement('strong');
              title.textContent = item.name;
              var meta = document.createElement('span');
              meta.textContent = 'ИНН ' + item.inn + (item.region ? ' · ' + item.region : '');
              option.appendChild(title);
              option.appendChild(meta);
              option.addEventListener('click', function () {
                var form = companyInput.closest('form');
                companyInput.value = item.name;
                form.elements.inn.value = item.inn;
                form.elements.kpp.value = item.kpp;
                form.elements.ogrn.value = item.ogrn;
                form.elements.legal_address.value = item.address;
                hideOrganizations();
              });
              suggestions.appendChild(option);
            });
            suggestions.hidden = false;
          })
          .catch(function () {
            if (request === searchRequest) showOrganizationMessage('Сервис ЕГРЮЛ временно недоступен. Заполните реквизиты вручную.');
          });
      }, 350);
    });

    document.addEventListener('click', function (event) {
      if (!event.target.closest('.ink-org-search')) hideOrganizations();
    });
    companyInput.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') hideOrganizations();
    });
  }
});
