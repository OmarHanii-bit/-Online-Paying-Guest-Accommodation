# Test-execution evidence

This folder is the evidence for the Phase 2 deliverable *"video of executing the test cases
manually"* and for test report `TR-09` in [../design.md](../design.md).

| File | What it is |
|---|---|
| `01-guard-tests-desktop.webm` | 73 s, 1280 × 800 recording of TC-02, TC-05, TC-06, TC-11, TC-26a/b and the Settings cases TC-28 to TC-33. |
| `02-responsive-mobile.webm` | 16.5 s, 390 × 844 recording of TC-19, showing the measured horizontal overflow on three pages. |
| `screenshots/01…20-*.png` | Full-page stills of every assertion point, named after the case they prove. |
| `test-run-results.json` | The machine-readable verdicts: per case, the expected result, each check, and the raw numbers behind it. |
| `run-test-cases.js` | The script that produced all of the above. |

A dark caption bar along the bottom of every frame names the case being executed and, where it
matters, what is being faked — for example *"TC-26 · part two — a score outside 1–5. The select
cannot produce it, so the tester injects the option the way a crafted request would."* The same
caption appears in the stills, so each file identifies itself without a separate key.

Both clips are VP9/WebM — they play in Edge, Chrome and VLC. They were not transcoded to MP4
because no H.264 encoder is available on the build machine. Playwright's screencast drops frames
while the page is idle, so the clips run faster than the wall-clock session they captured.

## What the run proves

Each guard case is asserted twice: once from what the page shows, once from a direct MySQL read.
Several negative paths are submitted as hand-built POSTs the interface cannot produce, so the
server-side guard — not the hidden button or the `maxlength` attribute — is what is being tested:
a replayed interest request, an out-of-range rating, a theme value the radios never offer, a saved
search label past 80 characters, and one account deleting a row that belongs to another.

```
PASS  TC-02  duplicate email rejected, 1 row for that email
PASS  TC-05  profile email clash rejected, both rows unchanged
PASS  TC-06  wrong current password rejected, hash byte-identical, old password still works
PASS  TC-11  1 interest row after the click, still 1 after a crafted replay
PASS  TC-26a owner's crafted rate POST answered HTTP 403, 0 rows
PASS  TC-26b injected 7-star option rejected, 0 rows; valid 4/5 control stored 1 row
PASS  TC-28  dark appearance renders on Settings and on search, stored theme = dark
PASS  TC-29  crafted theme=neon rejected with a message, stored theme still = dark
PASS  TC-30  save without the request token answered HTTP 400, stored theme unchanged
PASS  TC-31  anonymous visitor to Settings lands on the login page, 0 settings controls
PASS  TC-32  81-character label saved nothing; repeating a label updated the one row in place
PASS  TC-33  crafted delete of another account's row left that row in place
PASS  TC-19  0 px horizontal overflow at 390 × 844 on search, detail and form
```

## Re-running it

The script creates three `tc-*@example.test` accounts, one listing, their saved searches and their
preferences, then deletes exactly those rows — it never drops or rebuilds the database, and it
leaves pre-existing data alone. It needs:

1. MySQL/MariaDB running with the `pg_accommodation` schema imported **and** migrations 004 and
   005 applied, which create the two tables the Settings screen writes to.
2. The app served: `php -S 127.0.0.1:8000 -t public` from the project root.
3. Node with Playwright. Microsoft Edge is enough — it does not need to download a browser:
   `PLAYWRIGHT_SKIP_BROWSER_DOWNLOAD=1 npm i playwright`, since the script launches Edge by channel.

Two paths are machine-specific and near the top of the file: `BASE` (the dev server URL) and
`MYSQL` (defaults to `C:/xampp/mysql/bin/mysql.exe`). Adjust both, then from this folder:

```bash
node run-test-cases.js
```

Output goes to `./evidence` and `./recordings` relative to the working directory.
