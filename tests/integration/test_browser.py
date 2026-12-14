"""Browser test: an upload through the front-end form in a real browser (Chromium, Playwright).

The HTTP tests in test_access.py post what the upload script would send. This one runs the script
itself: choose a file, type a description, click Upload, and let ee-uploader.js send the file and
submit the form. It catches a form and a script that no longer fit together, which the HTTP tests
can't (1.0.0-1.0.8 ended every upload in "ERROR 98 - ProcessUpload").

Started by run.sh after test_access.py, in the Playwright image (docker-compose.yml, service
"browser"), so nothing needs installing. test_access.py has turned on the description field.
"""
import os
import sys
import urllib.parse

from playwright.sync_api import sync_playwright

BASE = os.environ.get('SFL_IT_URL', 'http://localhost:8891')
PAGE = os.environ.get('SFL_IT_PAGE', '')
FILE = 'browser-verslag.pdf'
DESCRIPTION = 'Verslag uit de browsertest'

failures = []


def check(label, ok, detail=''):
    print(('ok    ' if ok else 'FAIL  ') + label + ('' if ok else '  -- ' + str(detail)))
    if not ok:
        failures.append(label)


def main():
    if not PAGE:
        raise SystemExit('SFL_IT_PAGE is not set; start the tests with run.sh')

    with sync_playwright() as p:
        browser = p.chromium.launch()
        page = browser.new_page()
        dialogs, errors = [], []
        page.on('dialog', lambda d: (dialogs.append(d.message), d.dismiss()))  # The uploader alerts on errors
        page.on('pageerror', lambda e: errors.append(e.stack or str(e)))

        # Straight to the list after login. Without redirect_to WordPress sends a subscriber to
        # wp-admin/profile.php, and leaving that before it has loaded makes core's user-profile.js
        # throw in its beforeunload handler ($form is only set on DOM-ready).
        page.goto(BASE + '/wp-login.php?redirect_to=' + urllib.parse.quote(BASE + '/?page_id=' + PAGE, safe=''))
        page.fill('#user_login', 'jan')
        page.fill('#user_pass', 'pw-jan')
        with page.expect_navigation():
            page.click('#wp-submit')
        page.wait_for_load_state()
        check('browser: signed in and on the list page', 'page_id=' + PAGE in page.url, page.url)
        page.click('summary.eeSFL_UploadToggleSummary')  # The form starts collapsed
        check('browser: the upload form has a description field', page.is_visible('#eeSFL_FileDesc'))
        page.fill('#eeSFL_FileDesc', DESCRIPTION)
        page.set_input_files('#eeSFL_FileInput', files=[{'name': FILE, 'mimeType': 'application/pdf', 'buffer': b'%PDF-1.4 uit de browser\n'}])

        # Upload sends the file by AJAX, then submits the form, which reloads the page
        with page.expect_navigation(timeout=30000):
            page.click('#eeSFL_UploadGo')
        page.wait_for_load_state()
        text = page.content()

        check('browser: no error page', 'ERROR 98' not in text and 'No files were uploaded' not in text, text[:300])
        check('browser: no alert from the uploader', not dialogs, dialogs)
        check('browser: no script errors', not errors, errors)

        page.goto(BASE + '/?page_id=' + PAGE)
        text = page.content()
        check('browser: the file is listed', FILE in text)
        check('browser: with the description typed in the form', DESCRIPTION in text)

        browser.close()

    print()
    if failures:
        print('%d browser check(s) failed' % len(failures))
        sys.exit(1)
    print('all browser checks passed')


if __name__ == '__main__':
    main()
