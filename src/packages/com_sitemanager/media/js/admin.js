/**
 * Site Manager admin
 * (C) 2026 Site Manager contributors - GNU GPL v2 or later
 */
(() => {
  'use strict';

  const options = (window.Joomla && Joomla.getOptions) ? Joomla.getOptions('com_sitemanager', {}) : {};

  document.addEventListener('DOMContentLoaded', () => {
    // Emergency stop: one confirmation
    document.querySelectorAll('.sm-stop-form').forEach((form) => {
      form.addEventListener('submit', (e) => {
        if (options.confirmStop && !window.confirm(options.confirmStop)) {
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
        board.querySelectorAll('tr[data-critical="1"]').forEach((row) => {
          const checked = row.querySelector('input[type=radio]:checked');
          const mode = checked ? parseInt(checked.value, 10) : 0;
          if (mode > parseInt(row.dataset.initial, 10) || (mode > 0 && widened(row))) {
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
      update();
    }
  });
})();
