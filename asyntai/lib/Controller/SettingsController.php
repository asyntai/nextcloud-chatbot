<?php

declare(strict_types=1);

namespace OCA\Asyntai\Controller;

use OCA\Asyntai\Config;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\AuthorizedAdminSetting;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCP\Settings\IDelegatedSettings;

class SettingsController extends Controller
{
    public function __construct(
        string $appName,
        IRequest $request,
        private Config $config,
    ) {
        parent::__construct($appName, $request);
    }

    /**
     * Stores the settings. Only an administrator may call this: the attribute
     * below ties the route to the admin settings page.
     */
    #[AuthorizedAdminSetting(settings: \OCA\Asyntai\Settings\AdminSettings::class)]
    public function save(
        string $widgetId = '',
        string $scriptUrl = '',
        bool $showLoggedIn = true,
        bool $showPublic = true,
    ): DataResponse {
        $cleanWidgetId = $this->config->setWidgetId($widgetId);
        $cleanScriptUrl = $this->config->setScriptUrl($scriptUrl);
        $this->config->setShowForLoggedIn($showLoggedIn);
        $this->config->setShowOnPublicPages($showPublic);

        return new DataResponse([
            'widgetId' => $cleanWidgetId,
            'scriptUrl' => $cleanScriptUrl,
            'showLoggedIn' => $showLoggedIn,
            'showPublic' => $showPublic,
            // True when something was typed but nothing usable came out of it.
            'widgetIdRejected' => trim($widgetId) !== '' && $cleanWidgetId === '',
        ]);
    }
}
