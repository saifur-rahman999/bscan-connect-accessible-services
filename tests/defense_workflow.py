import subprocess
import sys

from http_workflow import Client

PROJECT = ["docker", "compose", "-f", "compose.defense.yaml"]


def reviewer_password():
    return subprocess.check_output(
        [*PROJECT, "exec", "-T", "web", "cat", "/defense/reviewer-password"],
        text=True,
    ).strip()


def verify(stage):
    visitor = Client()
    assert "Internship defense demonstration" not in visitor.open("/en")[2]
    assert "ইন্টার্নশিপ প্রদর্শন" not in visitor.open("/bn")[2]
    status, _, source = visitor.post(
        "/en/search", "/en", category="training",
        **{"required[]": ["step-free", "toilet"]},
    )
    assert status == 200 and "East Branch" in source and "West Branch" not in source
    assert "4.5 / 5" in visitor.open("/en/services/1")[2]
    assessed = visitor.open("/en/services/1")[2]
    assert "Example on-site assessment" in assessed and 'data-verification="example"' in assessed
    assert 'data-verification="official"' not in assessed and "Accessible lift" in assessed
    initial = visitor.open("/en/services/2")[2]
    assert "Example listing" in initial and 'data-verification="official"' not in initial
    service_without_badge = visitor.open("/en/services/8")[2].split('<div class="service-assessment">', 1)[1].split("</section>", 1)[0]
    assert 'data-verification="example"' not in service_without_badge

    if stage == "initial":
        status, _, source = visitor.post(
            "/en/services/1/correction", "/en/services/1",
            report="Defense restart fixture", reply_contact="defense-local@example.test",
        )
        assert status == 200 and "Your report was received" in source

    staff = Client()
    status, location, source = staff.post(
        "/staff/login", "/staff/login",
        email="reviewer@example.test", password=reviewer_password(),
    )
    assert (status, location) == (200, "/staff")
    assert "Defense restart fixture" in source and "defense-local@example.test" in source
    print(f"Defense {stage} check passed: bilingual directory, exact access match, half-star rating, reviewer login and stored correction.")


if __name__ == "__main__":
    assert len(sys.argv) == 2 and sys.argv[1] in {"initial", "restarted"}
    verify(sys.argv[1])
