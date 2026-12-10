/**
 * Lapaktifikasi Global Form & Action Anti-Double-Click Guard
 * - Mencegah double-submit di seluruh form POST/PUT/PATCH/DELETE (termasuk saat koneksi lambat)
 * - Menyuntikkan _idempotency_key unik per sesi form
 * - Mutual-exclusion action groups (data-action-group)
 * - Recovery otomatis saat browser Back (bfcache pageshow)
 * - Validasi ukuran & ekstensi file di browser sebelum upload dimulai
 */
(function () {
    'use strict';

    var lockedActionGroups = {};
    var inFlightAsyncKeys = {};

    function generateIdempotencyKey() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        var tpl = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx';
        return tpl.replace(/[xy]/g, function (c) {
            var r = (Math.random() * 16) | 0;
            var v = c === 'x' ? r : (r & 0x3) | 0x8;
            return v.toString(16);
        });
    }

    function ensureIdempotencyInput(form, forceRefresh) {
        if (!form || form.tagName !== 'FORM') return '';
        var method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET') return '';

        var input = form.querySelector('input[name="_idempotency_key"]');
        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = '_idempotency_key';
            form.appendChild(input);
        }
        if (!input.value || forceRefresh) {
            input.value = generateIdempotencyKey();
        }
        return input.value;
    }

    function getSubmitButtons(form) {
        var list = [];
        if (!form) return list;
        var inside = form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]');
        inside.forEach(function (el) { list.push(el); });
        if (form.id) {
            var external = document.querySelectorAll('[form="' + form.id + '"]');
            external.forEach(function (el) {
                if (list.indexOf(el) === -1) list.push(el);
            });
        }
        return list;
    }

    function lockButton(btn, customText) {
        if (!btn) return;
        if (!btn.dataset.lpOrigDisabled) {
            btn.dataset.lpOrigDisabled = btn.disabled ? '1' : '0';
        }
        if (btn.tagName === 'INPUT') {
            if (!btn.dataset.lpOrigVal) btn.dataset.lpOrigVal = btn.value;
            btn.value = customText || btn.dataset.loadingText || 'Memproses...';
        } else {
            if (!btn.dataset.lpOrigHtml) btn.dataset.lpOrigHtml = btn.innerHTML;
            var label = customText || btn.dataset.loadingText || 'Memproses...';
            btn.innerHTML = '<span class="lp-btn-spinner" aria-hidden="true"></span><span>' + label + '</span>';
        }
        btn.disabled = true;
        btn.setAttribute('aria-busy', 'true');
        btn.classList.add('lp-is-loading');
    }

    function unlockButton(btn) {
        if (!btn) return;
        if (btn.tagName === 'INPUT') {
            if (btn.dataset.lpOrigVal) {
                btn.value = btn.dataset.lpOrigVal;
                delete btn.dataset.lpOrigVal;
            }
        } else {
            if (btn.dataset.lpOrigHtml) {
                btn.innerHTML = btn.dataset.lpOrigHtml;
                delete btn.dataset.lpOrigHtml;
            }
        }
        btn.disabled = btn.dataset.lpOrigDisabled === '1';
        delete btn.dataset.lpOrigDisabled;
        btn.removeAttribute('aria-busy');
        btn.classList.remove('lp-is-loading');
    }

    function lockActionGroup(groupName, triggerBtn, loadingText) {
        if (!groupName) return true;
        if (lockedActionGroups[groupName]) return false;
        lockedActionGroups[groupName] = true;

        var peers = document.querySelectorAll('[data-action-group="' + groupName + '"]');
        peers.forEach(function (el) {
            if (el === triggerBtn) {
                lockButton(el, loadingText);
            } else {
                if (!el.dataset.lpOrigDisabled) {
                    el.dataset.lpOrigDisabled = el.disabled ? '1' : '0';
                }
                el.disabled = true;
                el.classList.add('lp-peer-locked');
            }
        });
        return true;
    }

    function unlockActionGroup(groupName) {
        if (!groupName) return;
        delete lockedActionGroups[groupName];
        var peers = document.querySelectorAll('[data-action-group="' + groupName + '"]');
        peers.forEach(function (el) {
            el.classList.remove('lp-peer-locked');
            unlockButton(el);
        });
    }

    function notifyValidationError(message) {
        if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire({
                icon: 'warning',
                title: 'Periksa Lampiran',
                text: message,
                confirmButtonColor: '#5417D7',
            });
        } else if (window.LpLive && typeof window.LpLive.toast === 'function') {
            window.LpLive.toast(message, 'danger');
        } else {
            window.alert(message);
        }
    }

    function validateFileInputs(form) {
        var inputs = form.querySelectorAll('input[type="file"]');
        for (var i = 0; i < inputs.length; i++) {
            var input = inputs[i];
            if (!input.files || !input.files.length) continue;

            var maxMb = parseFloat(input.dataset.maxSizeMb || '0');
            var allowedRaw = (input.dataset.allowedExt || '').trim();
            var allowedExts = allowedRaw
                ? allowedRaw.split(',').map(function (s) { return s.trim().toLowerCase().replace(/^\./, ''); }).filter(Boolean)
                : [];

            for (var j = 0; j < input.files.length; j++) {
                var file = input.files[j];
                if (maxMb > 0 && file.size > maxMb * 1024 * 1024) {
                    var sizeMb = (file.size / (1024 * 1024)).toFixed(2);
                    notifyValidationError('Ukuran file "' + file.name + '" (' + sizeMb + ' MB) melebihi batas maksimal ' + maxMb + ' MB.');
                    input.focus();
                    return false;
                }
                if (allowedExts.length > 0) {
                    var parts = file.name.split('.');
                    var ext = parts.length > 1 ? parts.pop().toLowerCase() : '';
                    if (allowedExts.indexOf(ext) === -1) {
                        notifyValidationError('Format file "' + file.name + '" tidak didukung. Gunakan format: ' + allowedExts.join(', ').toUpperCase() + '.');
                        input.focus();
                        return false;
                    }
                }
            }
        }
        return true;
    }

    function unlockForm(form) {
        if (!form) return;
        delete form.dataset.lpSubmitting;
        var buttons = getSubmitButtons(form);
        buttons.forEach(unlockButton);
        var group = form.dataset.actionGroup;
        if (group) unlockActionGroup(group);
        form.querySelectorAll('select[data-lp-auto-locked="1"]').forEach(function (sel) {
            sel.disabled = false;
            delete sel.dataset.lpAutoLocked;
        });
    }

    function resetAllLocks() {
        document.querySelectorAll('form[data-lp-submitting="1"]').forEach(unlockForm);
        Object.keys(lockedActionGroups).forEach(unlockActionGroup);
        document.querySelectorAll('.lp-is-loading').forEach(unlockButton);
        inFlightAsyncKeys = {};
    }

    function injectStyles() {
        if (document.getElementById('lp-guard-styles')) return;
        var style = document.createElement('style');
        style.id = 'lp-guard-styles';
        style.textContent =
            '.lp-btn-spinner{display:inline-block;width:14px;height:14px;margin-right:6px;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;vertical-align:-2px;animation:lpSpin .65s linear infinite;}' +
            '.lp-is-loading,.lp-peer-locked{opacity:.72 !important;cursor:not-allowed !important;pointer-events:none;}' +
            '@keyframes lpSpin{to{transform:rotate(360deg);}}' +
            '@media (prefers-reduced-motion:reduce){.lp-btn-spinner{animation:none;}}';
        document.head.appendChild(style);
    }

    function attachGlobalHandlers() {
        injectStyles();

        // Inisialisasi _idempotency_key untuk semua form mutasi saat halaman dimuat
        document.querySelectorAll('form').forEach(function (form) {
            if (!form.hasAttribute('data-no-guard')) {
                ensureIdempotencyInput(form, false);
            }
        });

        // Validasi file instan saat user memilih file
        document.addEventListener('change', function (e) {
            var target = e.target;
            if (!target || target.tagName !== 'INPUT' || target.type !== 'file') return;
            if (!target.dataset.maxSizeMb && !target.dataset.allowedExt) return;
            var wrapperForm = target.form || { querySelectorAll: function () { return [target]; } };
            if (!validateFileInputs(wrapperForm)) {
                target.value = '';
            }
        });

        // Cegat semua form submit (capture phase? bubble phase agar custom validator bisa preventDefault dulu)
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || form.tagName !== 'FORM') return;
            if (e.defaultPrevented) return;
            if (form.hasAttribute('data-no-guard')) return;

            var method = (form.getAttribute('method') || 'GET').toUpperCase();
            if (method === 'GET') return;

            if (form.dataset.lpSubmitting === '1') {
                e.preventDefault();
                e.stopImmediatePropagation();
                return;
            }

            if (!validateFileInputs(form)) {
                e.preventDefault();
                e.stopImmediatePropagation();
                return;
            }

            ensureIdempotencyInput(form, false);

            var group = form.dataset.actionGroup;
            var submitter = e.submitter || getSubmitButtons(form)[0] || null;
            if (group && !lockActionGroup(group, submitter, submitter ? submitter.dataset.loadingText : null)) {
                e.preventDefault();
                e.stopImmediatePropagation();
                return;
            }

            form.dataset.lpSubmitting = '1';

            // Jika submitter punya name+value (mis. action button), pertahankan via hidden input sebelum disable
            if (submitter && submitter.name && !form.querySelector('input[data-lp-submitter-clone="1"]')) {
                var clone = document.createElement('input');
                clone.type = 'hidden';
                clone.name = submitter.name;
                clone.value = submitter.value || '';
                clone.dataset.lpSubmitterClone = '1';
                form.appendChild(clone);
            }

            var buttons = getSubmitButtons(form);
            buttons.forEach(function (btn) {
                if (btn === submitter || buttons.length === 1) {
                    lockButton(btn, btn.dataset.loadingText || form.dataset.loadingText);
                } else {
                    if (!btn.dataset.lpOrigDisabled) {
                        btn.dataset.lpOrigDisabled = btn.disabled ? '1' : '0';
                    }
                    btn.disabled = true;
                }
            });

            // Jika form pakai target="_blank" (download/print), unlock lagi setelah 2 detik
            if (form.getAttribute('target') === '_blank') {
                setTimeout(function () {
                    unlockForm(form);
                    ensureIdempotencyInput(form, true);
                }, 2000);
            }
        });

        // Kunci klik ganda pada link OAuth/navigasi sensitif ber-atribut data-once-click
        document.addEventListener('click', function (e) {
            var el = e.target.closest('[data-once-click]');
            if (!el) return;
            if (el.dataset.lpClicked === '1') {
                e.preventDefault();
                e.stopImmediatePropagation();
                return;
            }
            el.dataset.lpClicked = '1';
            if (el.tagName === 'A') {
                el.classList.add('lp-is-loading');
            } else {
                lockButton(el, el.dataset.loadingText);
            }
        });

        // Recovery tombol terkunci saat browser Back (bfcache)
        window.addEventListener('pageshow', function () {
            resetAllLocks();
            document.querySelectorAll('[data-once-click][data-lp-clicked="1"]').forEach(function (el) {
                delete el.dataset.lpClicked;
                el.classList.remove('lp-is-loading');
                if (el.tagName !== 'A') unlockButton(el);
            });
            document.querySelectorAll('form').forEach(function (form) {
                if (!form.hasAttribute('data-no-guard')) {
                    ensureIdempotencyInput(form, true);
                }
            });
        });
    }

    window.LpGuard = {
        generateKey: generateIdempotencyKey,
        refreshFormKey: function (form) {
            return ensureIdempotencyInput(form, true);
        },
        unlockForm: unlockForm,
        resetAll: resetAllLocks,
        lockButton: lockButton,
        unlockButton: unlockButton,
        lockGroup: lockActionGroup,
        unlockGroup: unlockActionGroup,
        validateFiles: validateFileInputs,
        /**
         * Jalankan aksi async (fetch) dengan in-flight lock otomatis + optional action group lock.
         */
        runLocked: function (key, options, asyncFn) {
            if (typeof options === 'function') {
                asyncFn = options;
                options = {};
            }
            options = options || {};
            if (inFlightAsyncKeys[key]) {
                return Promise.resolve({ skipped: true });
            }
            if (options.group && !lockActionGroup(options.group, options.button, options.loadingText)) {
                return Promise.resolve({ skipped: true });
            }
            inFlightAsyncKeys[key] = true;
            if (!options.group && options.button) {
                lockButton(options.button, options.loadingText);
            }

            var keepLocked = false;
            var helpers = {
                keepLocked: function () { keepLocked = true; },
                idempotencyKey: options.idempotencyKey || generateIdempotencyKey(),
            };

            return Promise.resolve()
                .then(function () { return asyncFn(helpers); })
                .finally(function () {
                    delete inFlightAsyncKeys[key];
                    if (!keepLocked) {
                        if (options.group) {
                            unlockActionGroup(options.group);
                        } else if (options.button) {
                            unlockButton(options.button);
                        }
                    }
                });
        },
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', attachGlobalHandlers);
    } else {
        attachGlobalHandlers();
    }
})();
