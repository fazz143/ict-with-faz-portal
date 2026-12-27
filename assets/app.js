(function () {
  'use strict';

  // Mobile menu
  var toggle = document.getElementById('nav-toggle');
  var nav = document.getElementById('main-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    });
  }

  // Keep the selected tab visible on small screens
  var activeTab = document.querySelector('.tabs a.active');
  if (activeTab && activeTab.parentElement.scrollWidth > activeTab.parentElement.clientWidth) {
    activeTab.parentElement.scrollLeft = activeTab.offsetLeft - 16;
  }

  // Ask before destructive actions
  document.addEventListener('click', function (ev) {
    var el = ev.target.closest('[data-confirm]');
    if (el && !window.confirm(el.getAttribute('data-confirm'))) {
      ev.preventDefault();
    }
  });

  // Copy a join code
  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var text = btn.getAttribute('data-copy');
      var done = function () {
        var old = btn.textContent;
        btn.textContent = 'Copied';
        setTimeout(function () { btn.textContent = old; }, 1600);
      };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done);
      } else {
        var t = document.createElement('textarea');
        t.value = text; document.body.appendChild(t); t.select();
        try { document.execCommand('copy'); done(); } catch (e) {}
        document.body.removeChild(t);
      }
    });
  });

  // Fill demo login details
  document.querySelectorAll('[data-fill]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var parts = btn.getAttribute('data-fill').split('|');
      var form = document.querySelector('.auth-card form');
      if (!form) return;
      form.email.value = parts[0];
      form.password.value = parts[1];
      form.querySelector('button[type=submit]').focus();
    });
  });

  // Check the video link while the teacher types it
  var input = document.getElementById('video-url');
  var note = document.getElementById('video-check');
  if (input && note) {
    var check = function () {
      var v = input.value.trim();
      note.className = 'field-note';
      if (!v) { note.textContent = ''; return; }
      var yt = /(youtube\.com\/(watch\?.*v=|embed\/|shorts\/|live\/)|youtu\.be\/)[A-Za-z0-9_-]{11}/.test(v);
      var drive = /drive\.google\.com\/(file\/d\/[A-Za-z0-9_-]{10,}|open\?id=[A-Za-z0-9_-]{10,}|uc\?.*id=[A-Za-z0-9_-]{10,})/.test(v);
      var folder = /drive\.google\.com\/drive\/folders\//.test(v);
      if (yt) { note.textContent = '✓ YouTube link. It will play inside the site.'; note.classList.add('ok'); }
      else if (drive) { note.textContent = '✓ Google Drive link. Make sure it is shared as "Anyone with the link".'; note.classList.add('ok'); }
      else if (folder) { note.textContent = 'This is a folder link. Open the video itself in Drive and copy its link instead.'; note.classList.add('bad'); }
      else { note.textContent = 'This doesn\'t look like a YouTube or Google Drive video link.'; note.classList.add('bad'); }
    };
    input.addEventListener('input', check);
    check();
  }

  // Note file link check
  var doc = document.getElementById('doc-url');
  var docNote = document.getElementById('doc-check');
  if (doc && docNote) {
    var checkDoc = function () {
      var v = doc.value.trim();
      docNote.className = 'field-note';
      if (!v) { docNote.textContent = ''; return; }
      if (/drive\.google\.com\/drive\/folders\//.test(v)) { docNote.textContent = 'This is a folder link. Open the file itself in Drive and copy its link instead.'; docNote.classList.add('bad'); }
      else if (/(drive\.google\.com\/(file\/d\/|open\?id=)|docs\.google\.com\/(document|presentation|spreadsheets)\/d\/)/.test(v)) { docNote.textContent = '✓ Google link. Students can read it inside the site. Share it as "Anyone with the link".'; docNote.classList.add('ok'); }
      else if (/^https?:\/\//.test(v)) { docNote.textContent = 'Students will open this link in a new tab.'; docNote.classList.add('ok'); }
      else { docNote.textContent = 'Paste a full link starting with https://'; docNote.classList.add('bad'); }
    };
    doc.addEventListener('input', checkDoc);
    checkDoc();
  }

  // Timetable form: show the meeting link for online classes, the place for in-person ones
  var modes = document.querySelectorAll('[data-mode]');
  if (modes.length) {
    var applyMode = function () {
      var picked = document.querySelector('[data-mode]:checked');
      var mode = picked ? picked.value : 'online';
      document.querySelectorAll('[data-for-mode]').forEach(function (el) {
        el.hidden = el.getAttribute('data-for-mode') !== mode;
      });
    };
    modes.forEach(function (m) { m.addEventListener('change', applyMode); });
    applyMode();
  }

  // Join code input: uppercase as the student types
  document.querySelectorAll('.code-input').forEach(function (el) {
    el.addEventListener('input', function () {
      var pos = el.selectionStart;
      el.value = el.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
      try { el.setSelectionRange(pos, pos); } catch (e) {}
    });
  });
})();
