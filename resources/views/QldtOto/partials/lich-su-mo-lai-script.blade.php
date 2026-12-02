{{-- Khôi phục giá trị form từ lịch sử xuất (ThamSoJson) — dùng chung mọi màn QLĐT Ô TÔ. --}}
<script type="application/json" id="qldtoto-lich-su-form-json">{!! json_encode($qldtOtoFormTuLichSu, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script>
(function () {
    var el = document.getElementById('qldtoto-lich-su-form-json');
    if (!el) return;
    var data;
    try { data = JSON.parse(el.textContent || '{}'); } catch (e) { return; }
    if (!data || typeof data !== 'object') return;

    function setScalar(name, value) {
        if (value === null || value === undefined) return;
        if (typeof value === 'object') return;
        var nodes = document.querySelectorAll('[name="' + name + '"]');
        if (!nodes.length) return;
        nodes.forEach(function (node) {
            var type = (node.type || '').toLowerCase();
            if (type === 'checkbox' || type === 'radio') {
                var on = value === true || value === 1 || value === '1' || String(value) === String(node.value);
                node.checked = on;
                node.dispatchEvent(new Event('change', { bubbles: true }));
                return;
            }
            if (node.tagName === 'SELECT' && node.multiple) return;
            node.value = String(value);
            node.dispatchEvent(new Event('input', { bubbles: true }));
            node.dispatchEvent(new Event('change', { bubbles: true }));
        });
        if (window.jQuery) {
            var $n = window.jQuery('[name="' + name + '"]');
            if ($n.length && $n.hasClass('select2-hidden-accessible')) {
                $n.trigger('change');
            }
        }
    }

    function setArray(name, values) {
        if (!Array.isArray(values)) return;
        var select = document.querySelector('select[name="' + name + '[]"], select[name="' + name + '"]');
        if (select && select.multiple) {
            var want = values.map(String);
            Array.prototype.forEach.call(select.options, function (opt) {
                opt.selected = want.indexOf(String(opt.value)) >= 0;
            });
            if (window.jQuery) {
                window.jQuery(select).trigger('change');
            }
            return;
        }
        var boxes = document.querySelectorAll('input[type="checkbox"][name="' + name + '[]"]');
        if (boxes.length) {
            var set = {};
            values.forEach(function (v) { set[String(v)] = true; });
            boxes.forEach(function (box) {
                box.checked = !!set[String(box.value)];
            });
        }
    }

    function walk(prefix, value) {
        if (value === null || value === undefined) return;
        if (Array.isArray(value)) {
            var allScalar = value.every(function (v) {
                return v === null || ['string', 'number', 'boolean'].indexOf(typeof v) >= 0;
            });
            if (allScalar) {
                setArray(prefix, value);
                // cũng gán từng phần tử dạng name[0]
                value.forEach(function (v, i) {
                    setScalar(prefix + '[' + i + ']', v);
                });
                return;
            }
            value.forEach(function (v, i) {
                walk(prefix + '[' + i + ']', v);
            });
            return;
        }
        if (typeof value === 'object') {
            Object.keys(value).forEach(function (k) {
                walk(prefix === '' ? k : (prefix + '[' + k + ']'), value[k]);
            });
            return;
        }
        setScalar(prefix, value);
    }

    // Không ghi đè ma_kh trên form chọn khoá nếu URL đã có (tránh xung đột select2).
    Object.keys(data).forEach(function (key) {
        if (key === 'ma_kh' || key.indexOf('_') === 0) return;
        walk(key, data[key]);
    });
})();
</script>
