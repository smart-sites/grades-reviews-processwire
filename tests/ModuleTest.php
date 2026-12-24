<?php

/**
 * Runs the module inside a real ProcessWire core, with no database:
 * PROCESSWIRE_CORE=/path/to/processwire/wire/core php tests/ModuleTest.php
 */

namespace ProcessWire;

$core = getenv('PROCESSWIRE_CORE');

if (!$core || !is_file($core . '/ProcessWire.php')) {
    echo 'Set PROCESSWIRE_CORE to the wire/core folder of a ProcessWire download.' . PHP_EOL;
    exit(2);
}

define('PROCESSWIRE', 300);
spl_autoload_register(static function (string $class) use ($core): void {
    if (strpos($class, 'ProcessWire\\') === 0 && is_file($file = $core . '/' . substr($class, 12) . '.php')) {
        require_once $file;
    }
});
require_once $core . '/Interfaces.php';
require_once $core . '/Functions.php';
require __DIR__ . '/../GradesReviews.module.php';

$failures = 0;
$check = static function (string $name, bool $ok) use (&$failures): void {
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    $failures += $ok ? 0 : 1;
};
$loader = '<script src="https://app.grades.com/embed/widget.js" defer></script>';

$info = GradesReviews::getModuleInfo();
$check('module info', $info['title'] === 'Grades.com Reviews' && $info['autoload'] === true);

$module = new GradesReviews();
$check('module is a configurable ProcessWire module', $module instanceof Module && $module instanceof ConfigurableModule);
$check('nothing printed without settings', $module->render() === '');
$check('shortcode without settings prints nothing', $module->shortcodes('<body><p>[grades-widget]</p></body>') === '<body></body>');

$module->widgetCode = '<div data-grades-widget="grid" data-key="k" onclick="x()"></div><script src="https://example.com/evil.js"></script>';
$default = '<div class="grades-widget" data-grades-widget="grid" data-key="k"></div>';
$check('default widget drops scripts', $module->render() === $default . $loader);
$check('settings map', $module->render(['type' => 'list', 'key' => 'abc', 'theme' => 'dark'])
    === '<div class="grades-widget" data-grades-widget="list" data-key="abc" data-theme="dark"></div>' . $loader);
$check('embed code argument', str_contains($module->render('<div data-grades-widget="badge" data-key="k2"></div>'), 'data-grades-widget="badge" data-key="k2"'));

$page = $module->shortcodes('<html><body><p>[grades-widget]</p><div>[grades-widget type="pill"]</div>'
    . '<p>[grades-widget type=&quot;carousel&quot; key=&quot;abc&quot; theme=&quot;dark&quot;]</p></body></html>');
$check('default shortcode, paragraph removed', str_contains($page, '<body>' . $default . '<div>'));
$check('type alone uses the default key', str_contains($page, '<div><span class="grades-widget" data-grades-widget="pill" data-key="k"></span></div>'));
$check('encoded quotes from an editor', str_contains($page, '<div class="grades-widget" data-grades-widget="carousel" data-key="abc" data-theme="dark"></div>'));
$check('loader added once', substr_count($page, $loader) === 1 && str_contains($page, $loader . "\n</body>"));
$check('hostile shortcode values are escaped', !str_contains($module->shortcodes('<body>[grades-widget type="list" key="k" label="x&lt;script&gt;alert(1)&lt;/script&gt;"]</body>'), '<script>alert'));
$check('text without a shortcode is unchanged', $module->shortcodes('<body><p>Hi</p></body>') === '<body><p>Hi</p></body>');

echo $failures ? "$failures failed" . PHP_EOL : 'All passed' . PHP_EOL;
exit($failures ? 1 : 0);
