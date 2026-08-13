<?php

declare(strict_types=1);

namespace OCA\Asyntai\Listener;

use OCA\Asyntai\Config;
use OCP\AppFramework\Http\Events\BeforeLoginTemplateRenderedEvent;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\AppFramework\Services\IInitialState;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Util;

/**
 * Puts the loader script on the page.
 *
 * Nextcloud fires BeforeLoginTemplateRenderedEvent for the login screen and
 * BeforeTemplateRenderedEvent for every other page, including public share
 * pages. This listener handles both, so one class covers the whole site.
 *
 * @template-implements IEventListener<Event>
 */
class AddWidgetListener implements IEventListener
{
    public function __construct(
        private Config $config,
        private IInitialState $initialState,
    ) {
    }

    public function handle(Event $event): void
    {
        if ($event instanceof BeforeLoginTemplateRenderedEvent) {
            // The login screen has no user, so it counts as a public page.
            $this->addWidget(false);

            return;
        }

        if ($event instanceof BeforeTemplateRenderedEvent) {
            $this->addWidget($event->isLoggedIn());
        }
    }

    private function addWidget(bool $loggedIn): void
    {
        if (!$this->config->shouldShow($loggedIn)) {
            return;
        }

        $this->initialState->provideInitialState('config', [
            'widgetId' => $this->config->getWidgetId(),
            'scriptUrl' => $this->config->getScriptUrl(),
        ]);

        Util::addScript(Config::APP_ID, 'asyntai-loader');
    }
}
