(function () {
  document.addEventListener('DOMContentLoaded', function () {
    var confirmEl = document.getElementById('tvConfirmModal');
    var confirmModal = (confirmEl && window.bootstrap) ? new window.bootstrap.Modal(confirmEl) : null;
    var pendingForm = null;
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        if (form.dataset.confirmed === '1') return;
        event.preventDefault();
        pendingForm = form;
        var message = document.getElementById('tvConfirmMessage');
        if (message) message.textContent = form.dataset.confirm || 'Tem certeza?';
        if (confirmModal) confirmModal.show();
        else pendingForm = null;
      });
    });
    if (confirmEl) confirmEl.addEventListener('hidden.bs.modal', function () { pendingForm = null; });
    var ok = document.getElementById('tvConfirmOk');
    if (ok) ok.addEventListener('click', function () {
      if (!pendingForm) return;
      pendingForm.dataset.confirmed = '1';
      if (confirmModal) confirmModal.hide();
      pendingForm.submit();
    });
    if (window.lucide) window.lucide.createIcons();
    document.querySelectorAll('[data-carousel]').forEach(function (carousel) {
      var track = carousel.querySelector('.tv-track');
      var prev = carousel.querySelector('.prev');
      var next = carousel.querySelector('.next');
      var step = function () { return Math.max(220, Math.floor(track.clientWidth * 0.8)); };
      var update = function () {
        var maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
        var scrollable = maxScroll > 1;
        carousel.classList.toggle('is-scrollable', scrollable);
        if (prev) prev.disabled = !scrollable || track.scrollLeft <= 1;
        if (next) next.disabled = !scrollable || track.scrollLeft >= maxScroll - 1;
      };
      if (prev) prev.addEventListener('click', function () { track.scrollBy({ left: -step(), behavior: 'smooth' }); });
      if (next) next.addEventListener('click', function () { track.scrollBy({ left: step(), behavior: 'smooth' }); });
      track.addEventListener('scroll', update, { passive: true });
      window.addEventListener('resize', update);
      update();
    });
  });
})();
