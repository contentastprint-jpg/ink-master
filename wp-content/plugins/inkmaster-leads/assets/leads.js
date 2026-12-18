document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('ink-business-lead-form');
  if (!form) return;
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
});
