document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('ink-business-lead-form');
  if (form) {
  var button = form.querySelector('.ink-lead-submit');
  var status = form.querySelector('.ink-lead-status');

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (!form.elements.terms.checked) {
      status.className = 'ink-lead-status is-error';
      status.textContent = 'Подтвердите согласие на обработку персональных данных и принятие Пользовательского соглашения.';
      form.elements.terms.focus();
      return;
    }
    button.disabled = true;
    status.className = 'ink-lead-status';
    status.textContent = 'Отправляем заявку…';
    var data = {
      nonce: InkMasterLeads.nonce,
      name: form.elements.name.value,
      company: form.elements.company.value,
      inn: form.elements.inn.value,
      phone: form.elements.phone.value,
      email: form.elements.email.value,
      message: form.elements.message.value,
      terms: form.elements.terms.checked ? 1 : 0,
      website: form.elements.website.value
    };
    fetch(InkMasterLeads.url, {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify(data)
    }).then(function (response) {
      return response.json().then(function (result) {
        if (!response.ok) throw new Error(result.message || 'Не удалось отправить заявку');
        return result;
      });
    }).then(function (result) {
      status.className = 'ink-lead-status is-success';
      status.textContent = result.message;
      form.reset();
    }).catch(function (error) {
      status.className = 'ink-lead-status is-error';
      status.textContent = error.message;
    }).finally(function () {
      button.disabled = false;
    });
  });
  }

  var businessCompany = document.getElementById('business-company');
  if (businessCompany) {
    var businessSuggestions = document.getElementById('business-org-suggestions');
    var businessDebounce = null;
    var businessRequest = 0;
    businessCompany.addEventListener('input', function () {
      var query = businessCompany.value.trim();
      clearTimeout(businessDebounce);
      if (query.length < 3) {
        businessSuggestions.hidden = true;
        return;
      }
      businessDebounce = setTimeout(function () {
        var current = ++businessRequest;
        businessSuggestions.innerHTML = '<div class="ink-org-message">Ищем организации в ЕГРЮЛ…</div>';
        businessSuggestions.hidden = false;
        fetch(InkMasterLeads.orgUrl + '?query=' + encodeURIComponent(query) + '&nonce=' + encodeURIComponent(InkMasterLeads.orgNonce))
          .then(function (response) { return response.json(); })
          .then(function (data) {
            if (current !== businessRequest) return;
            businessSuggestions.innerHTML = '';
            if (!data.items || !data.items.length) {
              businessSuggestions.innerHTML = '<div class="ink-org-message">Ничего не найдено. Заполните реквизиты вручную.</div>';
              return;
            }
            data.items.forEach(function (item) {
              var option = document.createElement('button');
              option.type = 'button';
              option.className = 'ink-org-option';
              var title = document.createElement('strong');
              title.textContent = item.name;
              var meta = document.createElement('span');
              meta.textContent = 'ИНН ' + item.inn + (item.region ? ' · ' + item.region : '');
              option.appendChild(title);
              option.appendChild(meta);
              option.addEventListener('click', function () {
                businessCompany.value = item.name;
                form.elements.inn.value = item.inn;
                businessSuggestions.hidden = true;
              });
              businessSuggestions.appendChild(option);
            });
          });
      }, 350);
    });
    document.addEventListener('click', function (event) {
      if (!event.target.closest('.ink-org-search')) businessSuggestions.hidden = true;
    });
  }

  var contactForm = document.getElementById('ink-contact-message-form');
  if (contactForm) {
    var companyBlock = contactForm.querySelector('.ink-contact-company');
    var companyInput = companyBlock.querySelector('input[name="company"]');
    var suggestions = document.getElementById('contact-org-suggestions');
    var requestNumber = 0;
    var debounce = null;

    contactForm.querySelectorAll('input[name="account_type"]').forEach(function (radio) {
      radio.addEventListener('change', function () {
        var legal = contactForm.querySelector('input[name="account_type"]:checked').value === 'legal';
        companyBlock.hidden = !legal;
        companyInput.required = legal;
        if (!legal) {
          companyInput.value = '';
          suggestions.hidden = true;
        }
      });
    });

    companyInput.addEventListener('input', function () {
      var query = companyInput.value.trim();
      clearTimeout(debounce);
      if (query.length < 3) {
        suggestions.hidden = true;
        return;
      }
      debounce = setTimeout(function () {
        var current = ++requestNumber;
        suggestions.innerHTML = '<div class="ink-org-message">Ищем организации в ЕГРЮЛ…</div>';
        suggestions.hidden = false;
        fetch(InkMasterLeads.orgUrl + '?query=' + encodeURIComponent(query) + '&nonce=' + encodeURIComponent(InkMasterLeads.orgNonce))
          .then(function (response) { return response.json(); })
          .then(function (data) {
            if (current !== requestNumber) return;
            suggestions.innerHTML = '';
            if (!data.items || !data.items.length) {
              suggestions.innerHTML = '<div class="ink-org-message">Ничего не найдено. Заполните реквизиты вручную.</div>';
              return;
            }
            data.items.forEach(function (item) {
              var option = document.createElement('button');
              option.type = 'button';
              option.className = 'ink-org-option';
              var title = document.createElement('strong');
              title.textContent = item.name;
              var meta = document.createElement('span');
              meta.textContent = 'ИНН ' + item.inn + (item.region ? ' · ' + item.region : '');
              option.appendChild(title);
              option.appendChild(meta);
              option.addEventListener('click', function () {
                companyInput.value = item.name;
                contactForm.elements.inn.value = item.inn;
                contactForm.elements.kpp.value = item.kpp;
                contactForm.elements.ogrn.value = item.ogrn;
                contactForm.elements.legal_address.value = item.address;
                suggestions.hidden = true;
              });
              suggestions.appendChild(option);
            });
          })
          .catch(function () {
            suggestions.innerHTML = '<div class="ink-org-message">Сервис ЕГРЮЛ временно недоступен. Заполните реквизиты вручную.</div>';
          });
      }, 350);
    });

    document.addEventListener('click', function (event) {
      if (!event.target.closest('.ink-contact-company')) suggestions.hidden = true;
    });

    contactForm.addEventListener('submit', function (event) {
      event.preventDefault();
      var status = contactForm.querySelector('.ink-lead-status');
      if (!contactForm.elements.terms.checked) {
        status.className = 'ink-lead-status is-error';
        status.textContent = 'Подтвердите согласие на обработку персональных данных и принятие Пользовательского соглашения.';
        contactForm.elements.terms.focus();
        return;
      }
      var button = contactForm.querySelector('.ink-lead-submit');
      button.disabled = true;
      status.className = 'ink-lead-status';
      status.textContent = 'Отправляем сообщение…';
      var data = {nonce: InkMasterLeads.contactNonce, website: contactForm.elements.website.value};
      ['subject', 'account_type', 'name', 'phone', 'email', 'company', 'inn', 'kpp', 'ogrn', 'legal_address', 'message'].forEach(function (name) {
        if (name === 'account_type') {
          data[name] = contactForm.querySelector('input[name="account_type"]:checked').value;
        } else {
          data[name] = contactForm.elements[name].value;
        }
      });
      data.terms = 1;
      fetch(InkMasterLeads.contactUrl, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
      }).then(function (response) {
        return response.json().then(function (result) {
          if (!response.ok) throw new Error(result.message || 'Не удалось отправить сообщение');
          return result;
        });
      }).then(function (result) {
        status.className = 'ink-lead-status is-success';
        status.textContent = result.message;
        contactForm.reset();
        companyBlock.hidden = true;
        companyInput.required = false;
      }).catch(function (error) {
        status.className = 'ink-lead-status is-error';
        status.textContent = error.message;
      }).finally(function () {
        button.disabled = false;
      });
    });
  }
});
