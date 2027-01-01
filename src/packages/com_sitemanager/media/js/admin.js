/**
 * Site Manager admin
 * (C) 2026 Abo Arken - GNU GPL v2 or later
 */
(() => {
  'use strict';

  const options = (window.Joomla && Joomla.getOptions) ? Joomla.getOptions('com_sitemanager', {}) : {};

  // Copy buttons: data-sm-copy names the field or block whose text is copied
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-sm-copy]');
    if (!btn) {
      return;
    }
    const el = document.getElementById(btn.dataset.smCopy);
    if (!el) {
      return;
    }
    const text = el.value !== undefined ? el.value : el.textContent;
    const done = () => {
      const old = btn.innerHTML;
      btn.innerHTML = btn.dataset.smCopied || old;
      setTimeout(() => { btn.innerHTML = old; }, 1500);
      // Screen readers hear it from a status region; the button keeps its accessible name
      let status = document.getElementById('sm-copy-status');
      if (!status) {
        status = document.createElement('div');
        status.id = 'sm-copy-status';
        status.className = 'visually-hidden';
        status.setAttribute('role', 'status');
        document.body.appendChild(status);
      }
      status.textContent = '';
      setTimeout(() => { status.textContent = btn.dataset.smCopiedText || 'Copied'; }, 50);
    };
    const fallback = () => {
      const range = document.createRange();
      range.selectNodeContents(el);
      const sel = window.getSelection();
      sel.removeAllRanges();
      sel.addRange(range);
      if (el.select) {
        el.select();
      }
      document.execCommand('copy');
      done();
    };
    // The browser may refuse the clipboard (permissions): then copy the selected text the older way
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(done, fallback);
    } else {
      fallback();
    }
  });

  document.addEventListener('DOMContentLoaded', () => {
    // Emergency stop: one confirmation
    document.querySelectorAll('.sm-stop-form').forEach((form) => {
      form.addEventListener('submit', (e) => {
        if (options.confirmStop && !window.confirm(options.confirmStop)) {
          e.preventDefault();
        }
      });
    });

    // Forms that ask once before they are sent
    document.querySelectorAll('form[data-sm-confirm]').forEach((form) => {
      form.addEventListener('submit', (e) => {
        if (!window.confirm(form.dataset.smConfirm)) {
          e.preventDefault();
        }
      });
    });

    // Restore buttons in lists
    document.querySelectorAll('.sm-restore').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (!window.confirm(btn.dataset.confirm || '')) {
          return;
        }
        const form = document.getElementById('adminForm');
        form.elements.id.value = btn.dataset.id;
        form.elements.task.value = btn.dataset.task || 'logs.restore';
        form.submit();
      });
    });

    // Permissions: "Limited to" shows the list of folders, templates,
    // extensions or tables only when "Only the ones I choose" is selected
    document.querySelectorAll('.sm-limit').forEach((select) => {
      const items = select.parentElement.querySelector('.sm-scope-items');
      if (!items) {
        return;
      }
      const sync = () => { items.hidden = select.value !== 'some'; };
      select.addEventListener('change', sync);
      sync();
    });

    // Permissions: the approval choice matters only for Write and Modify
    document.querySelectorAll('.sm-approval-box').forEach((box) => {
      const row = box.closest('.sm-perm');
      const sync = () => {
        const checked = row.querySelector('input[type=radio]:checked');
        box.hidden = !checked || parseInt(checked.value, 10) < 2;
      };
      row.querySelectorAll('input[type=radio]').forEach((r) => r.addEventListener('change', sync));
      sync();
    });

    // Permissions: a permission that is Off shows "No access" instead of its settings;
    // "Show only what is on" hides the others
    const perms = document.querySelectorAll('.sm-perm');
    if (perms.length) {
      // Fields that are off for this administrator stay off
      document.querySelectorAll('.sm-act input').forEach((input) => { if (input.disabled && !input.closest('.sm-act').hidden) { input.dataset.locked = '1'; } });
      const form = document.getElementById('adminForm');
      const onlyOn = document.getElementById('sm-only-on');
      const modeOf = (row) => {
        const checked = row.querySelector('input[type=radio]:checked');
        return checked ? parseInt(checked.value, 10) : 0;
      };
      const refresh = () => {
        perms.forEach((row) => {
          row.classList.toggle('is-off', modeOf(row) === 0);
          // "Allowed actions" offers only what the chosen position allows: no delete actions with Write
          let above = 0;
          row.querySelectorAll('.sm-act').forEach((act) => {
            const input = act.querySelector('input');
            const hide = parseInt(act.dataset.level, 10) > Math.max(1, modeOf(row));
            if (hide && !act.hidden) {
              input.checked = false;
            }
            act.hidden = hide;
            if (!input.dataset.locked) {
              input.disabled = hide;
            }
            above += hide ? 1 : 0;
          });
          row.querySelectorAll('.sm-act-group').forEach((group) => {
            group.hidden = parseInt(group.dataset.level, 10) > Math.max(1, modeOf(row));
          });
          const note = row.querySelector('.sm-acts-above');
          if (note) {
            note.hidden = above === 0;
          }
          row.hidden = !!(onlyOn && onlyOn.checked) && modeOf(row) === 0 && parseInt(row.dataset.initial, 10) === 0;
        });
        document.querySelectorAll('.sm-perm-section').forEach((section) => {
          section.hidden = !Array.from(section.querySelectorAll('.sm-perm')).some((r) => !r.hidden);
        });
        // The counts at the top: how many permissions are Off, Read, Write and Modify
        const counts = {};
        perms.forEach((row) => { counts[modeOf(row)] = (counts[modeOf(row)] || 0) + 1; });
        document.querySelectorAll('[data-count-mode]').forEach((el) => {
          el.textContent = String(counts[el.dataset.countMode] || 0);
        });
      };
      if (form) {
        form.addEventListener('change', refresh);
        form.addEventListener('input', refresh);
      }
      if (onlyOn) {
        onlyOn.addEventListener('change', refresh);
      }
      refresh();
    }

    // Database: tick every table whose name starts with the chosen word (one extension's tables)
    document.querySelectorAll('.sm-tick-family').forEach((select) => {
      const list = select.parentElement.querySelector('.sm-scope-list');
      select.addEventListener('change', (event) => {
        const start = select.value;
        select.value = '';
        // The reset above must not look like a change of the form
        event.stopPropagation();
        if (!start || !list) {
          return;
        }
        let last = null;
        list.querySelectorAll('input[type=checkbox]').forEach((box) => {
          if (box.value === start || box.value.startsWith(start + '_')) {
            box.checked = true;
            last = box;
          }
        });
        if (last) {
          last.dispatchEvent(new Event('change', { bubbles: true }));
          last.scrollIntoView({ block: 'nearest' });
        }
      });
    });

    // A filter box above long lists
    document.querySelectorAll('.sm-scope-filter').forEach((input) => {
      const list = input.parentElement.querySelector('.sm-scope-list');
      input.addEventListener('input', () => {
        const q = input.value.trim().toLowerCase();
        list.querySelectorAll('.form-check').forEach((row) => {
          row.hidden = q !== '' && !row.textContent.toLowerCase().includes(q);
        });
      });
    });

    // Permissions: "Only the actions I tick" shows the list of actions
    document.querySelectorAll('.sm-acts').forEach((select) => {
      const items = select.parentElement.querySelector('.sm-acts-items');
      const show = () => { if (items) { items.hidden = select.value !== 'some'; } };
      select.addEventListener('change', show);
      show();
    });

    // Turning on a High or Critical permission starts at "only what I tick", never at everything
    document.querySelectorAll('.sm-perm[data-risky="1"][data-initial="0"]').forEach((row) => {
      const select = row.querySelector('.sm-limit');
      if (!select || !row.querySelector('.sm-scope-items input[type=checkbox]')) {
        return;
      }
      let touched = false;
      select.addEventListener('change', () => { touched = true; });
      row.querySelectorAll('input[type=radio]').forEach((radio) => radio.addEventListener('change', () => {
        if (!touched && parseInt(radio.value, 10) > 0 && select.value === 'all') {
          select.value = 'some';
          select.dispatchEvent(new Event('change', { bubbles: true }));
          touched = false;
        }
      }));
    });

    // Permissions: ask for the password when a Critical permission is raised
    // or, while it is on, reaches more folders, templates, extensions or tables
    const box = document.getElementById('sm-password-box');
    const board = document.querySelector('.sm-switchboard');

    if (box && board) {
      const widened = (row) => {
        const select = row.querySelector('.sm-limit');
        if (!select) {
          return false;
        }
        const wasAll = Array.from(select.options).some((o) => o.defaultSelected && o.value === 'all');
        if (select.value === 'all') {
          return !wasAll;
        }
        return !wasAll && Array.from(row.querySelectorAll('.sm-scope-list input[type=checkbox]'))
          .some((c) => c.checked && !c.defaultChecked);
      };
      const update = () => {
        let raised = false;
        board.querySelectorAll('.sm-perm[data-critical="1"]').forEach((row) => {
          const checked = row.querySelector('input[type=radio]:checked');
          const mode = checked ? parseInt(checked.value, 10) : 0;
          if (mode > parseInt(row.dataset.initial, 10) || (mode > 0 && widened(row))) {
            raised = true;
          }
          // More actions than before, or a time limit that is taken away or made longer
          if (mode > 0 && parseInt(row.dataset.initial, 10) > 0) {
            const acts = row.querySelector('.sm-acts');
            if (acts && Array.from(acts.options).some((o) => o.defaultSelected && o.value === 'some')
              && (acts.value === 'all' || Array.from(row.querySelectorAll('.sm-acts-items input[type=checkbox]')).some((c) => c.checked && !c.defaultChecked))) {
              raised = true;
            }
            const expire = row.querySelector('.sm-expire');
            if (expire && parseInt(expire.dataset.until, 10) > 0 && expire.value !== 'keep'
              && (expire.value === '0' || Date.now() / 1000 + parseInt(expire.value, 10) > parseInt(expire.dataset.until, 10))) {
              raised = true;
            }
          }
        });
        // Every item of a High or Critical permission
        board.querySelectorAll('.sm-perm[data-risky="1"]').forEach((row) => {
          const checked = row.querySelector('input[type=radio]:checked');
          const select = row.querySelector('.sm-limit');
          if (!select || !checked || parseInt(checked.value, 10) === 0 || select.value !== 'all') {
            return;
          }
          const wasAll = Array.from(select.options).some((o) => o.defaultSelected && o.value === 'all');
          if (!wasAll || parseInt(row.dataset.initial, 10) === 0) {
            raised = true;
          }
        });
        // Letting the groups under this one have its permissions again
        const own = document.getElementById('sm-own-only');
        if (own && own.defaultChecked && !own.checked && board.querySelector('.sm-perm[data-critical="1"] input[type=radio]:checked:not([value="0"])')) {
          raised = true;
        }
        // Letting a permission's changes through without approval needs it too
        board.querySelectorAll('select.sm-approval').forEach((select) => {
          const row = select.closest('.sm-perm');
          const checked = row.querySelector('input[type=radio]:checked');
          const mode = checked ? parseInt(checked.value, 10) : 0;
          const wasNone = Array.from(select.options).some((o) => o.defaultSelected && o.value === 'none');
          if (mode >= 2 && select.value === 'none' && (!wasNone || parseInt(row.dataset.initial, 10) < 2)) {
            raised = true;
          }
          // Asking for approval less often on a permission that needs the password
          const rank = { none: 0, default: 1, always: 2 };
          const before = Array.from(select.options).find((o) => o.defaultSelected);
          if (row.dataset.critical === '1' && mode >= 2 && parseInt(row.dataset.initial, 10) >= 2 && before && rank[select.value] < rank[before.value]) {
            raised = true;
          }
        });
        box.hidden = !raised;
        const pw = document.getElementById('sm-password');
        if (pw) {
          pw.required = raised;
        }
      };
      board.addEventListener('change', update);
      const ownOnly = document.getElementById('sm-own-only');
      if (ownOnly) {
        ownOnly.addEventListener('change', update);
      }
      update();
    }
  });
})();
