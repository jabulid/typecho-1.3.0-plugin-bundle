<?php
/**
 * dashang for Typecho — 打赏插件
 *
 * 两种打赏方式：
 *   1. 短代码按钮：{dashang}打赏{/dashang}（或简写 {dashang}），插入文章任意位置
 *   2. 悬浮常驻按钮：右下角（可配置）常驻一个打赏入口
 * 点击后弹出个人收款二维码（支付宝 / 微信 / QQ），纯收款码展示，无需任何支付平台与备案。
 *
 * @package dashang
 * @author 一昇Benjamin
 * @version 1.0.0
 */

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

class dashang_Plugin implements Typecho_Plugin_Interface
{
    /**
     * 激活：注册短代码解析与前台资源注入（使用 Typecho 1.3 新式 hook 类名）。
     */
    public static function activate()
    {
        Typecho_Plugin::factory('Widget\\Base\\Contents')->contentEx = array('dashang_Plugin', 'parse');
        Typecho_Plugin::factory('Widget\\Archive')->footer           = array('dashang_Plugin', 'footer');
        return _t('打赏插件已激活，请到设置页填写收款码');
    }

    public static function deactivate()
    {
        return _t('打赏插件已停用');
    }

    /**
     * 配置面板。
     */
    public static function config(Typecho_Widget_Helper_Form $form)
    {
        $div = new Typecho_Widget_Helper_Layout();
        $div->html('<small><h6>使用说明</h6>'
            . '<p>1. 在文章中插入短代码：<code>{dashang}打赏{/dashang}</code> 或简写 <code>{dashang}</code>；</p>'
            . '<p>2. 开启下方「悬浮打赏按钮」后，前台每个页面右下角会常驻一个打赏入口；</p>'
            . '<p>3. 收款码图片：把你的支付宝/微信/QQ 收款码截图上传到图床，把图片地址填到下方即可，留空则不显示对应收款码。</p></small>');
        $form->addItem($div);

        $alipayImg = new Typecho_Widget_Helper_Form_Element_Text(
            'alipayImg', null, '', _t('支付宝收款码图片'), _t('支付宝收款码图片 URL（留空不显示）')
        );
        $form->addInput($alipayImg);

        $wechatImg = new Typecho_Widget_Helper_Form_Element_Text(
            'wechatImg', null, '', _t('微信收款码图片'), _t('微信收款码图片 URL（留空不显示）')
        );
        $form->addInput($wechatImg);

        $qqImg = new Typecho_Widget_Helper_Form_Element_Text(
            'qqImg', null, '', _t('QQ 收款码图片'), _t('QQ 收款码图片 URL（留空不显示）')
        );
        $form->addInput($qqImg);

        $tipText = new Typecho_Widget_Helper_Form_Element_Text(
            'tipText', null, '感谢你的支持！', _t('打赏提示语'), _t('弹窗中展示的感谢文案')
        );
        $form->addInput($tipText);

        $btnText = new Typecho_Widget_Helper_Form_Element_Text(
            'btnText', null, '打赏', _t('短代码按钮文字'), _t('文章内打赏按钮显示的文字（短代码未指定文字时使用）')
        );
        $form->addInput($btnText);

        $floatEnabled = new Typecho_Widget_Helper_Form_Element_Radio(
            'floatEnabled', array('1' => _t('开启'), '0' => _t('关闭')), '1',
            _t('悬浮打赏按钮'), _t('是否在前台页面右下角常驻一个悬浮打赏按钮')
        );
        $form->addInput($floatEnabled);

        $floatPosition = new Typecho_Widget_Helper_Form_Element_Select(
            'floatPosition',
            array(
                'right-bottom' => _t('右下角'),
                'left-bottom'  => _t('左下角'),
                'right-top'    => _t('右上角'),
                'left-top'     => _t('左上角'),
                'custom'       => _t('自定义'),
            ),
            'right-bottom',
            _t('悬浮按钮位置'),
            _t('悬浮打赏按钮在屏幕中的位置。选择「自定义」后，在下方填写定位样式')
        );
        $form->addInput($floatPosition);

        $floatCustomStyle = new Typecho_Widget_Helper_Form_Element_Text(
            'floatCustomStyle', null, '', _t('自定义定位样式'),
            _t('仅当位置选择「自定义」时生效。填写 CSS 定位，例如：<code>left: 50px; top: 200px;</code> 或 <code>right: 30px; bottom: 120px;</code>（仅支持 left/right/top/bottom + 数值 + px/%）')
        );
        $form->addInput($floatCustomStyle);

        $floatText = new Typecho_Widget_Helper_Form_Element_Text(
            'floatText', null, '赏', _t('悬浮按钮文字'), _t('悬浮打赏按钮上显示的文字（1-2 个字为佳）')
        );
        $form->addInput($floatText);
    }

    public static function personalConfig(Typecho_Widget_Helper_Form $form)
    {
    }

    /**
     * 解析文章内容，把短代码替换为打赏按钮。
     */
    public static function parse($content, $widget)
    {
        $btnText = self::getOption('btnText', '打赏');

        // 处理 {dashang}自定义文字{/dashang}
        $content = preg_replace_callback('/\{dashang\}([\s\S]*?)\{\/dashang\}/i', function ($m) use ($btnText) {
            $text = trim($m[1]);
            if ($text === '') {
                $text = $btnText;
            }
            return self::renderButton($text);
        }, $content);

        // 处理简写 {dashang}
        $content = preg_replace('/\{dashang\}/i', self::renderButton($btnText), $content);

        return $content;
    }

    /**
     * 前台 footer：注入悬浮按钮、样式、脚本与配置。
     */
    public static function footer()
    {
        $options = Typecho_Widget::widget('Widget_Options');
        $plugUrl = $options->pluginUrl;

        $floatEnabled = self::getOption('floatEnabled', '1');
        $floatPosition = self::getOption('floatPosition', 'right-bottom');
        $floatCustomStyle = self::getOption('floatCustomStyle', '');
        $floatText = self::getOption('floatText', '赏');
        $tipText = self::getOption('tipText', '感谢你的支持！');

        // 收款码列表（含值的才注入；图片 URL 与收款链接均原样传入，由前端判断渲染）
        $qrcodes = array();
        foreach (array('alipay' => 'alipayImg', 'wechat' => 'wechatImg', 'qq' => 'qqImg') as $key => $field) {
            $url = trim((string)self::getOption($field, ''));
            if ($url !== '') {
                $qrcodes[$key] = $url;
            }
        }

        $cfg = json_encode(array(
            'qrcodes' => $qrcodes,
            'tip'     => $tipText,
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        echo '<link rel="stylesheet" href="' . $plugUrl . '/dashang/assets/css/dashang.css">';
        echo '<script>window.__DASHANG__=' . $cfg . ';</script>';
        echo '<script src="' . $plugUrl . '/dashang/assets/js/qrcode.min.js"></script>';
        echo '<script src="' . $plugUrl . '/dashang/assets/js/dashang.js"></script>';

        if ($floatEnabled !== '0') {
            $floatHtml = htmlspecialchars($floatText, ENT_QUOTES, 'UTF-8');
            if ($floatPosition === 'custom') {
                $safeStyle = self::sanitizePositionStyle($floatCustomStyle);
                $styleAttr = $safeStyle !== '' ? ' style="' . $safeStyle . '"' : ' style="right:20px;bottom:90px;"';
                echo '<span class="dashang-float-wrap"' . $styleAttr . '>'
                    . '<button type="button" class="dashang-float" id="dashang-float">' . $floatHtml . '</button>'
                    . '</span>';
            } else {
                echo '<span class="dashang-float-wrap dashang-float-' . $floatPosition . '">'
                    . '<button type="button" class="dashang-float" id="dashang-float">' . $floatHtml . '</button>'
                    . '</span>';
            }
        }
    }

    /**
     * 过滤自定义定位样式，仅允许 left/right/top/bottom + 数值 + px/%，
     * 防止注入 url()、javascript: 等危险 CSS。
     */
    private static function sanitizePositionStyle(string $style): string
    {
        $style = trim($style);
        if ($style === '') {
            return '';
        }
        if (preg_match('/^(?:\s*(?:left|right|top|bottom)\s*:\s*-?\d+(?:\.\d+)?(?:px|%)?\s*;?\s*)+$/i', $style)) {
            return $style;
        }
        return '';
    }

    /**
     * 渲染短代码打赏按钮（包裹在相对定位容器中，便于 popover 定位）。
     */
    private static function renderButton(string $text): string
    {
        return '<span class="dashang-wrap">'
            . '<button type="button" class="dashang-btn" data-dashang>'
            . htmlspecialchars($text, ENT_QUOTES, 'UTF-8')
            . '</button>'
            . '</span>';
    }

    /**
     * 读取配置项（带默认值）。
     */
    private static function getOption(string $name, $default = '')
    {
        try {
            $opt = Typecho_Widget::widget('Widget_Options')->plugin('dashang');
            $val = isset($opt->$name) ? $opt->$name : null;
            return ($val === null || $val === '') ? $default : $val;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
