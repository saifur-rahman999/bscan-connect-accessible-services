import re
from html import unescape
import unittest
from pathlib import Path

from http_workflow import Client


ACCOUNT = "/en/account"
SIGN_IN = "/en/sign-in"
SIGN_UP = "/en/sign-up"
SERVICE = "/en/services/1"
EMAIL = "directory-flow@example.test"
PASSWORD = "account-test-only-passphrase"
RESET_PASSWORD = "updated-test-only-passphrase"


class AccountWorkflowTest(unittest.TestCase):
    def mail_link(self, pattern):
        log = (Path(__file__).resolve().parents[1] / "storage/logs/laravel.log").read_bytes()
        matches = re.findall(pattern, unescape(log.decode(errors="replace")))
        self.assertTrue(matches, "The mailer did not record the expected link.")
        return matches[-1]

    def test_member_and_staff_accounts(self):
        guest, member, other_device, staff = (Client() for _ in range(4))
        self.assertEqual(guest.open(ACCOUNT)[1], SIGN_IN)
        self.assertIn("B-SCAN staff", guest.open(SIGN_IN)[2])
        self.assertIn("অ্যাকাউন্ট খুলুন", guest.open("/bn/sign-up")[2])
        status, path, source = member.post(SIGN_UP, SIGN_UP, name="Private member name", email=EMAIL,
                                           password=PASSWORD, password_confirmation=PASSWORD, role="admin")
        self.assertEqual((status, path), (200, ACCOUNT), source[:400])
        self.assertIn("Verify your email address", source)
        self.assertEqual(member.open("/staff")[1], "/staff/login")
        self.assertEqual(member.post(SERVICE + "/review", SERVICE, rating=5, body="Not yet verified.", experience=1)[0], 403)
        verify_link = self.mail_link(r"(/en/account/verify/\d+/[a-f0-9]{40}\?expires=\d+&signature=[a-f0-9]{64})")
        self.assertIn("Your email address is verified.", member.open(verify_link)[2])
        self.assertEqual(member.open(verify_link + "0")[0], 403)

        self.assertIn("Service saved to your account.", member.post(SERVICE + "/save", SERVICE)[2])
        self.assertIn("accessibility preferences were updated", member.post(
            ACCOUNT + "/preferences", ACCOUNT, area="মিরপুর", **{"features[]": "step-free"}
        )[2])
        other_device.post(SIGN_IN, SIGN_IN, identity="staff", email=EMAIL, password=PASSWORD)
        self.assertEqual(other_device.open(ACCOUNT)[1], SIGN_IN)
        self.assertEqual(other_device.post(SIGN_IN, SIGN_IN, identity="member", email=EMAIL, password=PASSWORD)[1], ACCOUNT)
        source = other_device.open(ACCOUNT)[2]
        self.assertIn("Computer skills course", source)
        self.assertRegex(source, r'id="recommendations"[\s\S]+?1 of 1 selected features confirmed')

        member.post(SERVICE + "/correction", SERVICE, report="Member fixture issue", reply_contact="private@example.test")
        self.assertIn("Report #1", member.open(ACCOUNT + "/reports")[2])
        self.assertIn("Member fixture issue", member.open(ACCOUNT + "/reports/1")[2])
        self.assertNotIn("private@example.test", member.open(ACCOUNT + "/reports/1")[2])
        self.assertNotIn("Member fixture issue", guest.open(SERVICE)[2])

        review = "The first review is visible only after staff moderation."
        result = member.post(SERVICE + "/review", SERVICE, rating=4, body=review, experience=1)
        self.assertIn("submitted for moderation", result[2])
        self.assertNotIn(review, guest.open(SERVICE)[2])
        self.assertEqual(staff.post(SIGN_IN, SIGN_IN, identity="staff", email="reviewer@example.test",
                                    password="local-test-only-passphrase")[1], "/staff")
        self.assertIn("Correction closed", staff.post("/staff/corrections/1/close", "/staff")[2])
        self.assertIn("Closed", member.open(ACCOUNT + "/reports")[2])
        queue = staff.open("/staff/reviews")[2]
        revision = re.search(r'name="revision" value="([^"]+)"', queue)[1]
        staff.post("/staff/reviews/1", "/staff/reviews", status="published", revision=revision)
        published = guest.open(SERVICE)[2]
        self.assertIn(review, published)
        self.assertIn("4.0 out of 5", published)
        self.assertNotIn("Private member name", published)
        self.assertEqual(member.post("/en/services/131/review", "/en/services/131", rating=5, body=review, experience=1)[0], 404)

        forgot = "/en/forgot-password"
        self.assertIn("a reset link will be sent", guest.post(forgot, forgot, email=EMAIL)[2])
        reset_link = self.mail_link(r"(/en/reset-password/([a-f0-9]{64})\?email=[a-zA-Z0-9.%_-]+)")
        path, token = reset_link
        self.assertIn("Your password has changed.", guest.post("/en/reset-password", path, token=token, email=EMAIL,
                                                              password=RESET_PASSWORD, password_confirmation=RESET_PASSWORD)[2])
        self.assertEqual(other_device.open(ACCOUNT)[1], SIGN_IN)
        self.assertEqual(guest.open(path)[0], 403)
        self.assertEqual(guest.post(SIGN_IN, SIGN_IN, identity="member", email=EMAIL, password=RESET_PASSWORD)[1], ACCOUNT)
        self.assertIn("Enter your current password.", guest.post(ACCOUNT + "/delete", ACCOUNT + "/delete", password=PASSWORD)[2])
        self.assertEqual(guest.post(ACCOUNT + "/delete", ACCOUNT + "/delete", password=RESET_PASSWORD)[1], "/en")
        self.assertEqual(guest.open(ACCOUNT)[1], SIGN_IN)
        self.assertNotIn(review, guest.open(SERVICE)[2])

    def test_settings_and_private_destinations(self):
        owner, visitor, other = Client(), Client(), Client()
        email = "settings-owner@example.test"
        new_email = "settings-next@example.test"
        password = "আমারশক্তিশালীপাস"
        owner.post(SIGN_UP, SIGN_UP, name="Settings fixture", email=email,
                   password=PASSWORD, password_confirmation=PASSWORD)
        visitor.post(SIGN_UP, SIGN_UP, name="Another fixture", email="settings-other@example.test",
                     password=PASSWORD, password_confirmation=PASSWORD)
        owner.post(SERVICE + "/correction", SERVICE, report="A separate private report.")
        report = re.search(r'href="(/en/account/reports/\d+)"', owner.open(ACCOUNT + "/reports")[2])[1]
        self.assertEqual(visitor.open(report)[0], 404)
        self.assertEqual(other.post(SIGN_IN, SIGN_IN, identity="member", email=email, password=PASSWORD)[1], ACCOUNT)
        self.assertIn("Changed fixture", owner.post(ACCOUNT + "/settings/profile", ACCOUNT + "/settings", name="Changed fixture")[2])
        self.assertIn("too long", owner.post(ACCOUNT + "/settings/password", ACCOUNT + "/settings",
                                            current_password=PASSWORD, password=password * 3, password_confirmation=password * 3)[2])
        self.assertIn("Your password was updated.", owner.post(ACCOUNT + "/settings/password", ACCOUNT + "/settings",
                      current_password=PASSWORD, password=password, password_confirmation=password)[2])
        self.assertEqual(other.open(ACCOUNT + "/saved-services")[1], SIGN_IN)
        self.assertIn("Check your new email address", owner.post(ACCOUNT + "/settings/email", ACCOUNT + "/settings",
                                                                  email=new_email, current_password=password)[2])
        link = self.mail_link(r"(/en/account/confirm-email/[a-f0-9]{64}\?expires=\d+&signature=[a-f0-9]{64})")
        self.assertEqual(visitor.open(link)[0], 403)
        self.assertEqual(owner.open(link)[0], 200)
        self.assertIn("new email address was verified", owner.post(link, link)[2])
        self.assertEqual(owner.open(link)[0], 403)
        self.assertEqual(other.post(SIGN_IN, SIGN_IN, identity="member", email=new_email, password=password)[1], ACCOUNT + "/saved-services")
        self.assertIn("Sign In", visitor.post("/en/sign-out", ACCOUNT, **{})[2])
        self.assertNotIn("A separate private report.", visitor.open(report)[2])


if __name__ == "__main__":
    unittest.main()
