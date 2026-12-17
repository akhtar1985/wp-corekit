/**
 * ZidanForm scoped re-init for the WP CoreKit admin.
 *
 * The form-wide config (theme, layout, scoped root) is injected as an
 * inline before-script on the `wpck-zidan-form` handle by
 * WPCK_Admin::enqueue_zidan(), so the library's DOMContentLoaded
 * auto-init already reads it. This file only layers a scoped re-init so
 * controls rendered after a fragment swap (e.g. a WP settings-error
 * notice insertion) can be enhanced without a full reload.
 *
 * initZidanForms is idempotent on already-enhanced elements, so calling
 * it again is safe. The whole call is wrapped in a try/catch so a failure
 * to enhance never breaks the form: native inputs still submit, because
 * ZidanForm keeps the real input in the DOM at 1x1 px.
 */
(function () {
        'use strict';

        function initScope(scope) {
                if (!scope || !window.ZidanForm || 'function' !== typeof window.initZidanForms) {
                        return;
                }
                try {
                        window.initZidanForms(scope);
                } catch (err) {
                        if (window.console && 'function' === typeof window.console.warn) {
                                window.console.warn('ZidanForm init failed; native form still works.', err);
                        }
                }
        }

        function ready(fn) {
                if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', fn);
                } else {
                        fn();
                }
        }

        ready(function () {
                // The library's own DOMContentLoaded auto-init already covered these
                // on first paint. This re-init is a safety net for late-inserted
                // controls and is idempotent.
                initScope(document.getElementById('plugin-modern-ui'));
                initScope(document.querySelector('.wpck-content-transfer'));

                if (window.jQuery) {
                        window.jQuery(document).on('wp-updates-notice-added postbox-toggled', function () {
                                initScope(document.getElementById('plugin-modern-ui'));
                        });
                }
        });
})();
