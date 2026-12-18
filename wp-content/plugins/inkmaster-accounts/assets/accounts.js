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
});
