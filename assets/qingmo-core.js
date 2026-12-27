/* Qingmo 核心通用脚本（与主题无关）
   代码块：语言标记 + 常驻复制按钮。 */
(function () {
    function enhance() {
        document.querySelectorAll('pre > code').forEach(function (code) {
            var pre = code.parentElement;
            if (!pre || pre.parentElement.classList.contains('qm-code-wrap')) return;
            var wrap = document.createElement('div');
            wrap.className = 'qm-code-wrap';
            pre.parentNode.insertBefore(wrap, pre);
            wrap.appendChild(pre);
            var m = (code.className || '').match(/language-([\w+-]+)/);
            if (m) {
                wrap.classList.add('has-lang');
                var lang = document.createElement('span');
                lang.className = 'qm-code-lang';
                lang.textContent = m[1];
                wrap.appendChild(lang);
            }
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'qm-code-copy';
            btn.textContent = '复制';
            btn.addEventListener('click', function () {
                var text = code.textContent;
                var done = function () {
                    btn.textContent = '已复制';
                    setTimeout(function () { btn.textContent = '复制'; }, 1500);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(done, function () { fallback(); });
                } else { fallback(); }
                function fallback() {
                    var ta = document.createElement('textarea');
                    ta.value = text;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    try { document.execCommand('copy'); done(); } catch (e) {}
                    document.body.removeChild(ta);
                }
            });
            wrap.appendChild(btn);
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', enhance);
    } else { enhance(); }
})();
