(function () {
  'use strict';
  var data = window.wptsData || { i18n: {} };

  document.querySelectorAll('.wpts--launcher').forEach(function (root) {
    var dialog = root.querySelector('dialog');
    if (!dialog || !dialog.showModal) return;
    root.hidden = false;
    root.querySelector('[data-wpts-open]').addEventListener('click', function () { dialog.showModal(); });
    root.querySelector('[data-wpts-close]').addEventListener('click', function () { dialog.close(); });
    // A click on the backdrop targets the dialog itself, outside its box.
    dialog.addEventListener('click', function (e) {
      if (e.target === dialog && e.clientY < dialog.getBoundingClientRect().top) dialog.close();
    });
  });

  function parts(card) {
    return {
      bar: card.querySelector('.wpts-card__bar'),
      editor: card.querySelector('.wpts-card__editor'),
      input: card.querySelector('.wpts-card__input'),
      name: card.querySelector('.wpts-card__name'),
      edit: card.querySelector('.wpts-card__edit'),
      save: card.querySelector('.wpts-btn--save'),
      status: card.closest('form').querySelector('.wpts-status')
    };
  }

  function toggle(card, editing) {
    var p = parts(card);
    p.bar.hidden = editing;
    p.editor.hidden = !editing;
    if (editing) {
      p.input.value = p.name.textContent;
      p.status.textContent = '';
      p.input.focus();
      p.input.select();
    } else {
      p.edit.focus();
    }
  }

  // Update every copy of this theme (inline gallery and floating drawer).
  function applyName(theme, name) {
    document.querySelectorAll('.wpts-card').forEach(function (card) {
      if (card.getAttribute('data-theme') !== theme) return;
      var p = parts(card);
      p.name.textContent = name;
      card.querySelector('.wpts-card__pick').setAttribute('aria-label', data.i18n.use.replace('%s', function () { return name; }));
      if (p.edit) p.edit.setAttribute('aria-label', data.i18n.rename.replace('%s', function () { return name; }));
    });
  }

  function save(card) {
    var p = parts(card);
    if (p.save.disabled) return;
    var theme = card.getAttribute('data-theme');
    var body = new URLSearchParams({ action: 'wpts_rename_theme', nonce: data.nonce, theme: theme, name: p.input.value });

    p.save.disabled = true;
    p.status.textContent = data.i18n.saving;

    fetch(data.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.success) throw new Error(res.data && res.data.message);
        applyName(theme, res.data.name);
        toggle(card, false);
        p.status.textContent = data.i18n.saved;
      })
      .catch(function (err) {
        p.status.textContent = (err instanceof SyntaxError || err instanceof TypeError || !err.message) ? data.i18n.failed : err.message;
      })
      .then(function () { p.save.disabled = false; });
  }

  document.addEventListener('click', function (e) {
    var button = e.target.closest('.wpts-card__edit, .wpts-btn--save, .wpts-btn--cancel');
    if (!button) return;
    var card = button.closest('.wpts-card');
    if (button.classList.contains('wpts-btn--save')) save(card);
    else toggle(card, button.classList.contains('wpts-card__edit'));
  });

  document.addEventListener('keydown', function (e) {
    if (!e.target.classList || !e.target.classList.contains('wpts-card__input')) return;
    if (e.key !== 'Enter' && e.key !== 'Escape') return;
    e.preventDefault(); // Don't submit the switch form or close the drawer.
    e.stopPropagation();
    if (e.isComposing) return;
    var card = e.target.closest('.wpts-card');
    if (e.key === 'Enter') save(card);
    else toggle(card, false);
  });

  document.addEventListener('submit', function (e) {
    if (!e.target.classList.contains('wpts-form') || !e.submitter) return;
    var box = e.submitter.getBoundingClientRect();
    var wipe = document.createElement('div');
    wipe.className = 'wpts-wipe';
    wipe.style.setProperty('--x', box.left + box.width / 2 + 'px');
    wipe.style.setProperty('--y', box.top + box.height / 2 + 'px');
    // Inside an open modal dialog it must be a child of the dialog to be visible.
    (e.target.closest('dialog') || document.body).appendChild(wipe);
  });

  // Back/forward cache would otherwise restore the page with the overlay on it.
  window.addEventListener('pageshow', function () {
    document.querySelectorAll('.wpts-wipe').forEach(function (el) { el.remove(); });
  });
})();
