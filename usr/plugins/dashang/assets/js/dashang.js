/**
 * dashang for Typecho — 前端交互
 *
 * 点击打赏按钮（短代码按钮 / 悬浮按钮）在按钮上方弹出收款二维码 popover。
 * 采用事件委托（绑定到 document），兼容 pjax 无刷新加载：动态插入的文章内按钮也能正常响应。
 * 收款码支持两种：图片 URL 直接展示；收款链接（wxp://、alipays:// 等）用前端 qrcode 库本地生成。
 */
(function () {
    'use strict';

    var CFG = window.__DASHANG__ || { qrcodes: {}, tip: '' };
    var NAMES = { alipay: '支付宝', wechat: '微信', qq: 'QQ' };

    var pop = null;

    function esc(str) {
        return String(str).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function isImageUrl(url) {
        return /^https?:\/\/.+\.(png|jpe?g|gif|webp|svg)(\?.*)?$/i.test(url);
    }

    function buildBody() {
        var keys = Object.keys(CFG.qrcodes || {});
        if (keys.length === 0) {
            return '<div class="dashang-empty">暂未配置收款码</div>';
        }
        var tabs = '';
        var panes = '';
        keys.forEach(function (k, i) {
            tabs += '<span class="dashang-tab' + (i === 0 ? ' active' : '') + '" data-tab="' + k + '">'
                + esc(NAMES[k] || k) + '</span>';
            var url = CFG.qrcodes[k];
            var imgHtml = isImageUrl(url)
                ? '<img class="dashang-qrcode" src="' + esc(url) + '" alt="' + esc(NAMES[k] || k) + '收款码">'
                : '<div class="dashang-qr-canvas" data-qr="' + esc(url) + '"></div>';
            panes += '<div class="dashang-pane" data-pane="' + k + '"' + (i === 0 ? '' : ' style="display:none;"') + '>'
                + imgHtml
                + '<div class="dashang-qrcode-label">请使用' + esc(NAMES[k] || k) + '扫码</div>'
                + '</div>';
        });
        return (keys.length > 1 ? '<div class="dashang-tabs">' + tabs + '</div>' : '') + panes;
    }

    function isWechat() {
        return typeof navigator !== 'undefined' && /MicroMessenger/i.test(navigator.userAgent || '');
    }

    function renderQrCanvases(root) {
        if (typeof QRCode === 'undefined') { return; }
        root.querySelectorAll('.dashang-qr-canvas').forEach(function (el) {
            var text = el.getAttribute('data-qr') || '';
            if (!text) { return; }
            try {
                new QRCode(el, {
                    text: text,
                    width: 200,
                    height: 200,
                    colorDark: '#000000',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
                // 把 canvas 转成 <img>，手机端（含微信）才能长按识别二维码
                var canvas = el.querySelector('canvas');
                if (canvas) {
                    var img = document.createElement('img');
                    img.className = 'dashang-qrcode';
                    img.src = canvas.toDataURL('image/png');
                    img.alt = '收款码';
                    el.innerHTML = '';
                    el.appendChild(img);
                    // 微信内点击收款码直接拉起支付
                    img.addEventListener('click', function () {
                        if (isWechat()) {
                            window.location.href = text;
                        }
                    });
                }
            } catch (e) { /* 生成失败保持空容器 */ }
        });
    }

    function closePop() {
        if (pop) {
            pop.parentNode && pop.parentNode.removeChild(pop);
            pop = null;
        }
    }

    function openPop(trigger) {
        closePop();

        pop = document.createElement('div');
        pop.className = 'dashang-popover';
        pop.innerHTML = '<div class="dashang-pop-title">打赏支持</div>'
            + '<div class="dashang-pop-tip">' + esc(CFG.tip || '感谢你的支持') + '</div>'
            + buildBody();
        document.body.appendChild(pop);

        renderQrCanvases(pop);

        pop.querySelectorAll('.dashang-tab').forEach(function (tab) {
            tab.addEventListener('click', function () {
                pop.querySelectorAll('.dashang-tab').forEach(function (t) { t.classList.remove('active'); });
                tab.classList.add('active');
                var key = tab.getAttribute('data-tab');
                pop.querySelectorAll('[data-pane]').forEach(function (p) {
                    p.style.display = p.getAttribute('data-pane') === key ? '' : 'none';
                });
            });
        });

        positionPop(trigger);
    }

    function positionPop(trigger) {
        var rect = trigger.getBoundingClientRect();
        var popW = pop.offsetWidth || 260;
        var popH = pop.offsetHeight || 220;
        var left = rect.left + rect.width / 2 - popW / 2;
        var top = rect.top - popH - 12;

        if (left < 8) { left = 8; }
        if (left + popW > window.innerWidth - 8) { left = window.innerWidth - popW - 8; }
        if (top < 8) { top = rect.bottom + 12; }

        pop.style.position = 'fixed';
        pop.style.left = left + 'px';
        pop.style.top = top + 'px';
        pop.style.zIndex = '99999';
    }

    /**
     * 事件委托：统一处理按钮点击与 popover 外部点击关闭。
     * 绑定在 document 上，pjax 动态加载的按钮也能响应，无需重复绑定。
     */
    function handleClick(e) {
        var target = e.target;
        if (!target || !target.closest) { return; }

        var btn = target.closest('[data-dashang]') || target.closest('#dashang-float');
        if (btn) {
            if (pop) { closePop(); } else { openPop(btn); }
            return;
        }

        // 点击 popover 外部则关闭
        if (pop && !pop.contains(target)) {
            closePop();
        }
    }

    document.addEventListener('click', handleClick);
})();
