# Asyntai AI Chatbot for Nextcloud

Adds the Asyntai AI assistant to every page of a Nextcloud.

A small chat button sits in the corner. Users click it and ask a question in
their own words. The assistant answers from your own content, in more than 80
languages. Typical use is an internal help desk: "how do I share a folder with
someone outside the company", "where is the travel policy", "who do I ask for a
new laptop".

- Tested on Nextcloud 34.0.2. Declares support for Nextcloud 28 to 34.
- English and German administration texts.
- Licence AGPL-3.0, the same family as Nextcloud.

## What the administrator controls

Go to **Administration settings > Asyntai AI Chatbot**.

| Setting | Effect |
| --- | --- |
| Asyntai widget ID | The chat is on when this holds a valid ID. Empty means off. You can paste the whole snippet from the Asyntai dashboard; the app keeps only the ID. |
| Show to users who are logged in | Controls the normal Nextcloud interface. |
| Show on the login screen and on public share pages | Controls the pages a visitor can reach without an account. |
| Script address (optional) | For a self hosted copy of the widget. Empty means the standard address. |

## Install

From the Nextcloud App Store: search for **Asyntai AI Chatbot** and press
Enable. Then open the settings and paste your widget ID. You find the ID at
[asyntai.com](https://asyntai.com) under **Setup & Integration**. There is a
free plan.

To install by hand, copy the `asyntai` folder into `custom_apps/` and run:

```
php occ app:enable asyntai
```

## How it works

The app adds one small loader script to the page. The script waits for the page
to finish drawing, then fetches the widget. Nextcloud is drawn first, so page
speed does not change. The script runs once per tab.

Nextcloud itself never talks to Asyntai. Only the browser does, and only after
the page has loaded. The app sends no file, no user name and no Nextcloud data.

## Files

```
asyntai/
  appinfo/info.xml                                 app id, version, settings
  appinfo/routes.php                               the save route
  lib/Config.php                                   settings, and the rules for reading them
  lib/AppInfo/Application.php                      registers the three listeners
  lib/Listener/AddWidgetListener.php               puts the loader on the page
  lib/Listener/AddContentSecurityPolicyListener.php opens the policy for the two Asyntai addresses
  lib/Settings/AdminSection.php                    the entry in the settings menu
  lib/Settings/AdminSettings.php                   the settings screen
  lib/Controller/SettingsController.php            saves the settings
  templates/admin.php                              the settings form
  js/asyntai-loader.js                             loads the widget after the page load event
  js/asyntai-admin.js                              the settings screen
  css/asyntai-admin.css
  l10n/de.json, l10n/de.js                         German
```

## Notes for developers

Three Nextcloud rules shape this code. Each one was found by testing.

1. **Two events, not one.** Nextcloud fires `BeforeLoginTemplateRenderedEvent`
   for the login screen and `BeforeTemplateRenderedEvent` for every other page,
   including public share pages. An app that listens to only one of them misses
   half the site.
2. **The content security policy blocks the widget.** Nextcloud refuses every
   outside address by default. Without `AddContentSecurityPolicyListener` the
   chat draws itself and then fails silently, because it cannot reach the
   service. Only the two Asyntai addresses are opened, and only while the chat
   is switched on.
3. **App registration is cached.** After changing `Application.php` you must run
   `occ app:disable asyntai && occ app:enable asyntai`. Copying the file is not
   enough, and the old code keeps running with no error message.

App settings also live in APCu, which is not shared between the command line
and the web server. A setting changed with `occ` reaches the pages a second or
two later. Settings changed on the settings page apply at once, because that
runs inside the web server.

## Support

hello@asyntai.com
