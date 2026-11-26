// StudyQuest - interações de front-end
// (as regras de negócio, validações e cálculos ficam SEMPRE no servidor)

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
  document.querySelectorAll('.tab-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = btn.getAttribute('data-tab');
      document.querySelectorAll('.tab-btn').forEach(function (b) { b.classList.remove('active'); });
      document.querySelectorAll('.tab-panel').forEach(function (p) { p.classList.remove('active'); });
      btn.classList.add('active');
      document.getElementById(target).classList.add('active');
    });
  });

  // ---- Filtro de atividades por matéria (visual, no navegador) ----
  var chips = document.querySelectorAll('.chip[data-filter]');
  var activityCards = document.querySelectorAll('.activity-card');
  chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      chips.forEach(function (c) { c.classList.remove('active'); });
      chip.classList.add('active');
      var filter = chip.getAttribute('data-filter');
      activityCards.forEach(function (card) {
        card.style.display = (filter === 'todas' || card.getAttribute('data-materia') === filter) ? '' : 'none';
      });
    });
  });

  // ---- Confirmação antes de ações destrutivas (data-confirm) ----
  document.addEventListener('submit', function (e) {
    var msg = (e.submitter && e.submitter.getAttribute('data-confirm')) || e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) {
      e.preventDefault();
    }
  });

  // ---- Atividade: contador de respondidas + salvamento automático ----
  var formAtiv = document.getElementById('form-atividade');
  if (formAtiv) {
    var statusEl = document.getElementById('save-status');
    var countEl = document.getElementById('quiz-count');
    var barEl = document.getElementById('quiz-progress');
    var blocos = formAtiv.querySelectorAll('.quiz-question');
    var timer = null;

    function atualizarContagem() {
      var feitas = 0;
      blocos.forEach(function (b) {
        var radio = b.querySelector('input[type="radio"]:checked');
        var texto = b.querySelector('input[type="text"]');
        if (radio || (texto && texto.value.trim() !== '')) feitas++;
      });
      if (countEl) countEl.textContent = feitas;
      if (barEl && blocos.length) barEl.style.width = Math.floor(feitas * 100 / blocos.length) + '%';
    }

    function salvarAuto() {
      var fd = new FormData(formAtiv);
      fd.set('acao', 'salvar');
      if (statusEl) statusEl.textContent = 'Salvando…';
      fetch(formAtiv.getAttribute('action'), {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'fetch' }
      }).then(function (r) { return r.json(); })
        .then(function () { if (statusEl) statusEl.textContent = 'Progresso salvo ✓'; })
        .catch(function () { if (statusEl) statusEl.textContent = 'Não foi possível salvar automaticamente. Use o botão "Salvar progresso".'; });
    }

    formAtiv.addEventListener('input', function () {
      atualizarContagem();
      clearTimeout(timer);
      timer = setTimeout(salvarAuto, 900);
    });
    formAtiv.addEventListener('change', function () {
      atualizarContagem();
      clearTimeout(timer);
      timer = setTimeout(salvarAuto, 400);
    });
    atualizarContagem();
  }

  // ---- Admin: construtor de questões ----
  var container = document.getElementById('q-container');
  if (container) {
    var tplQ = document.getElementById('tpl-questao');
    var tplA = document.getElementById('tpl-alternativa');
    var seq = 0;

    function novoId() { seq++; return 'n' + Date.now().toString(36) + seq; }

    function renumerar() {
      container.querySelectorAll('.q-block').forEach(function (b, i) {
        b.querySelector('.q-num').textContent = i + 1;
      });
    }

    function alternarTipo(block) {
      var tipo = block.querySelector('.q-tipo').value;
      block.querySelector('.q-multipla').style.display = (tipo === 'multipla') ? '' : 'none';
      block.querySelector('.q-texto').style.display = (tipo === 'texto') ? '' : 'none';
    }

    function elementoDe(html) {
      var wrap = document.createElement('div');
      wrap.innerHTML = html.trim();
      return wrap.firstElementChild;
    }

    function addAlt(block) {
      var html = tplA.innerHTML.replace(/__Q__/g, block.getAttribute('data-key')).replace(/__A__/g, novoId());
      block.querySelector('.alt-list').appendChild(elementoDe(html));
    }

    function addQuestao() {
      var chave = novoId();
      var block = elementoDe(tplQ.innerHTML.replace(/__Q__/g, chave));
      container.appendChild(block);
      addAlt(block);
      addAlt(block);
      alternarTipo(block);
      renumerar();
    }

    container.addEventListener('click', function (e) {
      var alvo = e.target.closest('[data-acao]');
      if (!alvo) return;
      var acao = alvo.getAttribute('data-acao');
      var block = alvo.closest('.q-block');
      if (acao === 'add-alt' && block) {
        if (block.querySelectorAll('.alt-row').length < 6) addAlt(block);
      } else if (acao === 'rem-alt' && block) {
        if (block.querySelectorAll('.alt-row').length > 2) alvo.closest('.alt-row').remove();
      } else if (acao === 'rem-questao' && block) {
        block.remove();
        renumerar();
      }
    });

    container.addEventListener('change', function (e) {
      if (e.target.classList.contains('q-tipo')) alternarTipo(e.target.closest('.q-block'));
    });

    document.getElementById('btn-add-questao').addEventListener('click', addQuestao);
    container.querySelectorAll('.q-block').forEach(alternarTipo);
    renumerar();
  }

});
