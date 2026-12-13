<?php
/**
 * AB MCP Bridge —— 给 WorkBuddy (MCP) 用的 Typecho / AB AI 工具入口
 *
 * 部署：放到 Typecho 根目录，与 config.inc.php 同级。
 *      访问地址 https://example.com/mcp-bridge.php
 *
 * 鉴权：Authorization: Bearer <TOKEN>
 *      TOKEN 写在下方 MCP_BRIDGE_TOKEN，或用环境变量 BLOG_MCP_TOKEN 覆盖。
 *
 * 协议：POST JSON
 *   {"action":"list"}                               -> 可用工具清单
 *   {"action":"tool","name":"list_posts","arguments":{"limit":5}}
 *   {"action":"tool","name":"create_post","arguments":{"title":"...","content":"..."}}
 *       写工具不会立即执行，返回 {ok:false, pending:true, token:"...", summary:"..."}
 *   {"action":"confirm","token":"..."}             -> 执行上一步待确认操作
 *
 * 安全：只透传 AdminBeautify_AI::runTool() 的白名单工具；不开放任意文件读写。
 */
header('Content-Type: application/json; charset=utf-8');

// ---- 密钥：优先环境变量，否则用下面的常量 ----
define('MCP_BRIDGE_TOKEN', 'CHANGE_ME_SET_BLOG_MCP_TOKEN_ENV');
$envToken = getenv('BLOG_MCP_TOKEN');
$token = ($envToken !== false && $envToken !== '') ? $envToken : MCP_BRIDGE_TOKEN;

function mcp_json($arr, $code = 200)
{
    http_response_code($code);
    echo json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ---- 鉴权 ----
$auth = isset($_SERVER['HTTP_AUTHORIZATION']) ? $_SERVER['HTTP_AUTHORIZATION'] : '';
if (!hash_equals('Bearer ' . $token, $auth)) {
    mcp_json(array('ok' => false, 'error' => 'unauthorized'), 401);
}

// ---- 引导 Typecho（config.inc.php 自身定义根目录常量并初始化 DB，勿重复 define）----
$root = dirname(__FILE__);
$config = $root . '/config.inc.php';
if (!is_file($config)) {
    mcp_json(array('ok' => false, 'error' => 'config.inc.php not found'), 500);
}
require_once $config;

// ---- CLI / Bridge 场景需手动注入类名兼容别名（Web 下由 Widget\Init 定义）----
if (!defined('__TYPECHO_CLASS_ALIASES__')) {
    define('__TYPECHO_CLASS_ALIASES__', array(
        'Typecho_Plugin_Interface'    => '\Typecho\Plugin\PluginInterface',
        'Typecho_Widget_Helper_Empty' => '\Typecho\Widget\Helper\EmptyClass',
        'Typecho_Db_Adapter_Mysql'    => '\Typecho\Db\Adapter\Mysqli',
        'Widget_Abstract'             => '\Widget\Base',
        'Widget_Abstract_Contents'    => '\Widget\Base\Contents',
        'Widget_Abstract_Comments'    => '\Widget\Base\Comments',
        'Widget_Abstract_Metas'       => '\Widget\Base\Metas',
        'Widget_Abstract_Options'     => '\Widget\Base\Options',
        'Widget_Abstract_Users'       => '\Widget\Base\Users',
        'Widget_Metas_Category_List'  => '\Widget\Metas\Category\Rows',
        'Widget_Contents_Page_List'   => '\Widget\Contents\Page\Rows',
        'Widget_Plugins_List'         => '\Widget\Plugins\Rows',
        'Widget_Themes_List'          => '\Widget\Themes\Rows',
        'Widget_Interface_Do'         => '\Widget\ActionInterface',
        'Widget_Do'                   => '\Widget\Action',
        'AutoP'                       => '\Utils\AutoP',
        'PasswordHash'                => '\Utils\PasswordHash',
        'Markdown'                    => '\Utils\Markdown',
        'HyperDown'                   => '\Utils\HyperDown',
        'Helper'                      => '\Utils\Helper',
        'Upgrade'                     => '\Utils\Upgrade'
    ));
}

// ---- 自动探测 AdminBeautify 插件目录 ----
function mcp_find_plugin_dir()
{
    $base = __TYPECHO_ROOT_DIR__ . __TYPECHO_PLUGIN_DIR__;
    $dirs = glob($base . '/*', GLOB_ONLYDIR);
    if (!$dirs) return '';
    foreach ($dirs as $d) {
        if (is_file($d . '/Ai.php') && is_file($d . '/Plugin.php')) {
            $src = @file_get_contents($d . '/Ai.php');
            if ($src !== false && strpos($src, 'class AdminBeautify_AI') !== false) {
                return $d;
            }
        }
    }
    return '';
}
$pluginDir = mcp_find_plugin_dir();
if ($pluginDir === '') {
    mcp_json(array('ok' => false, 'error' => 'AdminBeautify plugin not found'), 500);
}
require_once $pluginDir . '/Plugin.php';
require_once $pluginDir . '/Ai.php';

// ---- 修复：Bridge/CLI 场景未走 Widget\Init，Plugin::$plugin 静态属性为空，
//      导致 Plugin::export()['activated'] 为空，list_plugins 等工具误报所有插件未启用。
//      这里从 DB 的 options.plugins 读入并初始化，与 Web 流程 Widget\Init:105 等价。----
function mcp_init_plugins_from_db()
{
    try {
        $db = \Typecho\Db::get();
        $row = $db->fetchRow($db->select('value')->from('table.options')->where('name = ?', 'plugins'));
        if (!$row || !isset($row['value']) || $row['value'] === '') {
            return false;
        }
        $raw = (string) $row['value'];
        // 与 Widget\Options::tryDeserialize 保持一致（兼容 json / serialize 两种存储）
        $plugins = (strpos($raw, 'a:') === 0 || $raw === 'b:0;')
            ? @unserialize($raw)
            : json_decode($raw, true);
        if (!is_array($plugins)) {
            return false;
        }
        \Typecho\Plugin::init($plugins);
        return true;
    } catch (Exception $e) {
        return false;
    } catch (Throwable $e) {
        return false;
    }
}
mcp_init_plugins_from_db();

// ---- Bridge / CLI 场景没有浏览器会话，Widget_User 未登录会让 AdminBeautify
//      写工具的 currentUid() 返回 0 并拒绝执行。这里在已通过 Bearer 鉴权的前提下，
//      从 DB 取管理员身份注入 $_COOKIE 并预热用户组件，使自动化代理具备写权限。
//      仅本 bridge 文件生效，不修改上游 AdminBeautify 插件。----
$mcp_bridge_uid = 0;
function mcp_login_as_admin()
{
    global $mcp_bridge_uid;
    try {
        $db = \Typecho\Db::get();

        // Cookie 前缀：优先用 Typecho 已初始化好的前缀，否则按 siteUrl 计算
        $prefix = \Typecho\Cookie::getPrefix();
        if ($prefix === '') {
            $siteRow = $db->fetchRow($db->select('value')->from('table.options')
                ->where('name = ?', 'siteUrl'));
            $siteUrl = ($siteRow && isset($siteRow['value']) && (string) $siteRow['value'] !== '')
                ? (string) $siteRow['value'] : 'https://example.com';
            // 关键：bridge 未走 Widget\Init，Cookie 内部前缀为空；必须先设置，
            // 否则 Cookie::get('__typecho_uid') 读不到下面注入的带前缀 cookie 键。
            \Typecho\Cookie::setPrefix($siteUrl);
            $prefix = \Typecho\Cookie::getPrefix();
        }

        $admin = $db->fetchRow($db->select('uid', 'authCode')->from('table.users')
            ->where('`group` = ?', 'administrator')->limit(1));
        if (!$admin) {
            return false;
        }

        $mcp_bridge_uid = (int) $admin['uid'];
        $_COOKIE[$prefix . '__typecho_uid'] = (string) $mcp_bridge_uid;
        $_COOKIE[$prefix . '__typecho_authCode'] = \Typecho\Common::hash((string) $admin['authCode']);

        // 预热用户组件，确保后续 currentUid() 从组件池取到已登录实例
        \Typecho\Widget::widget('Widget_User');
        return true;
    } catch (Exception $e) {
        return false;
    } catch (Throwable $e) {
        return false;
    }
}
mcp_login_as_admin();

// ---- 自研扩展工具：发布文章（含分类/标签，自动创建不存在的 term）----
function mcp_pending_store($action, $title, $summary, array $params)
{
    global $mcp_bridge_uid;
    try {
        $token = function_exists('random_bytes') ? bin2hex(random_bytes(6)) : substr(md5(uniqid('', true)), 0, 12);
        $key = 'mcp-pending-' . (int) $mcp_bridge_uid . '-' . $token;
        $payload = json_encode(array(
            'action' => $action, 'title' => $title, 'summary' => $summary,
            'params' => $params, 'at' => time(),
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        AdminBeautify_Plugin::cardDataSave($key, $payload, 'user');
        return array('ok' => false, 'pending' => true, 'confirm' => array(
            'token' => $token, 'action' => $action, 'title' => $title, 'summary' => $summary,
        ));
    } catch (Throwable $e) {
        return array('ok' => false, 'error' => '创建待确认操作失败: ' . $e->getMessage());
    }
}

function mcp_pending_consume($token)
{
    global $mcp_bridge_uid;
    $key = 'mcp-pending-' . (int) $mcp_bridge_uid . '-' . $token;
    $res = AdminBeautify_Plugin::cardDataGet($key, 'user');
    if (!$res || empty($res['json'])) return null;
    AdminBeautify_Plugin::cardDataDelete($key, 'user');
    $row = $res['json'];
    if (is_string($row)) $row = @json_decode($row, true);
    if (!is_array($row) || empty($row['action'])) return array('error' => '操作数据异常', 'code' => 400);
    if (time() - (int) (isset($row['at']) ? $row['at'] : 0) > 900) return array('error' => '操作已过期', 'code' => 410);
    return $row;
}

function mcp_ensure_term($db, $type, $name)
{
    $name = trim((string) $name);
    if ($name === '') return 0;
    $row = $db->fetchRow($db->select('mid')->from('table.metas')
        ->where('type = ?', $type)->where('name = ?', $name)->limit(1));
    if ($row) return (int) $row['mid'];
    $slug = (string) \Typecho\Common::slugName($name);
    if ($slug === '') $slug = 'term-' . substr(md5($type . $name), 0, 12);
    return (int) $db->query($db->insert('table.metas')->rows(array(
        'name' => $name, 'slug' => $slug, 'type' => $type,
        'description' => '', 'count' => 0, 'order' => 0, 'parent' => 0,
    )));
}

function mcp_bump_term_count($db, $mid)
{
    if ($mid <= 0) return;
    $row = $db->fetchRow($db->select('count')->from('table.metas')->where('mid = ?', $mid));
    $count = $row ? (int) $row['count'] : 0;
    $db->query($db->update('table.metas')->rows(array('count' => $count + 1))->where('mid = ?', $mid));
}

function mcp_change_term_count($db, $mid, $delta)
{
    if ($mid <= 0) return;
    $row = $db->fetchRow($db->select('count')->from('table.metas')->where('mid = ?', $mid));
    $count = $row ? (int) $row['count'] : 0;
    $new = max(0, $count + (int) $delta);
    $db->query($db->update('table.metas')->rows(array('count' => $new))->where('mid = ?', $mid));
}

function mcp_set_post_terms_execute(array $args)
{
    try {
        $db = \Typecho\Db::get();

        $cids = array();
        if (isset($args['cids'])) {
            if (is_array($args['cids'])) {
                $cids = $args['cids'];
            } elseif (is_string($args['cids'])) {
                $cids = preg_split('/[,，\s]+/u', trim($args['cids']));
            }
        }
        $cids = array_values(array_unique(array_filter(array_map('intval', $cids), function ($x) { return $x > 0; })));
        if (empty($cids)) return array('error' => '缺少文章 ID', 'code' => 400);

        $catName = isset($args['category']) ? trim((string) $args['category']) : '';
        if ($catName === '') return array('error' => '分类名不能为空', 'code' => 400);
        $catMid = mcp_ensure_term($db, 'category', $catName);

        $tagNames = array();
        if (isset($args['tags'])) {
            if (is_array($args['tags'])) {
                $tagNames = $args['tags'];
            } elseif (is_string($args['tags'])) {
                $tagNames = preg_split('/[,，\s]+/u', trim($args['tags']));
            }
        }
        $tagNames = array_values(array_filter(
            array_map(function ($x) { return trim((string) $x); }, $tagNames),
            function ($x) { return $x !== ''; }
        ));
        $tagMids = array();
        foreach ($tagNames as $tn) {
            $tagMids[$tn] = mcp_ensure_term($db, 'tag', $tn);
        }

        $replace = isset($args['replaceCategory']) ? !empty($args['replaceCategory']) : true;
        $results = array();

        foreach ($cids as $cid) {
            $post = $db->fetchRow($db->select('cid', 'title')->from('table.contents')
                ->where('cid = ?', $cid)->where('type = ?', 'post')->limit(1));
            if (!$post) {
                $results[] = array('cid' => $cid, 'ok' => false, 'error' => '文章不存在');
                continue;
            }

            $rels = $db->fetchAll($db->select('mid')->from('table.relationships')->where('cid = ?', $cid));
            $existing = array();
            foreach ($rels as $rel) {
                $mid = (int) $rel['mid'];
                $meta = $db->fetchRow($db->select('type')->from('table.metas')->where('mid = ?', $mid)->limit(1));
                $existing[$mid] = $meta ? (string) $meta['type'] : '';
            }

            if ($replace) {
                foreach ($existing as $mid => $type) {
                    if ($type === 'category' && $mid !== $catMid) {
                        $db->query($db->delete('table.relationships')->where('cid = ?', $cid)->where('mid = ?', $mid));
                        mcp_change_term_count($db, $mid, -1);
                        unset($existing[$mid]);
                    }
                }
            }

            if (!isset($existing[$catMid])) {
                $db->query($db->insert('table.relationships')->rows(array('cid' => $cid, 'mid' => $catMid)));
                mcp_change_term_count($db, $catMid, 1);
                $existing[$catMid] = 'category';
            }

            foreach ($tagMids as $tn => $mid) {
                if (!isset($existing[$mid])) {
                    $db->query($db->insert('table.relationships')->rows(array('cid' => $cid, 'mid' => $mid)));
                    mcp_change_term_count($db, $mid, 1);
                    $existing[$mid] = 'tag';
                }
            }

            $results[] = array('cid' => $cid, 'title' => $post['title'], 'ok' => true,
                'category' => $catName, 'tags' => $tagNames);
        }

        return array('ok' => true, 'count' => count($results), 'results' => $results);
    } catch (Throwable $e) {
        return array('error' => $e->getMessage(), 'code' => 500);
    }
}

function mcp_create_post_with_terms_execute(array $args)
{
    try {
        $title = isset($args['title']) ? trim((string) $args['title']) : '';
        $content = isset($args['content']) ? (string) $args['content'] : '';
        if ($title === '') return array('error' => '标题不能为空', 'code' => 400);
        if (trim($content) === '') return array('error' => '正文不能为空', 'code' => 400);

        $db = \Typecho\Db::get();
        $now = time();
        $uid = isset($GLOBALS['mcp_bridge_uid']) ? (int) $GLOBALS['mcp_bridge_uid'] : 0;
        $status = !empty($args['publish']) ? 'publish' : 'draft';
        $slug = (string) \Typecho\Common::slugName($title);
        if ($slug === '') $slug = 'post-' . $now;
        $text = (0 === strpos($content, '<!--markdown-->')) ? $content : '<!--markdown-->' . $content;

        $cid = (int) $db->query($db->insert('table.contents')->rows(array(
            'title' => $title, 'slug' => $slug, 'text' => $text,
            'type' => 'post', 'status' => $status, 'authorId' => $uid,
            'created' => $now, 'modified' => $now,
            'allowComment' => '1', 'allowPing' => '1', 'allowFeed' => '1',
        )));
        if ($cid <= 0) return array('error' => '文章写入失败', 'code' => 500);

        $catName = isset($args['category']) ? trim((string) $args['category']) : '';
        $catMid = $catName !== '' ? mcp_ensure_term($db, 'category', $catName) : 0;
        if ($catMid > 0) {
            $db->query($db->insert('table.relationships')->rows(array('cid' => $cid, 'mid' => $catMid)));
            mcp_bump_term_count($db, $catMid);
        }

        $tagNames = array();
        if (isset($args['tags'])) {
            if (is_array($args['tags'])) {
                $tagNames = $args['tags'];
            } elseif (is_string($args['tags'])) {
                $tagNames = preg_split('/[,，\s]+/u', trim($args['tags']));
            }
        }
        $tagNames = array_values(array_filter(
            array_map(function ($x) { return trim((string) $x); }, $tagNames),
            function ($x) { return $x !== ''; }
        ));
        foreach ($tagNames as $tn) {
            $mid = mcp_ensure_term($db, 'tag', $tn);
            if ($mid > 0) {
                $db->query($db->insert('table.relationships')->rows(array('cid' => $cid, 'mid' => $mid)));
                mcp_bump_term_count($db, $mid);
            }
        }

        return array(
            'ok' => true, 'cid' => $cid, 'title' => $title, 'status' => $status,
            'category' => $catName, 'tags' => $tagNames, 'markdown' => true,
        );
    } catch (Throwable $e) {
        return array('error' => $e->getMessage(), 'code' => 500);
    }
}

// ---- 工具白名单：read 只读，write 走 pending 确认 ----
$READ_TOOLS = array(
    'get_site_stats', 'list_posts', 'list_plugins', 'search_store_plugins',
    'get_page_context', 'search_posts', 'get_post_content', 'list_comments',
    'list_terms', 'list_pages', 'get_site_options', 'list_users',
    'get_plugin_config', 'list_skills', 'read_skill', 'picup_status',
    'picup_list_backup_records', 'picup_get_file_links', 'picup_migrate_preview',
);
$WRITE_TOOLS = array(
    'create_post', 'update_post', 'delete_post', 'update_plugin_setting',
    'install_plugin', 'toggle_plugin', 'remove_plugin', 'batch_replace_in_posts',
    'moderate_comments', 'create_term', 'update_site_option',
    'update_plugin_config', 'patch_plugin_json', 'picup_migrate_batch',
    'picup_migrate_file', 'picup_enable_backup', 'create_post_with_terms', 'set_post_terms',
);

// ---- 解析请求 ----
$raw = @file_get_contents('php://input');
if ($raw === '' || $raw === false) {
    $raw = json_encode($_POST);
}
$in = json_decode($raw, true);
if (!is_array($in)) {
    mcp_json(array('ok' => false, 'error' => 'invalid JSON body'), 400);
}
$action = isset($in['action']) ? (string)$in['action'] : '';

if ($action === 'list') {
    mcp_json(array(
        'ok' => true,
        'read' => $READ_TOOLS,
        'write' => $WRITE_TOOLS,
    ));
}

if ($action === 'tool') {
    $name = isset($in['name']) ? (string)$in['name'] : '';
    $args = isset($in['arguments']) && is_array($in['arguments']) ? $in['arguments'] : array();
    if (!in_array($name, $READ_TOOLS, true) && !in_array($name, $WRITE_TOOLS, true)) {
        mcp_json(array('ok' => false, 'error' => 'tool not allowed: ' . $name), 403);
    }
    if ($name === 'create_post_with_terms') {
        $tagPreview = isset($args['tags'])
            ? (is_array($args['tags']) ? implode('、', $args['tags']) : (string) $args['tags'])
            : '';
        $r = mcp_pending_store(
            'create_post_with_terms',
            '发布文章（含分类标签）',
            '创建文章《' . (isset($args['title']) ? (string) $args['title'] : '') . '》'
                . (!empty($args['category']) ? '，分类「' . (string) $args['category'] . '」' : '')
                . ($tagPreview !== '' ? '，标签「' . $tagPreview . '」' : ''),
            $args
        );
        mcp_json(array('ok' => true, 'tool' => $name, 'result' => $r));
    }
    if ($name === 'set_post_terms') {
        $cidsPreview = isset($args['cids'])
            ? (is_array($args['cids']) ? implode('、', $args['cids']) : (string) $args['cids'])
            : '';
        $tagsPreview = isset($args['tags'])
            ? (is_array($args['tags']) ? implode('、', $args['tags']) : (string) $args['tags'])
            : '';
        $r = mcp_pending_store(
            'set_post_terms',
            '批量调整文章分类标签',
            '把文章 ' . $cidsPreview . ' 移入分类「' . (isset($args['category']) ? (string) $args['category'] : '') . '」并打上标签「' . $tagsPreview . '」',
            $args
        );
        mcp_json(array('ok' => true, 'tool' => $name, 'result' => $r));
    }
    $res = AdminBeautify_AI::runTool($name, $args);
    // runTool 返回 JSON 字符串；写工具返回的是 pending 摘要，原样透传给上层展示给用户
    $decoded = json_decode($res, true);
    mcp_json(array('ok' => true, 'tool' => $name, 'result' => $decoded !== null ? $decoded : $res));
}

if ($action === 'confirm') {
    $ctoken = isset($in['token']) ? (string)$in['token'] : '';
    if (!preg_match('/^[a-f0-9]{8,32}$/', $ctoken)) {
        mcp_json(array('ok' => false, 'error' => 'invalid token'), 400);
    }
    $uid = isset($GLOBALS['mcp_bridge_uid']) ? (int) $GLOBALS['mcp_bridge_uid'] : 0;
    // 优先处理自研 bridge 的 pending（如 create_post_with_terms）
    $mcpRow = mcp_pending_consume($ctoken);
    if ($mcpRow !== null) {
        if (isset($mcpRow['error'])) {
            mcp_json(array('ok' => false, 'result' => $mcpRow));
        }
        $mcpAction = isset($mcpRow['action']) ? (string) $mcpRow['action'] : '';
        $mcpParams = isset($mcpRow['params']) && is_array($mcpRow['params']) ? $mcpRow['params'] : array();
        if ($mcpAction === 'create_post_with_terms') {
            $res = mcp_create_post_with_terms_execute($mcpParams);
            $ok = !isset($res['error']);
            mcp_json(array('ok' => $ok, 'result' => array(
                'ok' => $ok,
                'data' => $res,
                'message' => $ok
                    ? '已创建文章《' . (isset($mcpParams['title']) ? $mcpParams['title'] : '') . '》（' . (!empty($mcpParams['publish']) ? '已发布' : '草稿') . '，ID ' . (isset($res['cid']) ? $res['cid'] : '') . '）'
                    : $res['error'],
            )));
        }
        if ($mcpAction === 'set_post_terms') {
            $res = mcp_set_post_terms_execute($mcpParams);
            $ok = !isset($res['error']);
            mcp_json(array('ok' => $ok, 'result' => array(
                'ok' => $ok,
                'data' => $res,
                'message' => $ok
                    ? '已调整 ' . (isset($res['count']) ? $res['count'] : 0) . ' 篇文章的分类/标签'
                    : $res['error'],
            )));
        }
        mcp_json(array('ok' => false, 'result' => array('error' => '不支持的自研操作: ' . $mcpAction)));
    }
    $res = AdminBeautify_AI::executeConfirmed($uid, $ctoken);
    mcp_json(array('ok' => !isset($res['error']), 'result' => $res));
}

mcp_json(array('ok' => false, 'error' => 'unknown action'), 400);
