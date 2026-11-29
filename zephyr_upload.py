"""
Runs the Laravel PHPUnit tests and uploads the results to Zephyr Scale (Jira project SCRUM).

Usage, from the project folder (the one with artisan in it):
    python zephyr_upload.py              run the tests, then upload
    python zephyr_upload.py --no-run     upload the existing results.xml only
    python zephyr_upload.py --eu         use Zephyr's EU address (if the normal one says 401)

The Zephyr API token is read from the ZEPHYR_TOKEN environment variable. If it is not set,
the script asks for it and hides what you type. The token is never saved to a file.
"""

from __future__ import annotations

import argparse
import datetime
import getpass
import json
import os
import subprocess
import sys
import urllib.error
import urllib.parse
import urllib.request
import uuid

PROJECT_KEY = "SCRUM"
RESULTS_FILE = "results.xml"
URLS = {
    "global": "https://api.zephyrscale.smartbear.com/v2",
    "eu": "https://eu.api.zephyrscale.smartbear.com/v2",
}


def run_tests() -> None:
    """Runs PHPUnit and writes the JUnit XML results file. Failed tests are still uploaded."""
    print("Running tests...")
    phpunit = os.path.join("vendor", "bin", "phpunit")
    if not os.path.exists(phpunit):
        sys.exit("Could not find vendor/bin/phpunit. Run this from the project folder (where artisan is).")
    code = subprocess.call(["php", phpunit, "--log-junit", RESULTS_FILE])
    print("All tests passed." if code == 0 else f"Some tests failed (exit code {code}). Uploading the results anyway.")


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


def upload(token: str, base_url: str) -> None:
    if not os.path.exists(RESULTS_FILE):
        sys.exit(f"{RESULTS_FILE} not found. Run without --no-run first.")

    with open(RESULTS_FILE, "rb") as f:
        results = f.read()

    stamp = datetime.datetime.now().strftime("%d %b %Y %H:%M")
    cycle = {
        "name": f"Automated PHPUnit run - {stamp}",
        "description": "Laravel feature and unit tests run locally and uploaded with zephyr_upload.py",
    }
    body, content_type = multipart([
        ("file", RESULTS_FILE, results, "application/xml"),
        ("testCycle", "", json.dumps(cycle).encode(), "application/json"),
    ])

    query = urllib.parse.urlencode({"projectKey": PROJECT_KEY, "autoCreateTestCases": "true"})
    request = urllib.request.Request(
        f"{base_url}/automations/executions/junit?{query}",
        data=body,
        method="POST",
        headers={"Authorization": f"Bearer {token}", "Content-Type": content_type},
    )

    print("Uploading results to Zephyr...")
    try:
        with urllib.request.urlopen(request, timeout=60) as response:
            reply = json.loads(response.read() or b"{}")
    except urllib.error.HTTPError as err:
        detail = err.read().decode(errors="replace")
        hint = ""
        if err.code == 401:
            hint = "\nThe token was refused. Check it, or try again with --eu."
        sys.exit(f"Zephyr said {err.code}: {detail}{hint}")
    except urllib.error.URLError as err:
        sys.exit(f"Could not reach Zephyr: {err.reason}")

    print("Uploaded.")
    cycle_info = reply.get("testCycle", {})
    if cycle_info:
        print(f"Test cycle: {cycle_info.get('key', '?')}")
        if cycle_info.get("url"):
            print(f"Open it here: {cycle_info['url']}")
    else:
        print(json.dumps(reply, indent=2))


def main() -> None:
    parser = argparse.ArgumentParser(description="Run PHPUnit and upload the results to Zephyr Scale.")
    parser.add_argument("--no-run", action="store_true", help="upload the existing results.xml without running the tests")
    parser.add_argument("--eu", action="store_true", help="use Zephyr's EU address")
    args = parser.parse_args()

    if not args.no_run:
        run_tests()

    token = os.environ.get("ZEPHYR_TOKEN") or getpass.getpass("Paste your Zephyr API token (it will not show): ").strip()
    if not token:
        sys.exit("No token given.")

    upload(token, URLS["eu" if args.eu else "global"])


if __name__ == "__main__":
    main()
