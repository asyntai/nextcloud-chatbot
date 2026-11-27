<?php

declare(strict_types=1);

/**
 * Checks the rules of the app against a real Nextcloud.
 *
 * Run it inside the container:
 *   docker exec -u www-data <container> php /var/www/html/custom_apps/asyntai/../../tests/test_config.php
 * or copy it to /var/www/html and run it from there.
 */

require_once '/var/www/html/lib/base.php';

use OCA\Asyntai\Config;
use OCP\Server;

$failures = 0;

function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? '  OK   ' : '  FAIL ') . $name . "\n";
    if (!$ok) {
        $failures++;
    }
}

/** @var Config $config */
$config = Server::get(Config::class);

echo "Reading a widget ID\n";
check('a bare ID', Config::readWidgetId('asyntai_000000000000') === 'asyntai_000000000000');
check('an ID with spaces around it', Config::readWidgetId('  asyntai_000000000000 ') === 'asyntai_000000000000');
check('the whole dashboard snippet', Config::readWidgetId(
    '<script src="https://widget.asyntai.com/static/js/chat-widget.js" data-asyntai-id="asyntai_000000000000" async></script>'
) === 'asyntai_000000000000');
check('nothing', Config::readWidgetId('') === '');
check('rubbish', Config::readWidgetId('not-an-id') === '');
check('a wrong prefix', Config::readWidgetId('other_000000000000') === '');
check('an ID that is too short', Config::readWidgetId('asyntai_12') === '');
check('a snippet holding a bad ID', Config::readWidgetId('<script data-asyntai-id="evil id"></script>') === '');

echo "Reading a script address\n";
check('nothing gives the standard address', Config::normalizeScriptUrl('') === Config::DEFAULT_SCRIPT_URL);
check('a dangerous address is refused', Config::normalizeScriptUrl('javascript:alert(1)') === Config::DEFAULT_SCRIPT_URL);
check('a plain address is kept', Config::normalizeScriptUrl('https://cdn.example.com/w.js') === 'https://cdn.example.com/w.js');

echo "Who sees the chat\n";

// Remember what the installation had, and put it back at the end.
$before = [
    Config::KEY_WIDGET_ID => $config->getWidgetId(),
    Config::KEY_SCRIPT_URL => $config->getRawScriptUrl(),
    'logged_in' => $config->showForLoggedIn(),
    'public' => $config->showOnPublicPages(),
];

$config->setWidgetId('asyntai_000000000000');

$config->setShowForLoggedIn(true);
$config->setShowOnPublicPages(true);
check('both on: a member sees it', $config->shouldShow(true));
check('both on: a visitor sees it', $config->shouldShow(false));

$config->setShowForLoggedIn(false);
check('members off: a member does not see it', !$config->shouldShow(true));
check('members off: a visitor still sees it', $config->shouldShow(false));

$config->setShowForLoggedIn(true);
$config->setShowOnPublicPages(false);
check('public off: a visitor does not see it', !$config->shouldShow(false));
check('public off: a member still sees it', $config->shouldShow(true));

$config->setShowOnPublicPages(true);
$config->setWidgetId('');
check('no ID: nobody sees it', !$config->shouldShow(true) && !$config->shouldShow(false));

$config->setWidgetId('rubbish');
check('a bad ID: nobody sees it', !$config->shouldShow(true) && !$config->shouldShow(false));

echo "Storing settings\n";
$config->setWidgetId('  asyntai_000000000000  ');
check('the stored ID is cleaned', $config->getWidgetId() === 'asyntai_000000000000');
$config->setScriptUrl('');
check('an empty address falls back to the standard one', $config->getScriptUrl() === Config::DEFAULT_SCRIPT_URL);
check('and the field itself stays empty', $config->getRawScriptUrl() === '');

// Put the installation back the way it was.
$config->setWidgetId($before[Config::KEY_WIDGET_ID]);
$config->setScriptUrl($before[Config::KEY_SCRIPT_URL]);
$config->setShowForLoggedIn($before['logged_in']);
$config->setShowOnPublicPages($before['public']);

echo "\n" . ($failures === 0 ? "ALL TESTS PASSED\n" : "$failures TEST(S) FAILED\n");
exit($failures === 0 ? 0 : 1);
