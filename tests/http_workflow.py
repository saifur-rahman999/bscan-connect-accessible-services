import os
import re
import unittest
from urllib import parse, request
from urllib.error import HTTPError
from http.cookiejar import CookieJar

BASE = os.environ.get("BSCAN_TEST_URL", "http://127.0.0.1:8000")


class Client:
    def __init__(self):
        self.client = request.build_opener(request.ProxyHandler({}), request.HTTPCookieProcessor(CookieJar()))

    def open(self, path, payload=None, content_type=None, referred_from=None):
        headers = {"Referer": BASE + (referred_from or path)}
        if isinstance(payload, dict):
            payload = parse.urlencode(payload, doseq=True).encode()
        if content_type:
            headers["Content-Type"] = content_type
        req = request.Request(BASE + path, data=payload, headers=headers)
        try:
            response = self.client.open(req)
        except HTTPError as error:
            response = error
        with response:
            return response.status, response.url[len(BASE):], response.read().decode()

    def post(self, path, initial, **fields):
        status, _, source = self.open(initial)
        if status != 200:
            raise AssertionError((status, initial))
        fields["_token"] = self.token(source)
        return self.open(path, fields, referred_from=initial)

    @staticmethod
    def token(source):
        return re.search(r'name="_token" value="([^"]+)"', source).group(1)

    def login(self, role):
        return self.post("/staff/login", "/staff/login", email=role + "@example.test", password="local-test-only-passphrase")

    def import_csv(self, content):
        source = self.open("/staff/evidence")[2]
        marker = "fixture-form-boundary"
        body = (
            f'--{marker}\r\nContent-Disposition: form-data; name="_token"\r\n\r\n{self.token(source)}\r\n'
            f'--{marker}\r\nContent-Disposition: form-data; name="csv"; filename="fixture.csv"\r\n'
            f'Content-Type: text/csv\r\n\r\n{content}\r\n--{marker}--\r\n'
        ).encode()
        return self.open("/staff/evidence", body, f"multipart/form-data; boundary={marker}")


class HttpWorkflowTest(unittest.TestCase):
    def test_fictional_listings_have_addresses_and_bilingual_service_details(self):
        visitor = Client()
        source = visitor.open('/en')[2]
        expected_services = 131
        self.assertIn(f'{expected_services} services', source)
        service_ids = set()
        for page in range(1, 8):
            source = visitor.open(f'/en?page={page}')[2]
            service_ids.update(re.findall(r'href="/en/services/(\d+)"', source))
        self.assertEqual(len(service_ids), expected_services)

        plots = set()
        activities = {"en": set(), "bn": set()}
        for service_id in sorted(service_ids, key=int):
            with self.subTest(service=service_id):
                status, _, page = visitor.open(f'/en/services/{service_id}')
                self.assertEqual(status, 200)
                self.assertIn('Fictional address', page)
                address = re.search(r'<address>Plot ([A-Z0-9-]+), .*? Lane \d+, .*?</address>', page)
                self.assertIsNotNone(address)
                plots.add(address[1])
                self.assertIn('Landmark ·', page)
                self.assertIn('Entrance ·', page)
                self.assertIn('Find this area on Google Maps', page)
                self.assertNotIn('/maps/dir/', page)
                bn_status, _, bn_page = visitor.open(f'/bn/services/{service_id}')
                self.assertEqual(bn_status, 200)
                for locale, source in (("en", page), ("bn", bn_page)):
                    for section in ("activities", "preparation"):
                        paragraph = re.search(rf'id="service-{section}"[^>]*>[^<]+</h3>\s*<p>([^<]+)</p>', source)
                        self.assertIsNotNone(paragraph, f"{locale} {section}")
                        self.assertGreater(len(paragraph[1]), 80)
                        if section == "activities":
                            activities[locale].add(paragraph[1])
        self.assertEqual(len(plots), 24)
        self.assertEqual({locale: len(paragraphs) for locale, paragraphs in activities.items()}, {"en": 129, "bn": 129})
        source = visitor.open('/bn/services/1')[2]
        self.assertIn('কাল্পনিক ঠিকানা', source)
        self.assertIn('উজান ভবন, প্রভাত লেন ৪', source)
        self.assertIn('প্রভাত পাঠপ্যাভিলিয়নের বিপরীতে', source)

    def test_required_access_phrases_and_lift(self):
        visitor = Client()
        examples = [
            ("আমি রেস্টুরেন্টে যেতে চাই বনশ্রীতে র‍্যাম্প থাকতে হবে", "step-free", True),
            ("বনশ্রীতে রেস্টুরেন্টে র‍্যাম্প ও লিফট থাকতে হবে", "accessible-lift", True),
            ("I need a training centre with an accessible elevator.", "accessible-lift", True),
            ("I need a restaurant in Banasree. I do not need a ramp.", "step-free", False),
            ("বনশ্রীতে রেস্টুরেন্ট চাই, র‍্যাম্প থাকতে হবে না।", "step-free", False),
            ("A restaurant in Banasree. A ramp would be nice.", "step-free", False),
            ("A restaurant with a ramp if possible.", "step-free", False),
            ("I need a ramp or a lift.", "step-free", False),
            ("I need a ramp or a lift.", "accessible-lift", False),
        ]
        for locale in ("en", "bn"):
            for description, feature, selected in examples:
                with self.subTest(locale=locale, description=description):
                    path = f"/{locale}/guided-search"
                    status, _, source = visitor.post(path, path, description=description)
                    self.assertEqual(status, 200)
                    checkbox = re.search(rf'<input id="guided-{feature}"[^>]+>', source)[0]
                    self.assertEqual("checked" in checkbox, selected)
                    self.assertRegex(source, r'name="access_mode" value="required" checked')

        source = visitor.post("/en/guided-search", "/en/guided-search",
                              description=examples[0][0])[2]
        self.assertIn('Required in your search', source)
        # A review submission with the option unchecked stays unchecked after a validation error.
        source = visitor.post("/en/search", "/en/guided-search", guided="1", use_access_checklist=1,
                              category="", access_mode="required")[2]
        self.assertNotIn("checked", re.search(r'<input id="guided-step-free"[^>]+>', source)[0])
        source = visitor.post("/en/search", "/en", area="Mirpur", use_access_checklist=1,
                              access_mode="required", **{"access_features[]": "accessible-lift"})[2]
        self.assertIn("Computer skills course", source)
        self.assertIn("East Branch", source)
        self.assertNotIn("West Branch", source)
        self.assertIn("Accessible lift", visitor.open("/en/services/1")[2])
        self.assertIn("প্রবেশগম্য লিফট", visitor.open("/bn/services/1")[2])

    def test_local_example_verification_coverage(self):
        visitor = Client()
        total = verified = 0
        for page in range(1, 8):
            source = visitor.open(f"/en?page={page}")[2]
            self.assertNotIn('data-verification="official"', source)
            total += source.count('class="result-card"')
            verified += source.count('data-verification="example"')
        self.assertEqual(total, 131)
        self.assertGreaterEqual(verified * 100, total * 70)
        self.assertLess(verified, total)
        print(f"Example verification badge coverage: {verified}/{total}")
        # A sample badge never qualifies a service for the genuine verification filter.
        source = visitor.post("/en/search", "/en", verified="1")[2]
        self.assertIn("No published services match these choices.", source)

    def test_guided_search_and_age_eligibility(self):
        visitor = Client()
        description = "আমি আমার ৬ বছরের অন্ধ মেয়েকে স্কুলে ভর্তি করাতে চাই। Private child name."
        status, _, source = visitor.post("/bn/guided-search", "/bn/guided-search", description=description)
        self.assertEqual(status, 200)
        self.assertIn("কোন এলাকায় সেবা খুঁজছেন?", source)
        self.assertIn('value="education" selected', source)
        self.assertIn('maxlength="3" value="6"', source)
        self.assertIn("ব্রেইল শেখার সুবিধা", source)
        self.assertIn("Private child name", source)
        self.assertIn("Private child name", visitor.open("/en/guided-search")[2])
        self.assertNotIn("Private child name", Client().open("/en/guided-search")[2])
        self.assertEqual(visitor.post("/bn/guided-search", "/bn/guided-search", description="অ" * 401)[0], 422)

        for description in ["আমি গাড়ি চালানো শিখতে চাই", "মিরপুরে ড্রাইভিং শেখার কোর্স চাই", "I'd like to learn to drive", "Is there a driving school in Mirpur?"]:
            with self.subTest(description=description):
                source = visitor.post("/bn/guided-search", "/bn/guided-search", description=description)[2]
                self.assertIn('value="training" selected', source)
                self.assertIn('value="driving" selected', source)
        source = visitor.post("/en/search", "/en/guided-search", guided="1", category="training", topic="driving", area="Dhaka North Ward 54")[2]
        self.assertIn("Driving lessons", source)
        self.assertIn("No published services match these choices.", source)
        self.assertNotIn("Computer skills course", source)
        source = visitor.post("/en/search", "/en/guided-search", guided="1", category="training", topic="driving", area="Uttara")[2]
        self.assertIn("Introductory driving lessons", source)

        source = visitor.post("/en/guided-search", "/en/guided-search", description="আমি কম্পিউটার শিখতে চাই")[2]
        self.assertIn('value="computer-skills" selected', source)
        source = visitor.post("/en/search", "/en/guided-search", guided="1", category="training", topic="computer-skills")[2]
        self.assertIn("Computer skills course", source)

        status, _, source = visitor.post("/en/guided-search", "/en/guided-search",
                                         description="A school in Mirpur for a blind six-year-old")
        self.assertEqual(status, 200)
        self.assertIn('value="মিরপুর" selected', source)
        self.assertIn('maxlength="3" value="6"', source)
        self.assertIn("Braille instruction", source)
        source = visitor.post("/en/guided-search", "/en/guided-search",
                              description="মিরপুরে জাদুঘরে যেতে চাই")[2]
        self.assertIn('value="মিরপুর" selected', source)
        self.assertIn('value="entertainment" selected', source)
        self.assertIn('value="museum" selected', source)
        source = visitor.post("/en/guided-search", "/en/guided-search",
                              description="I am looking for a school or a clinic")[2]
        self.assertIn("What kind of service do you need?", source)
        self.assertNotRegex(source, r'value="(?:education|health)" selected')

        source = visitor.post("/en/search", "/en", category="entertainment:museum", area="Mirpur")[2]
        self.assertIn('value="entertainment:museum" selected', source)
        cards = re.findall(r'<article class="result-card"[^>]*>(.*?)</article>', source, re.S)
        self.assertEqual(len(cards), 2)
        self.assertIn("Museum or cultural centre", "".join(cards))
        self.assertNotIn("Restaurant or café", "".join(cards))
        source = visitor.post("/en/category", "/en", category="entertainment", subcategory="cafe")[2]
        self.assertIn('value="entertainment:cafe" selected', source)
        cards = re.findall(r'<article class="result-card"[^>]*>(.*?)</article>', source, re.S)
        self.assertEqual(len(cards), 2)
        self.assertIn("Restaurant or café", "".join(cards))
        self.assertNotIn("Museum or cultural centre", "".join(cards))

        source = visitor.post("/en/search", "/en", category="training", **{"priority[toilet]": "preferred"})[2]
        self.assertLess(source.index("East Branch"), source.index("West Branch"))
        source = visitor.post("/en/search", "/en", category="training", **{"priority[toilet]": "required"})[2]
        self.assertIn("East Branch", source)
        self.assertNotIn("West Branch", source)
        source = visitor.post("/en/search", "/en", category="training", **{"priority[toilet]": "any"})[2]
        self.assertIn("West Branch", source)
        self.assertIn("East Branch", source)

        checklist = {"use_access_checklist": 1, "access_features[]": "toilet"}
        source = visitor.post("/en/search", "/en", category="training", **checklist)[2]
        self.assertLess(source.index("East Branch"), source.index("West Branch"))
        source = visitor.post("/en/search", "/en", category="training", require_all_access=1, **checklist)[2]
        self.assertIn("East Branch", source)
        self.assertNotIn("West Branch", source)
        source = visitor.post("/en/search", "/en", category="training", area="Mirpur")[2]
        self.assertIn('value="মিরপুর" selected', source)
        self.assertIn("East Branch", source)
        source = visitor.post("/en/search", "/en", area="Dhaka North Ward 54")[2]
        self.assertIn('value="ঢাকা উত্তর ওয়ার্ড ৫৪" selected', source)
        self.assertIn("No published services match these choices.", source)
        status, location, source = visitor.open("/en/home")
        self.assertEqual((status, location), (200, "/en"))
        self.assertIn("Find services that meet your needs", source)
        self.assertNotIn("Applied filters", source)
        self.assertIn("131 services", source)
        self.assertIn('rel="next"', source)

        source = visitor.post("/en/search", "/en/guided-search", guided="1", category="education", age="০৬")[2]
        self.assertIn("Ages 5 to 8", source)
        self.assertIn("Age limits are unknown. Check with the provider.", source)
        self.assertLess(source.index("East Branch"), source.index("West Branch"))
        source = visitor.post("/en/search", "/en/guided-search", guided="1", category="education", age=10)[2]
        self.assertNotIn("East Branch", source)
        self.assertIn("West Branch", source)
        source = visitor.post("/en/search", "/en/guided-search", guided="1", category="education", age=6,
                              **{"required[]": "braille"})[2]
        self.assertIn("East Branch", source)
        self.assertNotIn("West Branch", source)
        self.assertIn("Braille instruction", source)
        self.assertIn("Ages 5 to 8", visitor.open("/en/services/3")[2])

        status, location, source = visitor.post("/en/search", "/en/guided-search", guided="1", category="education", age=121)
        self.assertEqual((status, location), (200, "/en/guided-search"))
        self.assertIn("Enter an age from 0 to 120", source)
        self.assertIn('value="education" selected', source)

        editor = Client()
        editor.login("editor")
        fields = dict(id=3, place_id=1, service_id=2, hours="10:00–15:00", contact="fixture@example.test", active=1)
        source = editor.post("/staff/catalogue/offerings", "/staff/catalogue/offerings?edit=3", min_age=9, **fields)[2]
        self.assertIn("Maximum age must be at least the minimum age", source)
        self.assertIn("Ages 5 to 8", visitor.open("/en/services/3")[2])

    def test_review_edit_remove_sort_and_restore_results_context(self):
        visitor = Client()
        for locale, query, category, area in (
            ("en", "I want to go to a restaurant in Banasree.", "entertainment", "বনশ্রী"),
            ("bn", "আমি রেস্টুরেন্টে যেতে চাই বনশ্রীতে।", "entertainment", "বনশ্রী"),
            ("en", "I want to learn computer skills in Mirpur.", "training", "মিরপুর"),
            ("bn", "আমি মিরপুরে কম্পিউটার শিখতে চাই।", "training", "মিরপুর"),
            ("en", "I need physiotherapy.", "health", None),
            ("bn", "আমার ফিজিওথেরাপি দরকার।", "health", None),
            ("en", "I need a service in Mirpur.", None, "মিরপুর"),
            ("bn", "আমি মিরপুরে সেবা খুঁজছি।", None, "মিরপুর"),
            ("en", "I need a restaurant with a step-free entrance.", "entertainment", None),
            ("bn", "আমার ধাপবিহীন প্রবেশপথ আছে এমন রেস্টুরেন্ট দরকার।", "entertainment", None),
            ("en", "I need help in Atlantis.", None, None),
            ("bn", "আমার সাহায্য দরকার।", None, None),
        ):
            with self.subTest(query=query):
                path = f"/{locale}/guided-search"
                status, _, source = visitor.post(path, path, description=query)
                self.assertEqual(status, 200)
                self.assertIn(query, source)
                if category:
                    self.assertIn(f'value="{category}" selected', source)
                if area:
                    self.assertIn(f'value="{area}" selected', source)
                if not category:
                    self.assertNotRegex(source, r'value="(?:education|health|entertainment|training)" selected')
                self.assertIn(query, visitor.open(path + "?edit=1")[2])

        path = "/en/guided-search"
        self.assertEqual(visitor.post(path, path, description="")[0], 422)
        query = "Restaurant in Banasree <script>alert(0)</script>"
        source = visitor.post(path, path, description=query)[2]
        self.assertNotIn("<script>alert(0)</script>", source)
        self.assertIn("&lt;script&gt;", source)
        source = visitor.post("/en/search", path, guided="1", category="entertainment",
                              subcategory="cafe", area="Mirpur", use_access_checklist=1,
                              access_mode="preferred", min_score=6, age="০")[2]
        self.assertIn('value="মিরপুর" selected', source)
        self.assertIn('maxlength="3" value="0"', source)
        self.assertNotIn("Restaurant in Banasree", source)
        self.assertNotIn("Restaurant in Banasree", visitor.open(path)[2])
        source = visitor.post("/en/clear", "/en", remove="category")[2]
        self.assertNotIn('value="entertainment:cafe" selected', source)
        self.assertIn('value="মিরপুর" selected', source)
        visitor.open("/en/home")
        source = visitor.open("/en?sort=title&page=2")[2]
        self.assertIn('value="title" selected', source)
        self.assertIn("Page 2 of 7", source)
        self.assertIn('sort=title', source)
        self.assertIn('sort=title', visitor.open("/en/services/1")[2])
        self.assertEqual(visitor.open("/bn/information/ratings")[0], 200)
        self.assertEqual(visitor.open("/en/information/privacy")[0], 200)

    def test_local_catalogue_coverage(self):
        visitor = Client()
        categories = ['education', 'health', 'employment', 'training', 'entertainment', 'sports', 'legal-aid', 'accommodation']
        subcategories = ['cafe', 'park', 'cinema', 'museum', 'heritage', 'other']
        for name, count in [('Bonoshree', 46), ('Mirpur', 61)]:
            with self.subTest(area=name):
                status, _, source = visitor.post('/en/search', '/en', area=name)
                self.assertEqual(status, 200)
                self.assertIn(f'{count} services', source)
                for category in [*categories, *(f'entertainment:{key}' for key in subcategories)]:
                    with self.subTest(category=category):
                        status, _, source = visitor.post('/en/search', '/en', area=name, category=category,
                                                         **{'required[]': ['step-free', 'toilet']})
                        self.assertEqual(status, 200)
                        self.assertIn('class="result-card"', source)
                        self.assertIn('Confirmed required features', source)

        for query, area, label, expected in [
            ('আমি বনশ্রীতে গাড়ি চালানো শিখতে চাই', 'Banasree', 'বনশ্রী', 'Beginner driving lessons'),
            ('আমি মিরপুরে ড্রাইভিং শিখতে চাই', 'Mirpur', 'মিরপুর', 'Driving lessons and learner orientation'),
        ]:
            source = visitor.post('/bn/guided-search', '/bn/guided-search', description=query)[2]
            self.assertIn(f'value="{label}" selected', source)
            self.assertIn('value="driving" selected', source)
            source = visitor.post('/en/search', '/en/guided-search', area=area, category='training', topic='driving', guided='1')[2]
            self.assertIn(expected, source)

        for area, title, code in [('Banasree', 'Wheelchair seating consultation', 'BN-63'),
                                  ('Mirpur', 'Braille study and examination support', 'MP-68')]:
            source = visitor.post('/en/search', '/en', area=area, query=title)[2]
            self.assertIn(title, source)
            self.assertIn('1 service', source)
            result = re.search(r'href="(/en/services/\d+)"', source)
            self.assertIsNotNone(result)
            self.assertIn(f'Plot {code}', visitor.open(result[1])[2])

    def test_visitor_and_staff(self):
        visitor = Client()
        status, location, source = visitor.open("/")
        self.assertEqual((status, location), (200, "/bn"))
        self.assertIn('lang="bn"', source)
        status, location, source = visitor.post(
            "/en/search", "/en",
            category="training", area="Mirpur", query="Computer skills course", **{"required[]": ["step-free", "toilet"]},
        )
        self.assertEqual((status, location), (200, "/en"))
        self.assertIn("East Branch", source)
        self.assertNotIn("West Branch", source)
        self.assertIn("Confirmed required features", source)
        status, _, source = visitor.open("/en/services/1")
        self.assertEqual(status, 200)
        self.assertIn("4.5 / 5", source)
        self.assertIn("Example listing", source)
        self.assertIn('data-verification="example"', source)
        self.assertNotIn('data-verification="official"', source)
        self.assertIn("Location Accessibility Rating", source)
        self.assertIn("document editing and online forms", source)
        self.assertNotIn("(demo)", source)
        self.assertIn("www.google.com/maps/search", source)
        self.assertEqual(visitor.open("/en/directory/organization/1")[0], 200)
        self.assertNotIn("West Branch", visitor.open("/en/directory/place/1")[2])
        status, _, source = visitor.post("/en/services/1/correction", "/en/services/1", report="", reply_contact="keep-on-error@example.test")
        self.assertEqual(status, 200)
        self.assertIn("Describe what needs to change.", source)
        self.assertIn("keep-on-error@example.test", source)
        self.assertIn('id="report-error"', source)
        status, _, source = visitor.post(
            "/en/services/1/correction", "/en/services/1", report_type="address",
            report="Fixture issue", reply_contact="private-reply@example.test",
        )
        self.assertEqual(status, 200)
        self.assertIn("Your report was received", source)
        self.assertNotIn("private-reply@example.test", source)
        self.assertEqual(visitor.open("/staff/audit")[1], "/staff/login")

        editor = Client()
        self.assertEqual(editor.login("editor")[1], "/staff")
        self.assertEqual(editor.open("/staff/audit?place=1")[0], 403)
        self.assertEqual(editor.open("/staff/evidence")[0], 403)

        reviewer = Client()
        self.assertEqual(reviewer.login("reviewer")[1], "/staff")
        self.assertIn("Fixture issue", reviewer.open("/staff")[2])
        self.assertIn("Correction closed", reviewer.post("/staff/corrections/1/close", "/staff")[2])

        csv = "স্থান,প্রকাশের অনুমতি,যোগাযোগ\nনমুনা,হ্যাঁ,private-form@example.test"
        self.assertIn("1 new private responses staged", reviewer.import_csv(csv)[2])
        self.assertIn("0 new private responses staged", reviewer.import_csv(csv)[2])
        self.assertIn("private-form@example.test", reviewer.open("/staff/evidence?response=1")[2])
        source = reviewer.post("/staff/evidence/1", "/staff/evidence?response=1", place_id=1, publication="allowed")[2]
        self.assertIn("Evidence review saved", source)

        form_headers = [
            "প্রতিষ্ঠান বা স্থানের নাম ও শাখা",
            "এই প্রতিষ্ঠানটি নিচের কোন সেবা দিয়ে থাকে?",
            "প্রধান বিনোদন সেবাটি কী ধরনের?",
            "হুইলচেয়ার ব্যবহারকারী টয়লেটে পৌঁছে তা ব্যবহার করতে পারেন কি?",
            "হুইলচেয়ার ব্যবহারকারী টয়লেটে পৌঁছে তা ব্যবহার করতে পারেন কি?",
            "আপনার দেওয়া স্থানের তথ্য ও পর্যবেক্ষণ বি-স্ক্যান কি প্রকাশ করতে পারবে?",
        ]
        import csv as csv_module
        from io import StringIO
        report = StringIO()
        writer = csv_module.writer(report)
        writer.writerow(form_headers)
        writer.writerow(["নমুনা শাখা", "বিনোদন", "পার্ক বা পর্যটনস্থান", "", "সহায়তা নিয়ে", "না, শুধু অভ্যন্তরীণ পর্যালোচনার জন্য"])
        source = reviewer.import_csv(report.getvalue())[2]
        self.assertIn("1 new private responses staged", source)
        evidence_id = int(re.search(r"\?response=(\d+)", source).group(1))
        self.assertGreater(evidence_id, 1)
        self.assertIn("0 new private responses staged", reviewer.import_csv(report.getvalue())[2])
        source = reviewer.open(f"/staff/evidence?response={evidence_id}")[2]
        self.assertIn("Park or tourist site", source)
        self.assertIn("Accessible toilet · Conditional", source)
        self.assertIn("Reported publication permission</dt><dd>Declined", source)
        source = reviewer.post(f"/staff/evidence/{evidence_id}", f"/staff/evidence?response={evidence_id}", place_id=1, publication="allowed")[2]
        self.assertIn("The response declined publication", source)

        import datetime
        today = datetime.date.today().isoformat()
        audit_fields = {
            "place": 1, "previous": 1, "method": "form", "assessed": today, "expires": today,
            "half_stars": 7, "evidence_id": 1, "rubric_version": "demo", "rationale": "Fixture revision",
            "findings[1][step-free][state]": "available", "findings[1][toilet][state]": "conditional",
            "findings[1][toilet][note]": "Request access in advance.",
        }
        source = reviewer.post("/staff/audit", "/staff/audit?place=1", **audit_fields)[2]
        self.assertIn("Assessment approved", source)
        source = visitor.open("/en/services/1")[2]
        self.assertIn("3.5 / 5", source)
        self.assertIn("Example form review", source)
        self.assertNotIn("private-form@example.test", source)
        self.assertIn("No published services match", visitor.open("/en")[2])
        self.assertIn("newer assessment", reviewer.post("/staff/audit", "/staff/audit?place=1", **audit_fields)[2])
        self.assertIn("Evidence review saved", reviewer.post("/staff/evidence/1", "/staff/evidence?response=1", place_id=1, publication="declined")[2])
        self.assertIn("No current rating", visitor.open("/en/services/1")[2])
        self.assertIn("Current assessment suspended", reviewer.post("/staff/audit/1/suspend", "/staff/audit?place=1")[2])
        self.assertIn("No current rating", visitor.open("/en/services/1")[2])

        result = editor.post(
            "/staff/catalogue/places", "/staff/catalogue/places?edit=1", id=1, organization_id=1,
            name="East Branch", area="মিরপুর", address="Fictional address in Mirpur", consent=0,
        )
        self.assertIn("Record saved", result[2])
        self.assertEqual(visitor.open("/en/services/1")[0], 404)


if __name__ == "__main__":
    unittest.main()
