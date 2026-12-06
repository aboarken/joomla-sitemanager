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

    // Buttons that act on several things at once ask first
    document.querySelectorAll('[data-sm-confirm]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        if (!window.confirm(btn.dataset.smConfirm || '')) {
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

    // Switchboard: ask for the password when a Critical feature is raised
    const box = document.getElementById('sm-password-box');
    const board = document.querySelector('.sm-switchboard');

    if (box && board) {
      const update = () => {
        let raised = false;
        board.querySelectorAll('tr[data-critical="1"]').forEach((row) => {
          const checked = row.querySelector('input[type=radio]:checked');
          if (checked && parseInt(checked.value, 10) > parseInt(row.dataset.initial, 10)) {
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
