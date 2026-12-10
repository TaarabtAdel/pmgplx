@if (($phan ?? '') === 'css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/css/bootstrap-datepicker.min.css">
    <style>
        .input-group.lich-bs {
            width: 11.25rem;
            max-width: 100%;
            flex-wrap: nowrap;
            vertical-align: middle;
        }
        .lich-bs > .form-control { min-width: 0; }
        .lich-bs > .lich-bs-nguon {
            position: absolute !important;
            width: 1px !important;
            height: 1px !important;
            padding: 0 !important;
            margin: -1px !important;
            overflow: hidden !important;
            clip: rect(0, 0, 0, 0) !important;
            white-space: nowrap !important;
            border: 0 !important;
        }
        .lich-bs .lich-bs-mo { padding-left: .45rem; padding-right: .45rem; }
        .datepicker { z-index: 2000; font-size: .875rem; }
        .datepicker table tr td, .datepicker table tr th { width: 2rem; height: 2rem; }
    </style>
@else
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/js/bootstrap-datepicker.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/locales/bootstrap-datepicker.vi.min.js"></script>
    <script>
        (function () {
            var valueDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
            var requiredDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'required');
            var disabledDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'disabled');

            function isoTuDate(d) {
                var m = d.getMonth() + 1;
                var day = d.getDate();
                return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (day < 10 ? '0' : '') + day;
            }

            function dateTuIso(s) {
                var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(s || '');
                if (!m) return undefined;
                return new Date(+m[1], +m[2] - 1, +m[3]);
            }

            function hienThi(iso) {
                var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(iso || '');
                return m ? (m[3] + '/' + m[2] + '/' + m[1]) : '';
            }

            function ganMot(input) {
                if (!input || input.dataset.lichBs === '1') return;
                if (input.closest && input.closest('.lich-bs')) return;
                input.dataset.lichBs = '1';

                var shown = document.createElement('input');
                shown.type = 'text';
                shown.className = input.className;
                shown.classList.add('lich-bs-hien');
                shown.autocomplete = 'off';
                shown.placeholder = 'dd/mm/yyyy';
                shown.required = input.required;
                shown.disabled = input.disabled;
                shown.readOnly = input.readOnly;
                if (input.getAttribute('style')) shown.setAttribute('style', input.getAttribute('style'));
                if (input.getAttribute('aria-label')) shown.setAttribute('aria-label', input.getAttribute('aria-label'));
                input.required = false;

                var wrap = document.createElement('div');
                wrap.className = 'input-group lich-bs' + (input.classList.contains('form-control-sm') ? ' input-group-sm' : '');
                ['mr-1', 'mr-2', 'mr-3', 'mb-1', 'mb-2', 'ml-1', 'ml-2'].forEach(function (c) {
                    if (input.classList.contains(c)) {
                        wrap.classList.add(c);
                        input.classList.remove(c);
                        shown.classList.remove(c);
                    }
                });
                if (input.classList.contains('lich-dt-date')) {
                    wrap.style.flex = '1.4 1 0';
                    wrap.style.width = 'auto';
                    wrap.style.minWidth = '9.5rem';
                }
                if (input.style.width) wrap.style.width = input.style.width;

                var append = document.createElement('div');
                append.className = 'input-group-append';
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-outline-secondary lich-bs-mo';
                btn.title = 'Chọn ngày';
                btn.setAttribute('aria-label', 'Chọn ngày');
                btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 16 16" aria-hidden="true" fill="currentColor"><path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5zM1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4H1z"/></svg>';
                append.appendChild(btn);

                input.parentNode.insertBefore(wrap, input);
                wrap.appendChild(shown);
                wrap.appendChild(append);
                wrap.appendChild(input);
                input.classList.add('lich-bs-nguon');

                var dangCapNhat = false;
                var sanSang = false;

                function docIso() {
                    return valueDesc.get.call(input) || '';
                }

                function ghiIso(iso, bao) {
                    var cu = docIso().slice(0, 10);
                    if (cu === iso) {
                        shown.value = hienThi(iso);
                        return;
                    }
                    valueDesc.set.call(input, iso);
                    shown.value = hienThi(iso);
                    if (bao) {
                        input.dispatchEvent(new Event('input', { bubbles: true }));
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                }

                Object.defineProperty(input, 'value', {
                    configurable: true,
                    get: function () { return valueDesc.get.call(this); },
                    set: function (v) {
                        valueDesc.set.call(this, v == null ? '' : String(v));
                        shown.value = hienThi(valueDesc.get.call(this));
                        if (sanSang) {
                            dangCapNhat = true;
                            window.jQuery(shown).datepicker('update', shown.value);
                            dangCapNhat = false;
                        }
                    }
                });
                Object.defineProperty(input, 'required', {
                    configurable: true,
                    get: function () { return shown.required; },
                    set: function (v) {
                        shown.required = !!v;
                        requiredDesc.set.call(this, false);
                    }
                });
                Object.defineProperty(input, 'disabled', {
                    configurable: true,
                    get: function () { return shown.disabled; },
                    set: function (v) {
                        shown.disabled = !!v;
                        btn.disabled = !!v;
                        disabledDesc.set.call(this, !!v);
                    }
                });

                shown.value = hienThi(docIso());
                var opts = {
                    format: 'dd/mm/yyyy',
                    language: 'vi',
                    autoclose: true,
                    todayHighlight: true,
                    todayBtn: 'linked',
                    orientation: 'bottom auto',
                    container: 'body',
                    enableOnReadonly: false
                };
                var min = dateTuIso(input.getAttribute('min'));
                var max = dateTuIso(input.getAttribute('max'));
                if (min) opts.startDate = min;
                if (max) opts.endDate = max;

                window.jQuery(shown).datepicker(opts).on('changeDate', function (e) {
                    if (dangCapNhat || !e.date) return;
                    ghiIso(isoTuDate(e.date), true);
                }).on('clearDate', function () {
                    if (dangCapNhat) return;
                    ghiIso('', true);
                });
                sanSang = true;

                shown.addEventListener('blur', function () {
                    var t = shown.value.trim();
                    if (t === '') {
                        ghiIso('', true);
                        return;
                    }
                    var m = t.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
                    if (!m) {
                        shown.value = hienThi(docIso());
                        return;
                    }
                    var dd = ('0' + m[1]).slice(-2);
                    var mm = ('0' + m[2]).slice(-2);
                    ghiIso(m[3] + '-' + mm + '-' + dd, true);
                });
                btn.addEventListener('click', function () {
                    if (!shown.disabled && !shown.readOnly) window.jQuery(shown).datepicker('show');
                });
                if (input.id) {
                    var lab = document.querySelector('label[for="' + (window.CSS && CSS.escape ? CSS.escape(input.id) : input.id) + '"]');
                    if (lab) {
                        lab.addEventListener('click', function (e) {
                            e.preventDefault();
                            if (!shown.disabled) window.jQuery(shown).datepicker('show');
                        });
                    }
                }
            }

            window.ganLichNgay = function (root) {
                if (!window.jQuery || !window.jQuery.fn.datepicker) return;
                var scope = root && root.querySelectorAll ? root : document;
                if (scope.matches && scope.matches('input[type="date"]')) ganMot(scope);
                scope.querySelectorAll('input[type="date"]').forEach(ganMot);
            };

            window.jQuery(function () {
                window.ganLichNgay(document);
                if (!window.MutationObserver) return;
                var obs = new MutationObserver(function (list) {
                    list.forEach(function (m) {
                        m.addedNodes.forEach(function (n) {
                            if (!n || n.nodeType !== 1) return;
                            window.ganLichNgay(n);
                        });
                    });
                });
                obs.observe(document.body, { childList: true, subtree: true });
            });
        })();
    </script>
@endif
