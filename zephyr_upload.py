"""
Runs the Laravel PHPUnit tests and uploads the results to Zephyr Scale (Jira project SCRUM).

Usage, from the project folder (the one with artisan in it):
    python zephyr_upload.py              run the tests, then upload
    python zephyr_upload.py --no-run     upload the existing results.xml only
    python zephyr_upload.py --region au  use one Zephyr region only (us, eu, au or de)

By default it tries every Zephyr region (DE first, then US, EU, AU) until one accepts the token.

The Zephyr API token is read from your clipboard, so nothing has to be pasted: click the copy
button on Zephyr's API Access Tokens page and the script picks it up. If there is no token on
the clipboard, the script opens that page for you and waits. The token is never saved to a file.
"""

from __future__ import annotations

import argparse
import datetime
import json
import os
import subprocess
import sys
import urllib.error
import urllib.parse
import urllib.request
import uuid
import xml.etree.ElementTree as ET
import webbrowser

PROJECT_KEY = "SCRUM"
TOKEN_PAGE = (
    "https://mi1847506.atlassian.net/plugins/servlet/ac/"
    "com.kanoah.test-manager/api-access-tokens?project.key=SCRUM"
)
RESULTS_FILE = "results.xml"
# Zephyr keeps each Jira site's data in one region; a token only works on that region's server.
# This project's Zephyr data is on the DE server (found 29 Nov), so DE is tried first.
URLS = {
    "de": "https://de.api.zephyrscale.smartbear.com/v2",
    "us": "https://api.zephyrscale.smartbear.com/v2",
    "eu": "https://eu.api.zephyrscale.smartbear.com/v2",
    "au": "https://au.api.zephyrscale.smartbear.com/v2",
}


def run_tests() -> None:
    """Runs PHPUnit and writes the JUnit XML results file. Failed tests are still uploaded."""
    print("Running tests...")
    phpunit = os.path.join("vendor", "bin", "phpunit")
    if not os.path.exists(phpunit):
        sys.exit("Could not find vendor/bin/phpunit. Run this from the project folder (where artisan is).")
    code = subprocess.call(["php", phpunit, "--log-junit", RESULTS_FILE])
    print("All tests passed." if code == 0 else f"Some tests failed (exit code {code}). Uploading the results anyway.")


def looks_like_token(text: str) -> bool:
    """Zephyr tokens are long JWTs: they start with eyJ and have three parts separated by dots."""
    return text.startswith("eyJ") and text.count(".") == 2 and len(text) > 200


def clipboard_text() -> str:
    """Reads the Windows clipboard through PowerShell. Returns '' if that is not possible."""
    try:
        result = subprocess.run(
            ["powershell", "-NoProfile", "-Command", "Get-Clipboard -Raw"],
            capture_output=True, text=True, timeout=15,
        )
        return (result.stdout or "").strip()
    except (OSError, subprocess.SubprocessError):
        return ""


def get_token() -> str:
    """Finds the token: ZEPHYR_TOKEN if it holds a real token, otherwise the clipboard."""
    token = os.environ.get("ZEPHYR_TOKEN", "").strip()
    if looks_like_token(token):
        return token

    if not sys.stdin.isatty():
        # Running unattended (e.g. GitHub Actions): there is no clipboard or person to ask.
        sys.exit("ZEPHYR_TOKEN is not set. On GitHub add it under Settings > Secrets and variables > Actions.")

    for attempt in range(3):
        token = clipboard_text()
        if looks_like_token(token):
            print("Found the Zephyr token on your clipboard.")
            return token
        if attempt == 0:
            print("\nNo Zephyr token on your clipboard yet. Opening the API Access Tokens page in your browser...")
            webbrowser.open(TOKEN_PAGE)
        print("In Jira: click 'Create access token', then click the COPY button in the pop-up.")
        input("Then come back here and press Enter... ")

    sys.exit("Still no token on the clipboard. Click the copy button in Jira's pop-up, then run the script again.")


def multipart(fields: list[tuple[str, str, bytes, str]]) -> tuple[bytes, str]:
    """Builds a multipart/form-data body from (name, filename, content, content_type) entries."""
    boundary = uuid.uuid4().hex
    body = b""
    for name, filename, content, content_type in fields:
        disposition = f'form-data; name="{name}"' + (f'; filename="{filename}"' if filename else "")
        body += (
            f"--{boundary}\r\n"
            f"Content-Disposition: {disposition}\r\n"
            f"Content-Type: {content_type}\r\n\r\n"
        ).encode() + content + b"\r\n"
    body += f"--{boundary}--\r\n".encode()
    return body, f"multipart/form-data; boundary={boundary}"


def flatten_results() -> bytes:
    """PHPUnit nests test suites three levels deep (project > Unit/Feature > class), but Zephyr only
    reads <testsuites><testsuite><testcase>. This rebuilds the report with one suite per test class.
    Local file paths are left out."""
    root = ET.parse(RESULTS_FILE).getroot()
    suites: dict[str, list[ET.Element]] = {}
    for case in root.iter("testcase"):
        suites.setdefault(case.get("classname") or case.get("class") or "tests", []).append(case)

    out = ET.Element("testsuites")
    for classname, cases in suites.items():
        def count(tag: str) -> int:
            return sum(1 for c in cases if c.find(tag) is not None)
        suite = ET.SubElement(out, "testsuite", {
            "name": classname,
            "tests": str(len(cases)),
            "failures": str(count("failure")),
            "errors": str(count("error")),
            "skipped": str(count("skipped")),
            "time": f"{sum(float(c.get('time') or 0) for c in cases):.6f}",
        })
        for case in cases:
            new = ET.SubElement(suite, "testcase", {
                "name": case.get("name", ""),
                "classname": classname,
                "time": case.get("time", "0"),
            })
            for child in case:  # keep failure / error / skipped details
                new.append(child)
    total = sum(len(c) for c in suites.values())
    print(f"Prepared {total} test results in {len(suites)} test classes for Zephyr.")
    return ET.tostring(out, encoding="utf-8", xml_declaration=True)


def upload(token: str, region: str, results: bytes) -> bool:
    """Uploads results.xml to one region. Returns False only if that region does not know the token."""
    stamp = datetime.datetime.now().strftime("%d %b %Y %H:%M")
    commit = os.environ.get("GITHUB_SHA", "")[:7]
    if commit:  # running in GitHub Actions
        where = f"GitHub Actions, commit {commit}"
        description = (f"Run automatically by GitHub Actions on push of commit {commit} "
                       f"({os.environ.get('GITHUB_REF_NAME', '')}); uploaded with zephyr_upload.py")
    else:
        where = "local"
        description = "Laravel feature and unit tests run locally and uploaded with zephyr_upload.py"
    cycle = {"name": f"Automated PHPUnit run ({where}) - {stamp}", "description": description}
    body, content_type = multipart([
        ("file", RESULTS_FILE, results, "application/xml"),
        ("testCycle", "", json.dumps(cycle).encode(), "application/json"),
    ])

    query = urllib.parse.urlencode({"projectKey": PROJECT_KEY, "autoCreateTestCases": "true"})
    request = urllib.request.Request(
        f"{URLS[region]}/automations/executions/junit?{query}",
        data=body,
        method="POST",
        headers={"Authorization": f"Bearer {token}", "Content-Type": content_type},
    )

    print(f"Trying the {region.upper()} server...", end=" ", flush=True)
    try:
        with urllib.request.urlopen(request, timeout=60) as response:
            reply = json.loads(response.read() or b"{}")
    except urllib.error.HTTPError as err:
        detail = err.read().decode(errors="replace")
        if err.code == 401:
            print("token not known here.")
            return False
        print()
        sys.exit(f"Zephyr ({region.upper()}) said {err.code}: {detail}")
    except urllib.error.URLError as err:
        print(f"could not connect ({err.reason}).")
        return False

    print("accepted.")
    print(f"Uploaded. Your Zephyr data is on the {region.upper()} server.")
    cycle_info = reply.get("testCycle", {})
    if cycle_info:
        print(f"Test cycle: {cycle_info.get('key', '?')}")
        if cycle_info.get("url"):
            print(f"Open it here: {cycle_info['url']}")
    else:
        print(json.dumps(reply, indent=2))
    return True


def main() -> None:
    parser = argparse.ArgumentParser(description="Run PHPUnit and upload the results to Zephyr.")
    parser.add_argument("--no-run", action="store_true", help="upload the existing results.xml without running the tests")
    parser.add_argument("--region", choices=list(URLS), help="use one Zephyr region only (default: try them all)")
    parser.add_argument("--eu", action="store_true", help="same as --region eu")
    args = parser.parse_args()

    if not args.no_run:
        run_tests()
    if not os.path.exists(RESULTS_FILE):
        sys.exit(f"{RESULTS_FILE} not found. Run without --no-run first.")

    results = flatten_results()
    token = get_token()
    regions = [args.region or ("eu" if args.eu else None)] if (args.region or args.eu) else list(URLS)
    for region in regions:
        if upload(token, region, results):
            return

    sys.exit(
        "\nNo Zephyr server accepted this token (401 Unknown token on every region).\n"
        "Check that you copied the newest token, or create a new one and run this again.\n"
        "If it still fails, it is a problem with the Zephyr app or plan: raise it with SmartBear support."
    )


if __name__ == "__main__":
    main()
