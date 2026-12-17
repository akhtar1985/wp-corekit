/**
 * WP CoreKit — Admin UI interactions.
 *
 * Tab switching with URL hash persistence, unsaved-changes indicator,
 * live counts, sidebar tools, search and filters. Zero jQuery.
 * Progressive enhancement: without this file the form still saves (the
 * first tab is active by default and every control is native).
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

                initTabs(shell);
                initSaveIndicator(shell);
                initFilters(shell);
                initSideTools(shell);
                initScrollSpy(shell);
        }

        /* --- Sidebar: expand / collapse all + chip state --- */

        function initSideTools(shell) {
                var expand = shell.querySelector('.wpck-expand-all');
                var collapse = shell.querySelector('.wpck-collapse-all');

                if (expand) {
                        expand.addEventListener('click', function () {
                                shell.querySelectorAll('.wpck-module-card .wpck-accordion').forEach(function (el) {
                                        el.setAttribute('open', '');
                                });
                        });
                }

                if (collapse) {
                        collapse.addEventListener('click', function () {
                                shell.querySelectorAll('.wpck-module-card .wpck-accordion').forEach(function (el) {
                                        el.removeAttribute('open');
                                });
                        });
                }

                var form = shell.querySelector('#wpck-settings-form');
                if (!form) {
                        return;
                }

                // Chip checkboxes are native; keep the visual state in sync.
                form.addEventListener('change', function (e) {
                        if (e.target && e.target.closest && e.target.closest('.wpck-chip')) {
                                syncToggles(shell);
                        }
                });
        }

        /* --- Sidebar: highlight the group in view --- */

        function initScrollSpy(shell) {
                var links = Array.prototype.slice.call(shell.querySelectorAll('.wpck-side-link'));
                var groups = Array.prototype.slice.call(shell.querySelectorAll('.wpck-group'));
                if (!links.length || !groups.length) {
                        return;
                }

                function setCurrent(key) {
                        links.forEach(function (link) {
                                link.classList.toggle('is-current', link.getAttribute('data-group-link') === key);
                        });
                }

                links.forEach(function (link) {
                        link.addEventListener('click', function () {
                                setCurrent(link.getAttribute('data-group-link'));
                        });
                });

                if (!('IntersectionObserver' in window)) {
                        setCurrent(links[0].getAttribute('data-group-link'));
                        return;
                }

                var observer = new IntersectionObserver(function (entries) {
                        entries.forEach(function (entry) {
                                if (entry.isIntersecting) {
                                        setCurrent(entry.target.getAttribute('data-group'));
                                }
                        });
                }, { rootMargin: '-120px 0px -65% 0px', threshold: 0 });

                groups.forEach(function (group) {
                        observer.observe(group);
                });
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
                                pill.classList.toggle('is-active', pill.getAttribute('href') === '#' + target);
                        });

                        panels.forEach(function (panel) {
                                var isActive = panel.id === target;
                                panel.classList.toggle('is-active', isActive);
                                if (isActive) {
                                        found = true;
                                }
                        });

                        if (!found) {
                                target = panels[0].id;
                                panels[0].classList.add('is-active');
                                pills[0].classList.add('is-active');
                        }

                        shell.classList.toggle('wpck-tab-settings', target === 'tab-settings');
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
                var resetting = false;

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
                                saveCta.setAttribute('disabled', 'disabled');
                        }
                        if (savebar) {
                                savebar.classList.remove('is-dirty');
                        }
                        if (saveText) {
                                saveText.textContent = saveText.getAttribute('data-saved') || 'All changes saved';
                        }
                }

                form.addEventListener('change', function (e) {
                        if (!resetting && e.target && form.contains(e.target)) {
                                setDirty();
                        }
                });

                form.addEventListener('input', function (e) {
                        if (!resetting && e.target && e.target.matches && e.target.matches('input, select, textarea') && form.contains(e.target)) {
                                setDirty();
                        }
                });

                form.addEventListener('submit', function () {
                        // The form is being saved, so do not warn about leaving the page.
                        dirty = false;
                        if (saveText) {
                                saveText.textContent = saveText.getAttribute('data-saving') || 'Saving…';
                        }
                });

                // Warn before navigating away with unsaved changes.
                window.addEventListener('beforeunload', function (e) {
                        if (dirty) {
                                e.preventDefault();
                                e.returnValue = '';
                        }
                });

                // The discard button resets the form and ignores change events from the reset.
                var discard = shell.querySelector('.wpck-discard');
                if (discard) {
                        discard.addEventListener('click', function () {
                                resetting = true;
                                form.reset();
                                window.setTimeout(function () {
                                        resetting = false;
                                        syncToggles(shell);
                                        updateCounts(shell);
                                        clearDirty();
                                }, 0);
                        });
                }

                syncToggles(shell);
                clearDirty();
        }

        /* --- Live counts: header, sidebar groups and filter pills --- */

        function updateCounts(shell) {
                var cards = shell.querySelectorAll('.wpck-module-card');
                var total = cards.length;
                var on = shell.querySelectorAll('.wpck-module-card.is-on').length;

                var top = shell.querySelector('#wpck-active-count');
                if (top) {
                        top.textContent = String(on);
                }

                shell.querySelectorAll('.wpck-group').forEach(function (group) {
                        var key = group.getAttribute('data-group');
                        var link = shell.querySelector('.wpck-side-link[data-group-link="' + key + '"]');
                        var count = link ? link.querySelector('.wpck-side-count') : null;
                        if (count) {
                                count.textContent = group.querySelectorAll('.wpck-module-card.is-on').length + '/' + group.querySelectorAll('.wpck-module-card').length;
                        }
                });

                var allEl = shell.querySelector('#wpck-count-all');
                var onEl = shell.querySelector('#wpck-count-on');
                var offEl = shell.querySelector('#wpck-count-off');
                if (allEl) { allEl.textContent = String(total); }
                if (onEl) { onEl.textContent = String(on); }
                if (offEl) { offEl.textContent = String(total - on); }
        }

        /* --- Sync card, state pill, status dot and chip visuals --- */

        function syncToggles(shell) {
                shell.querySelectorAll('.wpck-toggle-input').forEach(function (input) {
                        var card = input.closest('.wpck-module-card');
                        if (!card) {
                                return;
                        }
                        card.classList.toggle('is-on', input.checked);

                        var state = card.querySelector('.wpck-toggle-state');
                        if (state) {
                                state.textContent = input.checked
                                        ? (shell.getAttribute('data-on') || 'On')
                                        : (shell.getAttribute('data-off') || 'Off');
                        }

                        var dot = card.querySelector('.wpck-status-dot');
                        if (dot) {
                                dot.classList.toggle('is-on', input.checked);
                        }
                });

                shell.querySelectorAll('.wpck-chip input').forEach(function (input) {
                        var chip = input.closest('.wpck-chip');
                        if (chip) {
                                chip.classList.toggle('is-checked', input.checked);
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

                        shell.querySelectorAll('.wpck-module-card').forEach(function (card) {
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

                        // Update group visibility.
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

                // A module toggle changes the Active/Inactive counts and the visible list.
                shell.addEventListener('change', function (e) {
                        if (e.target && e.target.classList && e.target.classList.contains('wpck-module-toggle')) {
                                syncToggles(shell);
                                updateCounts(shell);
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

        ready(init);
})();
