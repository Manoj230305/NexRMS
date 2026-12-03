/* ==========================================================================
   RentNest User Portal - UI Enhancements (Navbar, Toggles, Selects, Gallery)
   ========================================================================== */
(function (window, document) {
  'use strict';

  function escapeHtml(text) {
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(text ?? '').replace(/[&<>"']/g, function (m) {
      return map[m];
    });
  }

  function showToast(message, type) {
    let container = document.getElementById('toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    toast.className = 'toast ' + (type === 'success' ? 'toast-success' : '');
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(function () {
      toast.remove();
    }, 3500);
  }

  function initMobileNav() {
    const header = document.getElementById('site-header');
    const menuBtn = document.getElementById('mobile-menu-toggle');
    if (!header || !menuBtn) return;

    menuBtn.addEventListener('click', function () {
      const isOpen = header.classList.toggle('nav-open');
      menuBtn.setAttribute('aria-expanded', String(isOpen));
    });

    header.querySelectorAll('.nav-link').forEach(function (link) {
      link.addEventListener('click', function () {
        header.classList.remove('nav-open');
        menuBtn.setAttribute('aria-expanded', 'false');
      });
    });
  }

  function initPasswordToggles() {
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const targetId = btn.getAttribute('data-toggle-password');
        const input = document.getElementById(targetId);
        if (!input) return;
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        btn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
      });
    });
  }

  function closeAllCustomSelects(exceptWrapper) {
    document.querySelectorAll('.custom-select.is-open').forEach(function (wrapper) {
      if (wrapper === exceptWrapper) return;
      wrapper.classList.remove('is-open');
      const trigger = wrapper.querySelector('.custom-select-trigger');
      if (trigger) trigger.setAttribute('aria-expanded', 'false');
      const searchField = wrapper.closest('.search-field');
      if (searchField) searchField.classList.remove('is-dropdown-open');
    });
  }

  function syncCustomSelect(selectEl) {
    const wrapper = selectEl._customSelectWrapper;
    if (!wrapper) return;
    const selectedOption = selectEl.options[selectEl.selectedIndex] || selectEl.options[0];
    const labelEl = wrapper.querySelector('.custom-select-label');
    if (labelEl && selectedOption) {
      labelEl.textContent = selectedOption.textContent;
    }
    wrapper.querySelectorAll('.custom-select-option').forEach(function (optBtn) {
      const isSelected = optBtn.getAttribute('data-value') === selectEl.value;
      optBtn.classList.toggle('is-selected', isSelected);
      optBtn.setAttribute('aria-selected', String(isSelected));
    });
  }

  function initCustomSelects() {
    const selects = document.querySelectorAll('select:not(.custom-select-native)');
    if (!selects.length) return;

    selects.forEach(function (selectEl) {
      selectEl.classList.add('custom-select-native');
      selectEl.setAttribute('tabindex', '-1');

      const wrapper = document.createElement('div');
      wrapper.className = 'custom-select';
      if (selectEl.classList.contains('sort-select')) {
        wrapper.classList.add('variant-sort');
      } else if (selectEl.classList.contains('form-control')) {
        wrapper.classList.add('variant-form');
      }

      const selectedOption = selectEl.options[selectEl.selectedIndex] || selectEl.options[0];

      const trigger = document.createElement('button');
      trigger.type = 'button';
      trigger.className = 'custom-select-trigger';
      trigger.setAttribute('aria-haspopup', 'listbox');
      trigger.setAttribute('aria-expanded', 'false');
      if (selectEl.getAttribute('aria-label')) {
        trigger.setAttribute('aria-label', selectEl.getAttribute('aria-label'));
      }
      trigger.innerHTML =
        '<span class="custom-select-label">' +
        (selectedOption ? escapeHtml(selectedOption.textContent) : '') +
        '</span>' +
        '<svg class="custom-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>';

      const menu = document.createElement('div');
      menu.className = 'custom-select-menu';
      menu.setAttribute('role', 'listbox');

      Array.prototype.forEach.call(selectEl.options, function (option) {
        const optBtn = document.createElement('button');
        optBtn.type = 'button';
        optBtn.className = 'custom-select-option' + (option.value === selectEl.value ? ' is-selected' : '');
        optBtn.setAttribute('role', 'option');
        optBtn.setAttribute('data-value', option.value);
        optBtn.setAttribute('aria-selected', String(option.value === selectEl.value));
        optBtn.innerHTML =
          '<span>' + escapeHtml(option.textContent) + '</span>' +
          '<svg class="custom-select-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';

        optBtn.addEventListener('click', function () {
          const changed = selectEl.value !== option.value;
          selectEl.value = option.value;
          syncCustomSelect(selectEl);
          closeAllCustomSelects();
          trigger.focus();
          if (changed) {
            selectEl.dispatchEvent(new Event('change', { bubbles: true }));
          }
        });

        menu.appendChild(optBtn);
      });

      trigger.addEventListener('click', function (e) {
        e.stopPropagation();
        const willOpen = !wrapper.classList.contains('is-open');
        closeAllCustomSelects(wrapper);
        wrapper.classList.toggle('is-open', willOpen);
        trigger.setAttribute('aria-expanded', String(willOpen));
        const searchField = wrapper.closest('.search-field');
        if (searchField) searchField.classList.toggle('is-dropdown-open', willOpen);
      });

      selectEl.addEventListener('change', function () {
        syncCustomSelect(selectEl);
      });

      wrapper.appendChild(trigger);
      wrapper.appendChild(menu);
      selectEl.parentNode.insertBefore(wrapper, selectEl.nextSibling);
      selectEl._customSelectWrapper = wrapper;
    });

    if (!document._rentnestSelectOutsideBound) {
      document.addEventListener('click', function (e) {
        if (!e.target.closest('.custom-select')) {
          closeAllCustomSelects();
        }
      });
      document._rentnestSelectOutsideBound = true;
    }
  }

  function initAutoDismissToasts() {
    document.querySelectorAll('#toast-container .toast').forEach(function (t) {
      setTimeout(function () {
        t.remove();
      }, 3600);
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initMobileNav();
    initPasswordToggles();
    initCustomSelects();
    initAutoDismissToasts();
  });

  window.RentNestUserUI = {
    showToast: showToast,
    escapeHtml: escapeHtml
  };
})(window, document);
