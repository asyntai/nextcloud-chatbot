<?php

declare(strict_types=1);

namespace OCA\Asyntai\AppInfo;

use OCA\Asyntai\Config;
use OCA\Asyntai\Listener\AddContentSecurityPolicyListener;
use OCA\Asyntai\Listener\AddWidgetListener;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\Security\CSP\AddContentSecurityPolicyEvent;
use OCP\AppFramework\Http\Events\BeforeLoginTemplateRenderedEvent;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;

class Application extends App implements IBootstrap
{
    public const APP_ID = Config::APP_ID;

    public function __construct(array $params = [])
    {
        parent::__construct(self::APP_ID, $params);
    }

    public function register(IRegistrationContext $context): void
    {
        // Nextcloud fires two different events. The login screen has its own,
        // and every other page, including public share pages, uses the general
        // one. Both go to the same listener.
        $context->registerEventListener(BeforeTemplateRenderedEvent::class, AddWidgetListener::class);
        $context->registerEventListener(BeforeLoginTemplateRenderedEvent::class, AddWidgetListener::class);

        // Nextcloud blocks outside addresses by default. Without this the chat
        // draws itself but cannot reach the service.
        $context->registerEventListener(AddContentSecurityPolicyEvent::class, AddContentSecurityPolicyListener::class);
    }

    public function boot(IBootContext $context): void
    {
    }
}
