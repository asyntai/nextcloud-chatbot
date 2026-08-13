<?php

declare(strict_types=1);

namespace OCA\Asyntai\Settings;

use OCA\Asyntai\Config;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\Settings\ISettings;

class AdminSettings implements ISettings
{
    public function __construct(private Config $config)
    {
    }

    public function getForm(): TemplateResponse
    {
        return new TemplateResponse(Config::APP_ID, 'admin', [
            'widget_id' => $this->config->getWidgetId(),
            'script_url' => $this->config->getRawScriptUrl(),
            'default_script_url' => Config::DEFAULT_SCRIPT_URL,
            'show_logged_in' => $this->config->showForLoggedIn(),
            'show_public' => $this->config->showOnPublicPages(),
        ]);
    }

    public function getSection(): string
    {
        return Config::APP_ID;
    }

    public function getPriority(): int
    {
        return 50;
    }
}
