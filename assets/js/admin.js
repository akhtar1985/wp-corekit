/**
 * WP CoreKit — Modern Admin Shell interactions.
 *
 * Tab switching with URL hash persistence, unsaved-changes indicator,
 * accordion sync, and ZidanSelect init on every .wpck-select element.
 * Zero jQuery. Progressive enhancement: without this file the form still
 * saves (the first tab is active by default and every control is native).
 */
(function () {
        'use strict';

        function ready(fn) {
                if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', fn);
                } else {
                        fn();
                }
        }

        function init() {
                var shell = document.getElementById('plugin-modern-ui');
                if (!shell) {
                        return;
                }

                shell.classList.add('wpck-js');

                initTabs(shell);
                initSaveIndicator(shell);
                initFilters(shell);
                initZidanSelect(shell);
        }

        /* --- Tab switching with URL hash persistence --- */

        function initTabs(shell) {
                var pills = Array.prototype.slice.call(shell.querySelectorAll('.wpck-nav-pill'));
                var panels = Array.prototype.slice.call(shell.querySelectorAll('.wpck-tab-panel'));
                if (!pills.length || !panels.length) {
                        return;
                }

                function activate(hash) {
                        var target = hash ? hash.replace('#', '') : 'tab-settings';
                        var found = false;

                        pills.forEach(function (pill) {
                                var isActive = pill.getAttribute('href') === '#' + target;
                                pill.classList.toggle('is-active', isActive);
                        });

                        panels.forEach(function (panel) {
                                var isActive = panel.id === target;
                                panel.classList.toggle('is-active', isActive);
                                if (isActive) {
                                        found = true;
                                }
                        });

                        if (!found && panels.length) {
                                panels[0].classList.add('is-active');
                                if (pills.length) {
                                        pills[0].classList.add('is-active');
                                }
                        }
                }

                // On load: read the hash.
                activate(window.location.hash);

                // Click a pill: switch panel + update hash.
                pills.forEach(function (pill) {
                        pill.addEventListener('click', function (e) {
                                var href = pill.getAttribute('href') || '';
                                if (href.charAt(0) !== '#') {
                                        return;
                                }
                                e.preventDefault();
                                activate(href);
                                history.replaceState(null, '', href);
                        });
                });

                // Hash change (back/forward): switch panel.
                window.addEventListener('hashchange', function () {
                        activate(window.location.hash);
                });
        }

        /* --- Unsaved-changes indicator --- */

        function initSaveIndicator(shell) {
                var form = shell.querySelector('#wpck-settings-form');
                var saveCta = shell.querySelector('.wpck-save-cta');
                var saveText = shell.querySelector('.wpck-save-text');
                var savebar = shell.querySelector('.wpck-savebar');
                var dirty = false;

                if (!form) {
                        return;
                }

                function setDirty() {
                        if (dirty) {
                                return;
                        }
                        dirty = true;
                        if (saveCta) {
                                saveCta.classList.add('is-dirty');
                                saveCta.removeAttribute('disabled');
                        }
                        if (savebar) {
                                savebar.classList.add('is-dirty');
                        }
                        if (saveText) {
                                saveText.textContent = saveText.getAttribute('data-dirty') || 'Unsaved changes';
                        }
                }

                function clearDirty() {
                        dirty = false;
                        if (saveCta) {
                                saveCta.classList.remove('is-dirty');
                        }
                        if (savebar) {
                                savebar.classList.remove('is-dirty');
                        }
                        if (saveText) {
                                saveText.textContent = saveText.getAttribute('data-saved') || 'All changes saved';
                        }
                }

                // The save CTA starts disabled and wakes on the first change.
                if (saveCta) {
                        saveCta.setAttribute('disabled', 'disabled');
                }

                form.addEventListener('change', function (e) {
                        if (e.target && form.contains(e.target)) {
                                setDirty();
                        }
                });

                form.addEventListener('input', function (e) {
                        if (e.target && e.target.matches && e.target.matches('input, select, textarea') && form.contains(e.target)) {
                                setDirty();
                        }
                });

                form.addEventListener('submit', function () {
                        if (saveText) {
                                saveText.textContent = saveText.getAttribute('data-saving') || 'Saving…';
                        }
                        // dirty stays true until the page reloads with the saved state.
                });

                // Warn before navigating away with unsaved changes.
                window.addEventListener('beforeunload', function (e) {
                        if (dirty) {
                                e.preventDefault();
                                e.returnValue = '';
                        }
                });

                // The discard button (if present) resets the form.
                var discard = shell.querySelector('.wpck-discard');
                if (discard) {
                        discard.addEventListener('click', function () {
                                form.reset();
                                syncToggles(shell);
                                clearDirty();
                        });
                }

                // Sync toggle visual state on load + after reset.
                syncToggles(shell);

                // If the page loaded with a "settings saved" notice, clear dirty.
                if (shell.querySelector('.notice.notice-success')) {
                        clearDirty();
                } else {
                        clearDirty();
                }
        }

        function syncToggles(shell) {
                shell.querySelectorAll('.wpck-toggle-input').forEach(function (input) {
                        var card = input.closest('.wpck-module-card');
                        var state = card ? card.querySelector('.wpck-toggle-state') : null;
                        if (card) {
                                card.classList.toggle('is-on', input.checked);
                        }
                        if (state) {
                                var root = shell;
                                state.textContent = input.checked
                                        ? (root.getAttribute('data-on') || 'On')
                                        : (root.getAttribute('data-off') || 'Off');
                        }
                });

                shell.querySelectorAll('.wpck-chip input').forEach(function (input) {
                        var chip = input.closest('.wpck-chip');
                        if (chip) {
                                chip.classList.toggle('is-checked', input.checked);
                        }
                });

                // Sync the status dot on each module card title.
                shell.querySelectorAll('.wpck-module-toggle').forEach(function (input) {
                        var card = input.closest('.wpck-module-card');
                        var dot = card ? card.querySelector('.wpck-status-dot') : null;
                        if (dot) {
                                dot.classList.toggle('is-on', input.checked);
                        }
                });
        }

        /* --- Filter bar (All / Active / Inactive) + search --- */

        function initFilters(shell) {
                // Module cards that are ON open their details by default.
                shell.querySelectorAll('.wpck-module-card.is-on .wpck-accordion').forEach(function (el) {
                        el.setAttribute('open', '');
                });

                var pills = Array.prototype.slice.call(shell.querySelectorAll('.wpck-filter-pill'));
                var search = shell.querySelector('.wpck-search');
                var statusEl = shell.querySelector('.wpck-search-status');
                var empty = shell.querySelector('.wpck-empty');
                var emptyText = empty ? empty.querySelector('.wpck-empty-text') : null;
                var clearBtn = shell.querySelector('.wpck-clear-search');
                var currentFilter = 'all';

                function applyFilters() {
                        var raw = search ? search.value.replace(/^[\s/]+/, '') : '';
                        var q = raw.trim().toLowerCase();
                        var shown = 0;
                        var total = 0;

                        var cards = shell.querySelectorAll('.wpck-module-card');
                        cards.forEach(function (card) {
                                total++;
                                var isOn = card.classList.contains('is-on');
                                var matchesFilter = currentFilter === 'all'
                                        || (currentFilter === 'on' && isOn)
                                        || (currentFilter === 'off' && !isOn);
                                var haystack = (card.getAttribute('data-search') || '') + ' ' + card.textContent.toLowerCase();
                                var matchesSearch = q === '' || haystack.indexOf(q) !== -1;
                                var visible = matchesFilter && matchesSearch;
                                card.style.display = visible ? '' : 'none';
                                if (visible) {
                                        shown++;
                                        if (q !== '') {
                                                var acc = card.querySelector('.wpck-accordion');
                                                if (acc) {
                                                        acc.setAttribute('open', '');
                                                }
                                        }
                                }
                        });

                        // Update group visibility + counts.
                        shell.querySelectorAll('.wpck-group').forEach(function (group) {
                                var visibleCards = group.querySelectorAll('.wpck-module-card:not([style*="display: none"])');
                                group.style.display = visibleCards.length === 0 ? 'none' : '';
                        });

                        // Empty state.
                        if (empty) {
                                empty.hidden = shown !== 0;
                        }
                        if (emptyText && shown === 0 && q !== '') {
                                var template = emptyText.getAttribute('data-no-match') || '';
                                emptyText.textContent = template.replace('%s', q);
                        }

                        // Status line.
                        if (statusEl) {
                                if (q === '' && currentFilter === 'all') {
                                        statusEl.textContent = '';
                                } else {
                                        var many = statusEl.getAttribute('data-results') || '%1$s of %2$s modules';
                                        statusEl.textContent = many.replace('%1$s', String(shown)).replace('%2$s', String(total));
                                }
                        }
                }

                // Filter pills.
                pills.forEach(function (pill) {
                        pill.addEventListener('click', function () {
                                pills.forEach(function (p) { p.classList.remove('is-active'); });
                                pill.classList.add('is-active');
                                currentFilter = pill.getAttribute('data-filter') || 'all';
                                applyFilters();
                        });
                });

                // Search input.
                if (search) {
                        search.addEventListener('input', applyFilters);
                        search.addEventListener('keydown', function (e) {
                                if (e.key === 'Escape') {
                                        e.preventDefault();
                                        search.value = '';
                                        search.focus();
                                        applyFilters();
                                }
                        });
                }

                // Clear button.
                if (clearBtn) {
                        clearBtn.addEventListener('click', function () {
                                if (search) {
                                        search.value = '';
                                }
                                applyFilters();
                        });
                }

                // Re-run filters after a toggle change (so the Active/Inactive counts stay honest).
                shell.addEventListener('change', function (e) {
                        if (e.target && e.target.classList && e.target.classList.contains('wpck-module-toggle')) {
                                // Update the counts in the filter pills.
                                var allCards = shell.querySelectorAll('.wpck-module-card');
                                var onCards = shell.querySelectorAll('.wpck-module-card.is-on');
                                var allEl = shell.querySelector('#wpck-count-all');
                                var onEl = shell.querySelector('#wpck-count-on');
                                var offEl = shell.querySelector('#wpck-count-off');
                                if (allEl) { allEl.textContent = String(allCards.length); }
                                if (onEl) { onEl.textContent = String(onCards.length); }
                                if (offEl) { offEl.textContent = String(allCards.length - onCards.length); }
                                applyFilters();
                        }
                });

                // Keyboard: press / to focus search.
                document.addEventListener('keydown', function (e) {
                        if (e.key !== '/' || !search || e.metaKey || e.ctrlKey || e.altKey) {
                                return;
                        }
                        var active = document.activeElement;
                        if (active && (active.tagName === 'INPUT' || active.tagName === 'TEXTAREA' || active.tagName === 'SELECT' || active.isContentEditable)) {
                                return;
                        }
                        e.preventDefault();
                        search.focus();
                });

                applyFilters();
        }

        /* --- ZidanSelect init on .wpck-select --- */

        function initZidanSelect(shell) {
                if (!window.ZidanForm || 'function' !== typeof window.initZidanForms) {
                        return;
                }
                try {
                        // Init the whole shell so every .wpck-select and data-zidan-* control
                        // is enhanced in one pass. Idempotent on already-enhanced elements.
                        window.initZidanForms(shell);
                } catch (err) {
                        if (window.console && 'function' === typeof window.console.warn) {
                                window.console.warn('ZidanSelect init failed; native form still works.', err);
                        }
                }
        }

        ready(init);
})();
