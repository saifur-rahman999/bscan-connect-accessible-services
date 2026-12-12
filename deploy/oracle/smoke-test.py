"""Exercise the staging gateway and mail flows with isolated test data."""

import base64
import http.cookiejar
import json
import re
import ssl
import sys
import time
from urllib.error import HTTPError
from urllib.parse import urlencode, urlsplit
from urllib.request import HTTPSHandler, HTTPCookieProcessor, Request, build_opener, urlopen


BASE = "https://localhost:18443"
INBOX = "http://127.0.0.1:18025/api/v1"
EMAIL = "staging-tester@example.test"
PASSWORD = "staging-fixture-only-password"
NEW_PASSWORD = "recovered-fixture-only-password"
GATEWAY = base64.b64encode(b"tester:staging-gateway-fixture").decode()

context = ssl.create_default_context(cafile=sys.argv[1])
client = build_opener(HTTPSHandler(context=context), HTTPCookieProcessor(http.cookiejar.CookieJar()))


def open_site(path, fields=None, expected=200):
    headers = {"Authorization": f"Basic {GATEWAY}"}
    body = None
    if fields is not None:
        headers["Content-Type"] = "application/x-www-form-urlencoded"
        body = urlencode(fields).encode()

    try:
        response = client.open(Request(BASE + path, data=body, headers=headers), timeout=10)
    except HTTPError as error:
        response = error
    with response:
        assert response.status == expected, (path.split("?")[0], response.status, expected)
        return response.read().decode(), urlsplit(response.url).path


def post_form(form_path, action_path, **fields):
    form, _ = open_site(form_path)
    token = re.search(r'name="_token" value="([^"]+)"', form)
    assert token, "CSRF token missing"
    return open_site(action_path, {"_token": token[1], **fields})


def find_mail_link(subject, pattern):
    for _ in range(30):
        with urlopen(f"{INBOX}/messages", timeout=5) as response:
            messages = json.load(response)["messages"]
        for message in messages:
            if message["Subject"] != subject:
                continue
            with urlopen(f"{INBOX}/message/{message['ID']}", timeout=5) as response:
                body = json.load(response)["Text"]
            match = re.search(pattern, body)
            assert match, f"Expected a staging link in {subject}"
            return match[1]
        time.sleep(1)
    raise AssertionError(f"Fixture email was not delivered for {subject}")


try:
    urlopen(BASE + "/en", context=context, timeout=10)
except HTTPError as error:
    assert error.code == 401
    error.close()
else:
    raise AssertionError("The staging gateway accepted an anonymous request")

assert "Computer skills course" in open_site("/en")[0]
assert "কী সেবা চান" in open_site("/bn")[0]
open_site("/.env", expected=404)
open_site("/composer.json", expected=404)
_, path = post_form("/en/sign-up", "/en/sign-up", name="Staging fixture", email=EMAIL,
                    password=PASSWORD, password_confirmation=PASSWORD)
assert path == "/en/account"

verify = find_mail_link("Verify your email address",
                        re.escape(BASE) + r"(/en/account/verify/\d+/[a-f0-9]{40}\?expires=\d+&signature=[a-f0-9]{64})")
assert "Your email address is verified." in open_site(verify)[0]
post_form("/en/account", "/en/sign-out")

post_form("/en/forgot-password", "/en/forgot-password", email=EMAIL)
reset = find_mail_link("Reset your B-SCAN Connect password",
                       re.escape(BASE) + r"(/en/reset-password/[a-f0-9]{64}\?email=staging-tester%40example\.test)")
token = urlsplit(reset).path.rsplit("/", 1)[-1]
_, path = post_form(reset, "/en/reset-password", token=token, email=EMAIL, password=NEW_PASSWORD,
                    password_confirmation=NEW_PASSWORD)
assert path == "/en/sign-in"
_, path = post_form("/en/sign-in", "/en/sign-in", identity="member", email=EMAIL, password=NEW_PASSWORD)
assert path == "/en/account"
print("Private HTTPS gateway, bilingual listings, verification, and password recovery passed")
