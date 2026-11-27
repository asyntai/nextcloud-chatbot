<?php

declare(strict_types=1);

/**
 * Renders the administration screen and checks what it contains.
 *
 * This avoids signing in over HTTP, so no password is typed anywhere.
 */

require_once '/var/www/html/lib/base.php';

use OCA\Asyntai\Config;
use OCA\Asyntai\Settings\AdminSection;
use OCA\Asyntai\Settings\AdminSettings;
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

$before = [
    'id' => $config->getWidgetId(),
    'url' => $config->getRawScriptUrl(),
    'logged_in' => $config->showForLoggedIn(),
    'public' => $config->showOnPublicPages(),
];

$config->setWidgetId('asyntai_000000000000');
$config->setScriptUrl('');
$config->setShowForLoggedIn(true);
$config->setShowOnPublicPages(false);

echo "The section in the settings menu\n";
/** @var AdminSection $section */
$section = Server::get(AdminSection::class);
check('it has the app id', $section->getID() === 'asyntai');
check('it has a name', $section->getName() !== '');
check('it has an icon', $section->getIcon() !== '');

echo "The settings screen\n";
/** @var AdminSettings $settings */
$settings = Server::get(AdminSettings::class);
check('it belongs to the right section', $settings->getSection() === 'asyntai');

$html = $settings->getForm()->render();

check('the widget ID field is there', str_contains($html, 'id="asyntai-widget-id"'));
check('the script address field is there', str_contains($html, 'id="asyntai-script-url"'));
check('the members tick is there', str_contains($html, 'id="asyntai-show-logged-in"'));
check('the public tick is there', str_contains($html, 'id="asyntai-show-public"'));
check('the save button is there', str_contains($html, 'id="asyntai-save"'));
check('the stored ID is shown', str_contains($html, 'asyntai_000000000000'));
check('the members tick is on', preg_match('/id="asyntai-show-logged-in"[^>]*checked/', $html) === 1);
check('the public tick is off', preg_match('/id="asyntai-show-public"[^>]*checked/', $html) !== 1);
check('there is a support contact', str_contains($html, 'hello@asyntai.com'));

echo "Escaping\n";
$config->setWidgetId('"><script>alert(1)</script>');
$dirty = $settings->getForm()->render();
check('a rejected ID is not written into the page', !str_contains($dirty, '<script>alert(1)'));
check('and the field ends up empty', preg_match('/id="asyntai-widget-id"[^>]*value=""/', $dirty) === 1);

echo "Saving from the screen\n";
/** @var \OCA\Asyntai\Controller\SettingsController $controller */
$controller = Server::get(\OCA\Asyntai\Controller\SettingsController::class);

$saved = $controller->save(
    '<script src="https://widget.asyntai.com/static/js/chat-widget.js" data-asyntai-id="asyntai_000000000000" async></script>',
    'https://cdn.example.com/w.js',
    false,
    true
)->getData();

check('a pasted snippet becomes a plain ID', $saved['widgetId'] === 'asyntai_000000000000');
check('an own script address is kept', $saved['scriptUrl'] === 'https://cdn.example.com/w.js');
check('the members tick is stored off', $config->showForLoggedIn() === false);
check('the public tick is stored on', $config->showOnPublicPages() === true);
check('nothing was rejected', $saved['widgetIdRejected'] === false);

$saved = $controller->save('drop table users', '', true, true)->getData();
check('a bad ID is refused', $saved['widgetId'] === '');
check('and the screen is told about it', $saved['widgetIdRejected'] === true);
check('an empty address is left empty', $saved['scriptUrl'] === '');

$saved = $controller->save('', '', true, true)->getData();
check('clearing the field switches the chat off', $config->getWidgetId() === '');
check('clearing is not reported as an error', $saved['widgetIdRejected'] === false);

// Put the installation back the way it was.
$config->setWidgetId($before['id']);
$config->setScriptUrl($before['url']);
$config->setShowForLoggedIn($before['logged_in']);
$config->setShowOnPublicPages($before['public']);

echo "\n" . ($failures === 0 ? "ALL TESTS PASSED\n" : "$failures TEST(S) FAILED\n");
exit($failures === 0 ? 0 : 1);
