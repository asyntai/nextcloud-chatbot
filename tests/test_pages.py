"""Checks which Nextcloud pages load the Asyntai widget, over real HTTP.

Runs against a real Nextcloud in Docker. It only visits pages that need no
sign in, so no password is typed anywhere. The rules that apply to signed in
users are covered by test_config.php, which asks the app directly.
"""

import base64
import json
import os
import re
import subprocess
import sys
import time
import urllib.parse
import urllib.request
from http.cookiejar import CookieJar

BASE = os.environ.get("NC_URL", "http://localhost:8096")
CONTAINER = os.environ.get("NC_CONTAINER", "nextcloud-nextcloud-1")
WIDGET_ID = "asyntai_000000000000"
SETTLE_SECONDS = float(os.environ.get("NC_SETTLE", "4"))

failures = []


def check(name, ok):
    print(("  OK   " if ok else "  FAIL ") + name)
    if not ok:
        failures.append(name)


def occ(*args):
    """Runs an occ command, the way an administrator would."""
    return subprocess.run(
        ["docker", "exec", "-u", "www-data", CONTAINER, "php", "occ", *args],
        capture_output=True, text=True,
    ).stdout.strip()


def set_value(key, value):
    if value == "":
        occ("config:app:delete", "asyntai", key)
    else:
        occ("config:app:set", "asyntai", key, "--value=" + value)
    # Nextcloud keeps app settings in APCu, and APCu is not shared between the
    # command line and the web server. A change made here needs a moment to
    # reach the pages. An administrator using the settings page does not wait,
    # because that runs inside the web server itself.
    time.sleep(SETTLE_SECONDS)


def get(path):
    with urllib.request.urlopen(BASE + path) as response:
        return response.read().decode("utf-8", "replace")


def widget_state(html):
    """Returns the config the page hands to the browser, or None."""
    match = re.search(r'id="initial-state-asyntai-config"[^>]*value="([^"]*)"', html)
    if not match:
        return None
    return json.loads(base64.b64decode(match.group(1)).decode())


def loads_widget(html):
    return "asyntai-loader" in html and widget_state(html) is not None


print("A visitor who is not logged in")
set_value("widget_id", WIDGET_ID)
set_value("show_logged_in", "yes")
set_value("show_public", "yes")

login_page = get("/login")
check("the login screen loads the widget", loads_widget(login_page))
state = widget_state(login_page)
check("the widget ID is handed over", state and state.get("widgetId") == WIDGET_ID)
check("the standard script address is used",
      state and state.get("scriptUrl") == "https://widget.asyntai.com/static/js/chat-widget.js")

print("Switching the public audience off")
set_value("show_public", "no")
check("the login screen no longer shows it", not loads_widget(get("/login")))
set_value("show_public", "yes")
check("switching it back on brings it back", loads_widget(get("/login")))

print("Bad or missing settings")
set_value("show_public", "yes")
set_value("widget_id", "")
check("no widget ID means no widget", not loads_widget(get("/login")))

set_value("widget_id", "not-a-real-id")
check("a bad widget ID means no widget", not loads_widget(get("/login")))

set_value("widget_id", WIDGET_ID)
set_value("script_url", "https://cdn.example.com/w.js")
state = widget_state(get("/login"))
check("an own script address is used", state and state.get("scriptUrl") == "https://cdn.example.com/w.js")

set_value("script_url", "javascript:alert(1)")
state = widget_state(get("/login"))
check("a dangerous script address is refused",
      state and state.get("scriptUrl") == "https://widget.asyntai.com/static/js/chat-widget.js")

# Leave the installation ready for the browser test, and put the cache back.
set_value("script_url", "")
set_value("widget_id", WIDGET_ID)
set_value("show_logged_in", "yes")
set_value("show_public", "yes")

print()
if failures:
    print("%d TEST(S) FAILED" % len(failures))
    sys.exit(1)
print("ALL TESTS PASSED")
