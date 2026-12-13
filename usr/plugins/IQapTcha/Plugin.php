<?php
/**
 * IQapTcha 评论滑动解锁
 * 
 * @package IQapTcha
 * @author 一昇Benjamin
 * @version 1.1.2
 * @link http://www.byends.com
 */
class IQapTcha_Plugin implements Typecho_Plugin_Interface
{
    /**
     * 激活插件方法,如果激活失败,直接抛出异常
     * 
     * @access public
     * @return void
     * @throws Typecho_Plugin_Exception
     */
    public static function activate()
    {    
        Typecho_Plugin::factory('Widget_Feedback')->comment = array('IQapTcha_Plugin', 'filter');
        Typecho_Plugin::factory('Widget_Archive')->header = array('IQapTcha_Plugin', 'headerScript');
        Typecho_Plugin::factory('Widget_Archive')->footer = array('IQapTcha_Plugin', 'footerScript');
        
        Helper::addRoute('iQapTcha4tyepcho', '/'.self::getCheckStr('slug'), 'IQapTcha_Plugin');
        
		return _t('评论滑动解锁插件启用成功，请配置 评论滑动解锁 相关项');
    }
    
    /**
     * 禁用插件方法,如果禁用失败,直接抛出异常
     * 
     * @static
     * @access public
     * @return void
     * @throws Typecho_Plugin_Exception
     */
    public static function deactivate()
    {
    	Helper::removeRoute('iQapTcha4tyepcho');
    }
    
    public static function execute()
    {
    	$aResponse['code'] = false;
    	$options = Helper::options();
    	$iQapTchaOpt = $options->plugin('IQapTcha');
    	$action = self::getCheckStr('action');
    	$req = Typecho_Request::getInstance();
    	
    	if ( !$req->isAjax() || !$req->isPost() || !$req->is('action='.$action) ) {
    		$msg = $iQapTchaOpt->opt_lock_txt;
    		$aResponse['msg'] = $msg;
    	}
    	else{
    		$aResponse['code'] = true;
    		$msg = $iQapTchaOpt->opt_unlock_txt;
    		$aResponse['msg'] = $msg;
    		
    		@session_start();
    		$_SESSION[$action] = $req->get('iQaptcha');
    	}
    	
    	echo json_encode($aResponse);
    	exit;
    }
    
    
    /**
     * 获取插件配置面板
     * 
     * @access public
     * @param Typecho_Widget_Helper_Form $form 配置面板
     * @return void
     */
    public static function config(Typecho_Widget_Helper_Form $form)
	{
		//IQapTcha 配置
		$opt_admin_unlock = new Typecho_Widget_Helper_Form_Element_Radio('opt_admin_unlock', array("true" => "是", "false" => "否"), "false", _t('博主是否无须上锁'), '若选择 【是】，博主登录后 IQapTcha 将不再显示，且不进行相应的 session 检验');
		$form->addInput($opt_admin_unlock);
		
		$opt_autoSubmit = new Typecho_Widget_Helper_Form_Element_Radio('opt_autoSubmit', array("true" => "是", "false" => "否"), "false", _t('解锁后立即提交评论'), '若选择 【是】，IQapTcha 解锁后将立即自动提交评论');
		$form->addInput($opt_autoSubmit);
		
		$opt_lock_txt = new Typecho_Widget_Helper_Form_Element_Text('opt_lock_txt', NULL, '发表评论前，请滑动滚动条解锁', _t('IQapTcha 解锁前的提示'));
		$form->addInput( $opt_lock_txt->addRule('required', _t('IQapTcha 解锁前的提示不能为空')) );
		
		$opt_unlock_txt = new Typecho_Widget_Helper_Form_Element_Text('opt_unlock_txt', NULL, '已解锁，可以发表评论了', _t('IQapTcha 解锁后的提示'));
		$form->addInput( $opt_unlock_txt->addRule('required', _t('IQapTcha 解锁后的提示不能为空')) );
		
		$opt_autoRevert = new Typecho_Widget_Helper_Form_Element_Radio('opt_autoRevert', array("true" => "是", "false" => "否"), "true", _t('滚动条是否自动回滚'), '在拖动 IQapTcha 滚动条中途释放时，滚动条是否自动回滚');
		$form->addInput($opt_autoRevert);
		
		$opt_disabledSubmit = new Typecho_Widget_Helper_Form_Element_Radio('opt_disabledSubmit', array("false" => "是", "true" => "否"), "false", _t('提交按钮是否可用'), 'IQapTcha 未解锁时，评论提交按钮是否可用');
		$form->addInput($opt_disabledSubmit);
		
		//屏蔽IP操作
        $opt_ip = new Typecho_Widget_Helper_Form_Element_Radio('opt_ip', array("none" => "无动作", "waiting" => "标记为待审核", "spam" => "标记为垃圾", "abandon" => "评论失败"), "abandon",
			_t('屏蔽IP操作'), "如果评论发布者的IP在屏蔽IP段，将执行该操作");
        $form->addInput($opt_ip);
        
        $opt_ip_txt = new Typecho_Widget_Helper_Form_Element_Text('opt_ip_txt', NULL, '你的IP已被管理员屏蔽！', _t('屏蔽IP后的提示'), _t('仅当屏蔽IP操作为 【评论失败】 时有效'));
        $form->addInput( $opt_ip_txt->addRule('required', _t('屏蔽IP后的提示不能为空')) );

        $wordsIp = new Typecho_Widget_Helper_Form_Element_Textarea('words_ip', NULL, "0.0.0.0",
			_t('屏蔽IP'), _t('多条IP请用换行符隔开<br />支持用*号匹配IP段，如：192.168.*.*'));
        $form->addInput($wordsIp);
        
		//非中文评论操作
        $opt_nocn = new Typecho_Widget_Helper_Form_Element_Radio('opt_nocn', array("none" => "无动作", "waiting" => "标记为待审核", "spam" => "标记为垃圾", "abandon" => "评论失败"), "abandon",
			_t('非中文评论操作'), "如果评论中不包含中文，则强行按该操作执行");
        $form->addInput($opt_nocn);
        
        $opt_nocn_txt = new Typecho_Widget_Helper_Form_Element_Text('opt_nocn_txt', NULL, '评论内容不能少于2个汉字！', _t('非中文评论的提示'), _t('仅当非中文评论操作为 【评论失败】 时有效'));
        $form->addInput( $opt_nocn_txt->addRule('required', _t('非中文评论的提示不能为空')) );
        
		//禁止词汇操作
        $opt_ban = new Typecho_Widget_Helper_Form_Element_Radio('opt_ban', array("none" => "无动作", "waiting" => "标记为待审核", "spam" => "标记为垃圾", "abandon" => "评论失败"), "abandon",
			_t('禁止词汇操作'), "如果评论中包含禁止词汇列表中的词汇，将执行该操作");
        $form->addInput($opt_ban);
		
        $opt_ban_txt = new Typecho_Widget_Helper_Form_Element_Text('opt_ban_txt', NULL, '评论内容包含禁止词汇！', _t('禁止词汇后的提示'), _t('仅当禁止词汇操作为 【评论失败】 时有效'));
        $form->addInput( $opt_ban_txt->addRule('required', _t('禁止词汇后的提示不能为空')) );
        
        $words_ban = new Typecho_Widget_Helper_Form_Element_Textarea('words_ban', NULL, "fuck\n操你妈\n[url\n[/url]",
			_t('禁止词汇'), _t('多条词汇请用换行符隔开'));
        $form->addInput($words_ban);
		
        //感词汇操作
        $opt_chk = new Typecho_Widget_Helper_Form_Element_Radio('opt_chk', array("none" => "无动作", "waiting" => "标记为待审核", "spam" => "标记为垃圾", "abandon" => "评论失败"), "abandon",
			_t('敏感词汇操作'), "如果评论中包含敏感词汇列表中的词汇，将执行该操作");
        $form->addInput($opt_chk);

        $opt_chk_txt = new Typecho_Widget_Helper_Form_Element_Text('opt_chk_txt', NULL, '评论内容包含敏感词汇！', _t('包含敏感词汇的提示'), _t('仅当敏感词汇操作为 【评论失败】 时有效'));
        $form->addInput( $opt_chk_txt->addRule('required', _t('包含敏感词汇的提示不能为空')) );
        
        $words_chk = new Typecho_Widget_Helper_Form_Element_Textarea('words_chk', NULL, "http://",
			_t('敏感词汇'), _t('多条词汇请用换行符隔开<br />注意：如果词汇同时出现于禁止词汇，则执行禁止词汇操作'));
        $form->addInput($words_chk);
	}
    
    /**
     * 个人用户的配置面板
     * 
     * @access public
     * @param Typecho_Widget_Helper_Form $form
     * @return void
     */
    public static function personalConfig(Typecho_Widget_Helper_Form $form){}

    /**
     * 自定义 header
     *
     * @access public
     * @return void
     */
    /**
     * 安全地判断当前是否为文章/页面页。
     * 路由级 404（如 /admin、不存在的路径）下 Widget_Archive 处于 404 状态，
     * 直接调用 is('single') 可能抛致命错误，导致 header 输出中断、页面白屏。
     * 这里隔离异常，出错时按“非文章页”处理（404 页本就不需要评论验证码）。
     *
     * @return bool
     */
    private static function isSingleSafely()
    {
        try {
            return (bool) Typecho_Widget::widget('Widget_Archive')->is('single');
        } catch (Throwable $e) {
            return false;
        } catch (Exception $e) {
            return false;
        }
    }

    public static function headerScript()
    {
        try {
            $user = Typecho_Widget::widget('Widget_User');
                $options = Helper::options();
                $iQapTchaOpt = $options->plugin('IQapTcha');

                if ($iQapTchaOpt->opt_admin_unlock == 'false' || !($user->hasLogin() && $user->pass('administrator'))) {

                    $pluginUrl = Typecho_Common::url('IQapTcha/static', $options->pluginUrl);
                    // 主题未加载 jQuery 时从 CDN 引入（滑动解锁依赖 jQuery）
                    echo "<script type=\"text/javascript\">window.jQuery || document.write('<script src=\"https://cdn.staticfile.org/jquery/1.8.3/jquery.min.js\"><\\/script>');</script>\n";
                    echo '<link rel="stylesheet" type="text/css" media="all" href="'.$pluginUrl.'/QapTcha.jquery.css" />'."\n";
                    // 评论提示弹窗样式（契合主题配色）
                    echo <<<EOT
<style>
.iqap-dialog-mask{position:fixed;inset:0;background:rgba(15,23,42,.45);-webkit-backdrop-filter:blur(4px);backdrop-filter:blur(4px);z-index:99999;display:flex;align-items:center;justify-content:center;animation:iqap-fade .2s ease}
.iqap-dialog{background:#fff;color:#111827;border-radius:14px;padding:26px 22px 22px;max-width:340px;width:88%;text-align:center;box-shadow:0 20px 50px rgba(0,0,0,.18);animation:iqap-pop .22s ease}
.iqap-dialog-icon{width:46px;height:46px;margin:0 auto 14px;border-radius:50%;background:rgba(57,197,187,.12);display:flex;align-items:center;justify-content:center;font-size:22px}
.iqap-dialog-msg{font-size:15px;line-height:1.7;margin:0 0 20px;word-break:break-word;color:#374151}
.iqap-dialog-btn{display:inline-block;padding:9px 34px;background:var(--device-accent,#39C5BB);color:#fff;border:none;border-radius:999px;font-size:14px;cursor:pointer;transition:opacity .15s,transform .15s}
.iqap-dialog-btn:hover{opacity:.85}
.iqap-dialog-btn:active{transform:scale(.97)}
.dark .iqap-dialog{background:#1f2937;color:#e5e7eb;box-shadow:0 20px 50px rgba(0,0,0,.55)}
.dark .iqap-dialog-msg{color:#d1d5db}
.dark .iqap-dialog-icon{background:rgba(57,197,187,.18)}
@keyframes iqap-fade{from{opacity:0}to{opacity:1}}
@keyframes iqap-pop{from{opacity:0;transform:scale(.92)}to{opacity:1;transform:scale(1)}}
</style>
EOT;
                }
        } catch (Throwable $e) {
            // 任何异常都不应中断页面渲染
        } catch (Exception $e) {
            // 兼容 PHP 5：同上
        }
    }
    
    /**
     * 自定义 footer
     *
     * @access public
     * @return void
     */
    public static function footerScript()
    {
    	try {
    		$user = Typecho_Widget::widget('Widget_User');
    		$options = Helper::options();
    		$iQapTchaOpt = $options->plugin('IQapTcha');
    		
    		if( $iQapTchaOpt->opt_admin_unlock == 'false' || !($user->hasLogin() && $user->pass('administrator'))) {
    		
	    		$pluginUrl = Typecho_Common::url('IQapTcha/static', $options->pluginUrl);
	    		$url = Typecho_Router::url('iQapTcha4tyepcho', array(), $options->index);
	    		$action = self::getCheckStr('action');
	    		
	    		// 前端预校验配置（仅当对应操作为"评论失败"时前端拦截弹窗）
	    		$precheck = array(
	    			'lockMsg' => $iQapTchaOpt->opt_lock_txt,
	    			'nocn' => $iQapTchaOpt->opt_nocn == 'abandon',
	    			'nocnMsg' => $iQapTchaOpt->opt_nocn_txt,
	    			'ban' => $iQapTchaOpt->opt_ban == 'abandon',
	    			'banWords' => array_values(array_filter(array_map('trim', explode("\n", (string) $iQapTchaOpt->words_ban)))),
	    			'banMsg' => $iQapTchaOpt->opt_ban_txt,
	    			'chk' => $iQapTchaOpt->opt_chk == 'abandon',
	    			'chkWords' => array_values(array_filter(array_map('trim', explode("\n", (string) $iQapTchaOpt->words_chk)))),
	    			'chkMsg' => $iQapTchaOpt->opt_chk_txt,
	    		);
	    		$precheckJson = json_encode($precheck, JSON_UNESCAPED_UNICODE);
	    		
	    		$script = <<<EOT
\n<script type="text/javascript" src="{$pluginUrl}/jquery-ui.js"></script>
<script type="text/javascript" src="{$pluginUrl}/QapTcha.jquery.js"></script>
<script>
(function($){
    var _pre = {$precheckJson};
    // 美观弹窗（全局一次）
    window._iqapTip = function(msg) {
        var _mask = document.createElement('div');
        _mask.className = 'iqap-dialog-mask';
        _mask.innerHTML = '<div class="iqap-dialog"><div class="iqap-dialog-icon">\u26a0\ufe0f</div><div class="iqap-dialog-msg"></div><button class="iqap-dialog-btn">知道了</button></div>';
        _mask.querySelector('.iqap-dialog-msg').textContent = msg;
        function _close() { if (_mask.parentNode) _mask.parentNode.removeChild(_mask); }
        _mask.querySelector('.iqap-dialog-btn').onclick = _close;
        _mask.addEventListener('click', function(e) { if (e.target === _mask) _close(); });
        document.body.appendChild(_mask);
    };
    // 初始化滑动条（支持 PJAX 重新初始化）
    var _initQapTcha = function() {
        var _q = $('#QapTcha');
        if (!_q.length) {
            $('#comment-form textarea[name="text"]').parent().before('<div id="QapTcha"></div>');
            _q = $('#QapTcha');
        }
        if (!_q.length || _q.data('iqap-ready')) { return; }
        _q.data('iqap-ready', true);
        _q.QapTcha({
            txtLock : '{$iQapTchaOpt->opt_lock_txt}',
            txtUnlock : '{$iQapTchaOpt->opt_unlock_txt}',
            disabledSubmit : {$iQapTchaOpt->opt_disabledSubmit},
            autoRevert: {$iQapTchaOpt->opt_autoRevert},
            autoSubmit : {$iQapTchaOpt->opt_autoSubmit},
            url : '{$url}',
            action  : '{$action}'
        });
        // 触摸拖拽支持（修复原 jquery.ui.touch.js 的 getElementsByClassName bug + 时序问题）
        if ('ontouchstart' in window && !_q.data('iqap-touch')) {
            _q.data('iqap-touch', true);
            _q.on('touchstart touchmove touchend', function(e) {
                var _o = e.originalEvent, _t = _o.changedTouches[0] || _o.touches[0];
                if (!_t) { return; }
                var _map = { touchstart: 'mousedown', touchmove: 'mousemove', touchend: 'mouseup' };
                var _type = _map[e.type];
                if (!_type) { return; }
                var _me = new MouseEvent(_type, { bubbles: true, cancelable: true, clientX: _t.clientX, clientY: _t.clientY, screenX: _t.screenX, screenY: _t.screenY, button: 0 });
                try {
                    Object.defineProperty(_me, 'pageX', { value: (_t.pageX !== undefined ? _t.pageX : _t.clientX) });
                    Object.defineProperty(_me, 'pageY', { value: (_t.pageY !== undefined ? _t.pageY : _t.clientY) });
                } catch (_e) {}
                _t.target.dispatchEvent(_me);
                e.preventDefault();
            });
        }
    };
    $(document).ready(_initQapTcha);
    document.addEventListener('netsuko:pjax:ready', _initQapTcha);
    // 预校验（事件委托，PJAX 后仍有效）
    if (_pre && !window._iqapPrebound) {
        window._iqapPrebound = true;
        $(document).on('submit', '#comment-form', function() {
            if (!$.trim($('input[name="iQapTcha"]').val() || '')) {
                window._iqapTip(_pre.lockMsg);
                return false;
            }
            var _t = $.trim($('#comment-form textarea[name="text"]').val() || '');
            if (_pre.nocn) {
                var _m = _t.match(/[\u4e00-\u9fa5]/g);
                if (!_m || _m.length < 2) { window._iqapTip(_pre.nocnMsg); return false; }
            }
            if (_pre.ban && _pre.banWords) {
                for (var _i = 0; _i < _pre.banWords.length; _i++) {
                    if (_pre.banWords[_i] && _t.indexOf(_pre.banWords[_i]) >= 0) { window._iqapTip(_pre.banMsg); return false; }
                }
            }
            if (_pre.chk && _pre.chkWords) {
                for (var _i = 0; _i < _pre.chkWords.length; _i++) {
                    if (_pre.chkWords[_i] && _t.indexOf(_pre.chkWords[_i]) >= 0) { window._iqapTip(_pre.chkMsg); return false; }
                }
            }
        });
    }
})(jQuery)
</script>
EOT;
    			echo $script;
    		}
        } catch (Throwable $e) {
            // 任何异常都不应中断页面渲染
        } catch (Exception $e) {
            // 兼容 PHP 5：同上
        }

    }
    
    /**
     * 评论过滤器
     * 
     */
    public static function filter($comment, $post)
    {
    	$user = Typecho_Widget::widget('Widget_User');
        $options = Helper::options();
		$iQapTchaOpt = $options->plugin('IQapTcha');
		$opt = 'none';
		$error = '';
		$action = self::getCheckStr('action');
		$req = Typecho_Request::getInstance();
		
		//登录检测，session 检测
		if( $iQapTchaOpt->opt_admin_unlock == 'false' || !($user->hasLogin() && $user->pass('administrator'))) {
			@session_start();
			if (!isset($_SESSION[$action]) || !$_SESSION[$action] || !$req->is('iQapTcha='.$_SESSION[$action]) ) {
				throw new Typecho_Widget_Exception($iQapTchaOpt->opt_lock_txt);
			}
		}

		//屏蔽IP段处理（命中后不再覆盖，优先级最高）
		if ($iQapTchaOpt->opt_ip != "none" && 'none' == $opt) {
			if (IQapTcha_Plugin::checkIp($iQapTchaOpt->words_ip, $comment['ip'])) {
				$error = $iQapTchaOpt->opt_ip_txt;
				$opt = $iQapTchaOpt->opt_ip;
			}
		}
		//纯英文评论处理
		if ($iQapTchaOpt->opt_nocn != "none" && 'none' == $opt) {
			$result = preg_match_all("/[\x{4e00}-\x{9fa5}]/u", $comment['text'], $txt);
			if ($result < 2) {
				$error = $iQapTchaOpt->opt_nocn_txt;
				$opt = $iQapTchaOpt->opt_nocn;
			}
		}
		//检查禁止词汇（优先于敏感词汇）
		if ($iQapTchaOpt->opt_ban != "none" && 'none' == $opt) {
			if (IQapTcha_Plugin::checkIn($iQapTchaOpt->words_ban, $comment['text'])) {
				$error = $iQapTchaOpt->opt_ban_txt;
				$opt = $iQapTchaOpt->opt_ban;
			}
		}
		//检查敏感词汇
		if ($iQapTchaOpt->opt_chk != "none" && 'none' == $opt) {
			if (IQapTcha_Plugin::checkIn($iQapTchaOpt->words_chk, $comment['text'])) {
				$error = $iQapTchaOpt->opt_chk_txt;
				$opt = $iQapTchaOpt->opt_chk;
			}
		}

		//执行操作
		if ($opt == "abandon") {
			Typecho_Cookie::set('__typecho_remember_text', $comment['text']);
            throw new Typecho_Widget_Exception($error);
		}
		else if ($opt == "spam") {
			$comment['status'] = 'spam';
		}
		else if ($opt == "waiting") {
			$comment['status'] = 'waiting';
		}
		
		Typecho_Cookie::delete('__typecho_remember_text');
        return $comment;
    }
	
    /**
     * 获取 安全检测 字符串
     * @param string $type
     * @return string
     */
    private static function getCheckStr($type)
    {
    	$options = Helper::options();
    	switch ($type) {
    		case 'slug':
    			$chkStr = md5($options->siteUrl.'_slug_iQapTcha4tyepcho_admin_');
    			break;
    		case 'action':
    			$chkStr = md5($options->siteUrl.'_action_iQapTcha4tyepcho_');
    			break;
    		default:
    			$chkStr = '';
    			break;
    	}
    	
    	return $chkStr;
    }
    
    /**
     * 检查$str中是否含有$wordsStr中的词汇
     * 
     */
	private static function checkIn($wordsStr, $str)
	{
		$wordsStr = trim((string) $wordsStr);
		if ('' === $wordsStr) {
			return false;
		}
		$words = explode("\n", $wordsStr);
		foreach ($words as $word) {
			$word = trim($word);
			if ('' !== $word && false !== strpos($str, $word)) {
				return true;
			}
		}
		return false;
	}

    /**
     * 检查$ip中是否在$wordsIp的IP段中
     * 
     */
	private static function checkIp($wordsIp, $ip)
	{
		$wordsIp = trim((string) $wordsIp);
		if ('' === $wordsIp) {
			return false;
		}
		$words = explode("\n", $wordsIp);
		foreach ($words as $word) {
			$word = trim($word);
			if ('' === $word) {
				continue;
			}
			if (false !== strpos($word, '*')) {
				$pattern = "/^" . str_replace(['.', '*'], ['\.', '\d{1,3}'], $word) . "$/";
				if (preg_match($pattern, $ip)) {
					return true;
				}
			} else {
				if ($word === $ip) {
					return true;
				}
			}
		}
		return false;
	}
}
