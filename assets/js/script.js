// StudyQuest - interações de front-end (tudo simulado, sem back-end real)

document.addEventListener('DOMContentLoaded', function () {

  // ---- Menu lateral (mobile) ----
  var hamburger = document.querySelector('.hamburger');
  var sidebar = document.querySelector('.sidebar');
  var overlay = document.querySelector('.sidebar-overlay');

  function closeSidebar() {
    if (sidebar) sidebar.classList.remove('open');
    if (overlay) overlay.classList.remove('open');
  }

  if (hamburger && sidebar && overlay) {
    hamburger.addEventListener('click', function () {
      sidebar.classList.toggle('open');
      overlay.classList.toggle('open');
    });
    overlay.addEventListener('click', closeSidebar);
  }

  // ---- Tabs Login / Cadastro ----
  var tabButtons = document.querySelectorAll('.tab-btn');
  tabButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = btn.getAttribute('data-tab');

      document.querySelectorAll('.tab-btn').forEach(function (b) { b.classList.remove('active'); });
      document.querySelectorAll('.tab-panel').forEach(function (p) { p.classList.remove('active'); });

      btn.classList.add('active');
      document.getElementById(target).classList.add('active');
    });
  });

  // ---- Filtro de atividades (apenas visual, client-side) ----
  var chips = document.querySelectorAll('.chip[data-filter]');
  var activityCards = document.querySelectorAll('.activity-card');
  chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      chips.forEach(function (c) { c.classList.remove('active'); });
      chip.classList.add('active');
      var filter = chip.getAttribute('data-filter');

      activityCards.forEach(function (card) {
        if (filter === 'todas' || card.getAttribute('data-materia') === filter) {
          card.style.display = '';
        } else {
          card.style.display = 'none';
        }
      });
    });
  });

  // ---- Simulação de erro de login (apenas visual) ----
  var loginForm = document.getElementById('form-login');
  if (loginForm) {
    loginForm.addEventListener('submit', function (e) {
      var email = document.getElementById('login-email');
      var senha = document.getElementById('login-senha');
      var emailField = email.closest('.field');
      var senhaField = senha.closest('.field');

      emailField.classList.remove('has-error');
      senhaField.classList.remove('has-error');

      // Simulação simples: campo vazio "erra" visualmente.
      // O fluxo principal (clicar em Entrar) segue para o Dashboard normalmente.
      if (email.value.trim() === '' ) {
        e.preventDefault();
        emailField.classList.add('has-error');
      }
      if (senha.value.trim() === '') {
        e.preventDefault();
        senhaField.classList.add('has-error');
      }
    });
  }

});
