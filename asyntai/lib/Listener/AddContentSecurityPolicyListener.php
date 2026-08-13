<?php

declare(strict_types=1);

namespace OCA\Asyntai\Listener;

use OCA\Asyntai\Config;
use OCP\AppFramework\Http\EmptyContentSecurityPolicy;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Security\CSP\AddContentSecurityPolicyEvent;

/**
 * Opens the content security policy just wide enough for the chat.
 *
 * Nextcloud blocks every outside address by default, which is right. Without
 * this the widget draws itself but cannot reach the Asyntai service, so it
 * shows an empty window. Only the two Asyntai addresses are added, and only
 * while the chat is switched on.
 *
 * @template-implements IEventListener<Event>
 */
class AddContentSecurityPolicyListener implements IEventListener
{
    /** Where the chat sends questions and gets answers. */
    private const API_ORIGIN = 'https://asyntai.com';

    public function __construct(private Config $config)
    {
    }

    public function handle(Event $event): void
    {
        if (!$event instanceof AddContentSecurityPolicyEvent) {
            return;
        }

        if ($this->config->getWidgetId() === '') {
            return;
        }

        $origins = [self::API_ORIGIN];

        // The administrator may point the app at another copy of the widget.
        $scriptOrigin = self::originOf($this->config->getScriptUrl());
        if ($scriptOrigin !== '' && !in_array($scriptOrigin, $origins, true)) {
            $origins[] = $scriptOrigin;
        }

        $policy = new EmptyContentSecurityPolicy();

        foreach ($origins as $origin) {
            $policy->addAllowedScriptDomain($origin);
            $policy->addAllowedConnectDomain($origin);
            $policy->addAllowedImageDomain($origin);
            $policy->addAllowedMediaDomain($origin);
            $policy->addAllowedFontDomain($origin);
        }

        $event->addPolicy($policy);
    }

    /** "https://widget.asyntai.com/static/js/x.js" becomes "https://widget.asyntai.com". */
    public static function originOf(string $url): string
    {
        $parts = parse_url($url);

        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }

        $origin = $parts['scheme'] . '://' . $parts['host'];

        if (!empty($parts['port'])) {
            $origin .= ':' . $parts['port'];
        }

        return $origin;
    }
}
