# Tests

These tests run against a real Nextcloud in Docker. They were used to build the
app, and they all pass on Nextcloud 34.0.2.

No password is typed anywhere. The HTTP test only visits pages that need no sign
in. Everything that concerns signed in users is checked by asking the app
directly, inside the server.

## Prepare

Start a Nextcloud and install the app:

```
docker compose up -d
docker cp asyntai <container>:/var/www/html/custom_apps/
docker exec <container> chown -R www-data:www-data /var/www/html/custom_apps/asyntai
docker exec -u www-data <container> php occ app:enable asyntai
```

Copy the two PHP tests into the server root:

```
docker cp tests/test_config.php        <container>:/var/www/html/test_config.php
docker cp tests/test_settings_page.php <container>:/var/www/html/test_settings_page.php
```

## Run

| Command | What it proves |
| --- | --- |
| `docker exec -u www-data -w /var/www/html <container> php test_config.php` | Widget ID reading, script address handling, and who sees the chat. 23 checks. |
| `docker exec -u www-data -w /var/www/html <container> php test_settings_page.php` | The settings screen draws, escapes rubbish, and saves. 25 checks. |
| `python test_pages.py` | Real pages over HTTP load the widget, and stop loading it when the settings say so. 10 checks. |

Point the tests at another installation with environment variables:

```
NC_URL=http://localhost:8096
NC_CONTAINER=nextcloud-nextcloud-1
NC_SETTLE=4
```

`NC_SETTLE` is how long the test waits after changing a setting from the command
line. Nextcloud keeps app settings in APCu, and APCu is not shared between the
command line and the web server, so a change needs a moment to reach the pages.
An administrator using the settings page does not wait, because that runs inside
the web server itself.

## After changing lib/AppInfo/Application.php

Nextcloud caches which listeners an app registers. Copying the file is not
enough and the old code keeps running with no error. Run:

```
docker exec -u www-data <container> php occ app:disable asyntai
docker exec -u www-data <container> php occ app:enable asyntai
```

## Checking info.xml

The app store validates `appinfo/info.xml` against a published schema. Check it
before submitting:

```
curl -s https://apps.nextcloud.com/schema/apps/info.xsd -o info.xsd
php -r '$d = new DOMDocument(); $d->load("asyntai/appinfo/info.xml"); var_dump($d->schemaValidate("info.xsd"));'
```
