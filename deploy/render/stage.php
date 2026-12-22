<?php
// Настройка тестового стенда при каждом старте: пароль admin и строка виджета в шаблоне. Повторный запуск безопасен.
if (PHP_SAPI !== 'cli' || getenv('FLAZER_STAGE') !== 'staging') {
    exit(1);
}
require '/var/www/html/config.core.php';
require MODX_CORE_PATH . 'model/modx/modx.class.php';
$modx = new modX();
$modx->initialize('mgr');

// 1. Пароль администратора — из секрета MODX_ADMIN_PASSWORD
$password = (string)getenv('MODX_ADMIN_PASSWORD');
if (strlen($password) < 16) {
    throw new RuntimeException('MODX_ADMIN_PASSWORD must be at least 16 characters');
}
$admin = $modx->getObject(\MODX\Revolution\modUser::class, ['username' => 'admin']);
if (!$admin) {
    throw new RuntimeException('User admin not found');
}
if (!$admin->passwordMatches($password)) {
    $admin->set('password', $password);
    if (!$admin->save()) {
        throw new RuntimeException('Cannot set admin password');
    }
    echo "Admin password updated.\n";
}

// 2. Виджет: та же строка, что пойдёт в шаблон на GoDaddy. Прежний загрузчик из scripts.js выключается флагом.
$begin = '<!-- ai-widget:begin -->';
$end = '<!-- ai-widget:end -->';
$block = $begin . "\n\t<script>window.__flazerAiWidgetLoaded=true</script>\n";
$url = trim((string)getenv('AI_WIDGET_URL'));
if ($url !== '') {
    if (!preg_match('~^https?://[^\s"\'<>]+$~D', $url)) {
        throw new RuntimeException('AI_WIDGET_URL must be an absolute URL');
    }
    $siteOrigin = trim((string)getenv('AI_WIDGET_SITE_ORIGIN'));
    if ($siteOrigin !== '' && !preg_match('~^https?://[A-Za-z0-9.:-]+$~D', $siteOrigin)) {
        throw new RuntimeException('AI_WIDGET_SITE_ORIGIN must be an origin');
    }
    $block .= "\t" . '<script src="' . $url . '"' . ($siteOrigin !== '' ? ' data-site-origin="' . $siteOrigin . '"' : '') . " defer></script>\n";
}
$block .= $end . "\n";
$placed = 0;
foreach ($modx->getCollection(\MODX\Revolution\modTemplate::class) as $template) {
    $old = (string)$template->get('content');
    $new = preg_replace('~' . preg_quote($begin, '~') . '.*?' . preg_quote($end, '~') . '\n?~s', '', $old);
    $pos = strripos($new, '</body>');
    if ($pos === false) {
        continue;
    }
    $new = substr($new, 0, $pos) . $block . substr($new, $pos);
    $placed++;
    if ($new !== $old) {
        $template->set('content', $new);
        if (!$template->save()) {
            throw new RuntimeException('Cannot update template ' . $template->get('id'));
        }
    }
}
if (!$placed) {
    throw new RuntimeException('No template with </body>');
}
$modx->cacheManager->refresh();
echo "Stage ready: {$placed} template(s), widget " . ($url !== '' ? $url : 'off') . ".\n";
