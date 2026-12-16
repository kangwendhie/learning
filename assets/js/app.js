/* EduNusa LMS — interaksi antarmuka */
(function () {
  'use strict';
  var doc = document;
  var $ = function (s, c) { return (c || doc).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || doc).querySelectorAll(s)); };

  /* ---------- Tema gelap/terang ---------- */
  function setTheme(t) {
    doc.documentElement.setAttribute('data-theme', t);
    try { localStorage.setItem('theme', t); } catch (e) {}
    $$('[data-theme-icon]').forEach(function (el) { el.hidden = el.getAttribute('data-theme-icon') !== t; });
  }
  $$('[data-toggle-theme]').forEach(function (b) {
    b.addEventListener('click', function () {
      setTheme(doc.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
    });
  });
  setTheme(doc.documentElement.getAttribute('data-theme') || 'light');

  /* ---------- Sidebar mobile ---------- */
  $$('[data-toggle-sidebar]').forEach(function (b) {
    b.addEventListener('click', function () { doc.body.classList.toggle('sidebar-open'); });
  });

  /* ---------- Topbar bayangan saat scroll ---------- */
  var topbar = $('.topbar');
  if (topbar) {
    var onScroll = function () { topbar.classList.toggle('scrolled', window.scrollY > 4); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* ---------- Dropdown ---------- */
  doc.addEventListener('click', function (e) {
    var trigger = e.target.closest('[data-dropdown]');
    $$('.dropdown.open').forEach(function (d) {
      if (!trigger || d !== trigger.closest('.dropdown')) d.classList.remove('open');
    });
    if (trigger) {
      e.preventDefault();
      trigger.closest('.dropdown').classList.toggle('open');
    } else if (!e.target.closest('.dropdown-menu')) {
      $$('.dropdown.open').forEach(function (d) { d.classList.remove('open'); });
    }
  });
  doc.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      $$('.dropdown.open').forEach(function (d) { d.classList.remove('open'); });
      doc.body.classList.remove('sidebar-open');
    }
  });

  /* ---------- Modal ---------- */
  doc.addEventListener('click', function (e) {
    var open = e.target.closest('[data-modal]');
    if (open) {
      e.preventDefault();
      var m = doc.getElementById(open.getAttribute('data-modal'));
      if (m && m.showModal) {
        // isi otomatis field dari data-fill-*
        Object.keys(open.dataset).forEach(function (k) {
          if (k.indexOf('fill') === 0 && k.length > 4) {
            var name = k.substring(4).replace(/^./, function (c) { return c.toLowerCase(); });
            var field = m.querySelector('[name="' + name + '"]');
            if (field) field.value = open.dataset[k];
          }
        });
        if (open.dataset.action) { var f = m.querySelector('form'); if (f) f.action = open.dataset.action; }
        m.showModal();
        var first = m.querySelector('input:not([type=hidden]):not([readonly]),textarea,select');
        if (first) setTimeout(function () { first.focus(); }, 50);
      }
    }
    var close = e.target.closest('[data-close]');
    if (close) { var d = close.closest('dialog'); if (d) d.close(); }
    if (e.target.tagName === 'DIALOG') {
      var r = e.target.getBoundingClientRect();
      if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) e.target.close();
    }
  });

  /* ---------- Konfirmasi ---------- */
  doc.addEventListener('submit', function (e) {
    var f = e.target;
    var msg = f.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { e.preventDefault(); return; }
    // cegah submit ganda
    var btn = f.querySelector('[type=submit]:not([data-no-lock])');
    if (btn && !f.hasAttribute('data-no-lock')) {
      setTimeout(function () { btn.disabled = true; btn.classList.add('disabled'); }, 10);
      setTimeout(function () { btn.disabled = false; btn.classList.remove('disabled'); }, 8000);
    }
  }, true);

  /* ---------- Toast ---------- */
  function hideToast(t) { t.classList.add('hide'); setTimeout(function () { t.remove(); }, 300); }
  $$('.toast').forEach(function (t, i) {
    var btn = t.querySelector('button');
    if (btn) btn.addEventListener('click', function () { hideToast(t); });
    setTimeout(function () { if (t.isConnected) hideToast(t); }, 5000 + i * 600);
  });

  /* ---------- Salin teks ---------- */
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var text = b.getAttribute('data-copy');
      var done = function () {
        var old = b.innerHTML; b.innerHTML = 'Tersalin!';
        setTimeout(function () { b.innerHTML = old; }, 1400);
      };
      if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(text).then(done);
      else { var ta = doc.createElement('textarea'); ta.value = text; doc.body.appendChild(ta); ta.select(); try { doc.execCommand('copy'); } catch (e) {} ta.remove(); done(); }
    });
  });

  /* ---------- Tampilkan/sembunyikan password ---------- */
  $$('[data-toggle-pass]').forEach(function (b) {
    b.addEventListener('click', function () {
      var input = b.parentNode.querySelector('input');
      input.type = input.type === 'password' ? 'text' : 'password';
      b.classList.toggle('on');
    });
  });

  /* ---------- Dropzone file ---------- */
  $$('.dropzone').forEach(function (z) {
    var input = z.querySelector('input[type=file]');
    var label = z.querySelector('.file-name');
    if (!input) return;
    input.addEventListener('change', function () {
      if (label) label.textContent = input.files.length ? input.files[0].name + ' (' + Math.round(input.files[0].size / 1024) + ' KB)' : '';
    });
    ['dragenter', 'dragover'].forEach(function (ev) { z.addEventListener(ev, function () { z.classList.add('drag'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { z.addEventListener(ev, function () { z.classList.remove('drag'); }); });
  });

  /* ---------- Modul collapse ---------- */
  $$('[data-collapse]').forEach(function (h) {
    h.addEventListener('click', function (e) {
      if (e.target.closest('a,button,form')) return;
      h.closest('.module').classList.toggle('collapsed');
    });
  });

  /* ---------- Tipe materi: tampilkan field yang relevan ---------- */
  var typeSel = $('[data-lesson-type]');
  if (typeSel) {
    var syncType = function () {
      var v = (typeSel.querySelector('input:checked') || {}).value || typeSel.value;
      $$('[data-show-for]').forEach(function (el) {
        el.hidden = el.getAttribute('data-show-for').split(',').indexOf(v) === -1;
      });
    };
    typeSel.addEventListener('change', syncType);
    syncType();
  }

  /* ---------- Editor teks kaya ---------- */
  $$('[data-editor]').forEach(function (wrap) {
    var area = wrap.querySelector('.editor-content');
    var input = wrap.querySelector('textarea');
    area.innerHTML = input.value;
    var sync = function () { input.value = area.innerHTML.trim() === '<br>' ? '' : area.innerHTML; };
    area.addEventListener('input', sync);
    area.addEventListener('blur', sync);
    var form = wrap.closest('form');
    if (form) form.addEventListener('submit', sync);
    wrap.querySelectorAll('[data-cmd]').forEach(function (b) {
      b.addEventListener('mousedown', function (e) { e.preventDefault(); });
      b.addEventListener('click', function (e) {
        e.preventDefault();
        var cmd = b.getAttribute('data-cmd');
        var val = b.getAttribute('data-val') || null;
        area.focus();
        if (cmd === 'createLink') {
          val = window.prompt('Masukkan URL tautan:', 'https://');
          if (!val) return;
        } else if (cmd === 'insertImage') {
          val = window.prompt('Masukkan URL gambar:', 'https://');
          if (!val) return;
        } else if (cmd === 'embed') {
          var u = window.prompt('Tempel URL YouTube / Vimeo / Google Slides:');
          if (!u) return;
          var m = u.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
          var src = null;
          if (m) src = 'https://www.youtube-nocookie.com/embed/' + m[1];
          else if ((m = u.match(/vimeo\.com\/(?:video\/)?(\d+)/))) src = 'https://player.vimeo.com/video/' + m[1];
          else if (/^https:\/\/docs\.google\.com\//.test(u)) src = u.replace(/\/(edit|pub)(\?.*)?$/, '/embed');
          if (!src) { window.alert('URL tidak dikenali.'); return; }
          doc.execCommand('insertHTML', false, '<p><iframe src="' + src + '" allowfullscreen></iframe></p><p><br></p>');
          sync(); return;
        }
        doc.execCommand(cmd, false, val);
        sync();
      });
    });
  });

  /* ---------- Editor opsi soal ---------- */
  $$('[data-options-editor]').forEach(function (box) {
    var list = box.querySelector('[data-options-list]');
    var add = box.querySelector('[data-add-option]');
    var letters = 'ABCDEFGH';
    var relabel = function () {
      $$('.option-editor', list).forEach(function (row, i) {
        row.querySelector('.letter').textContent = letters[i];
        row.querySelector('input[type=radio]').value = i;
      });
      add.hidden = list.children.length >= 8;
    };
    add.addEventListener('click', function () {
      var row = list.lastElementChild.cloneNode(true);
      row.querySelector('input[type=text]').value = '';
      row.querySelector('input[type=radio]').checked = false;
      list.appendChild(row);
      relabel();
      row.querySelector('input[type=text]').focus();
    });
    list.addEventListener('click', function (e) {
      var rm = e.target.closest('[data-remove-option]');
      if (rm && list.children.length > 2) { rm.closest('.option-editor').remove(); relabel(); }
    });
    relabel();
  });

  /* ---------- Kuis: timer & navigasi soal ---------- */
  var quiz = $('[data-quiz-form]');
  if (quiz) {
    var timerEl = $('[data-timer]');
    var submitted = false;
    quiz.addEventListener('submit', function (e) { if (!e.defaultPrevented) submitted = true; });
    if (timerEl) {
      var deadline = Date.now() + parseInt(timerEl.getAttribute('data-timer'), 10) * 1000;
      var box = timerEl.closest('.quiz-timer');
      var tick = function () {
        var left = Math.max(0, Math.round((deadline - Date.now()) / 1000));
        var h = Math.floor(left / 3600), m = Math.floor((left % 3600) / 60), s = left % 60;
        timerEl.textContent = (h ? h + ':' : '') + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        if (left <= 60 && box) box.classList.add('warn');
        if (left <= 0) {
          if (!submitted) { submitted = true; quiz.submit(); }
          return;
        }
        setTimeout(tick, 1000);
      };
      tick();
    }
    var updateNav = function () {
      $$('[data-question]', quiz).forEach(function (q) {
        var link = $('.q-nav a[href="#' + q.id + '"]');
        if (link) link.classList.toggle('answered', !!q.querySelector('input:checked'));
      });
      var counter = $('[data-answered]');
      if (counter) counter.textContent = $$('[data-question] input:checked', quiz).length;
    };
    quiz.addEventListener('change', updateNav);
    updateNav();
    window.addEventListener('beforeunload', function (e) {
      if (!submitted) { e.preventDefault(); e.returnValue = ''; }
    });
  }

  /* ---------- Auto-submit select ---------- */
  $$('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () { el.form.submit(); });
  });

  /* ---------- Pratinjau gambar ---------- */
  $$('[data-preview]').forEach(function (input) {
    input.addEventListener('change', function () {
      var target = doc.getElementById(input.getAttribute('data-preview'));
      if (!target || !input.files[0]) return;
      var r = new FileReader();
      r.onload = function (ev) {
        if (target.tagName === 'IMG') target.src = ev.target.result;
        else target.style.backgroundImage = 'url(' + ev.target.result + ')';
      };
      r.readAsDataURL(input.files[0]);
    });
  });

  /* ---------- Pilih semua & aksi massal ---------- */
  function syncBulk() {
    $$('[data-bulk]').forEach(function (f) {
      var n = $$('input[form="' + f.id + '"]:checked').length;
      $$('[data-bulk-btn]', f).forEach(function (b) { b.disabled = n === 0; });
      var c = $('[data-bulk-count]', f);
      if (c) c.textContent = n ? n + ' dipilih' : 'Pilih pendaftaran untuk aksi massal';
    });
  }
  doc.addEventListener('change', function (e) {
    var all = e.target.closest('[data-check-all]');
    if (all) {
      $$('input[type=checkbox][name="' + all.getAttribute('data-check-all') + '"]').forEach(function (c) { c.checked = all.checked; });
    }
    if (all || (e.target.type === 'checkbox' && e.target.getAttribute('form'))) syncBulk();
  });
  doc.addEventListener('click', function (e) {
    var b = e.target.closest('[data-confirm-bulk]');
    if (b && !window.confirm(b.getAttribute('data-confirm-bulk'))) e.preventDefault();
  });
  syncBulk();
})();
