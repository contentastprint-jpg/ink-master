document.addEventListener('DOMContentLoaded', function () {
  // Мобильное меню: простой сворачиватель при узком экране
  var nav = document.querySelector('.main-nav ul');
  if (nav && window.innerWidth < 860) {
    nav.style.paddingBottom = '6px';
  }

  // Подсказка в поиске главной: примеры запросов
  var heroInput = document.querySelector('.hero-search input');
  if (heroInput) {
    var hints = ['HP LaserJet Pro M404', 'Canon 725', 'Kyocera TK-1200', 'заправка картриджа'];
    var i = 0;
    setInterval(function () {
      if (document.activeElement !== heroInput && !heroInput.value) {
        heroInput.placeholder = 'Например: ' + hints[i % hints.length];
        i++;
      }
    }, 3000);
  }
});
