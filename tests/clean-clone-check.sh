#!/usr/bin/env bash
# Clean-clone check: rebuilds the project the way a stranger gets it, under conditions our machines do not have
# (a path with a space and non-Latin letters, Windows line endings, no .env, no vendor/, no database file).
#
# Usage: bash tests/clean-clone-check.sh [path-to-an-installed-vendor-directory]
# With the argument, that vendor/ is copied and Composer is NOT run: it cannot see a broken composer.lock
# (the lock is still checked for PHP 8.2.0 and 8.4.0 below). Run once without the argument before submitting.
# Limit: runs on the one PHP version installed; it shows that the lockfile installs on 8.2 and 8.4,
# not that the tests pass there.
# Limit: Linux only. Step 9 starts the server with setsid (util-linux), which macOS does not have, so the script cannot
# pass there: it ends with "FAIL: php artisan serve did not answer on port 8799". It was never run on macOS.
# Exit codes: 0 passed; 3 passed except that README.md or HANDOVER.md still has the open time figures; other: failed.
set -euo pipefail
umask 077

fail() { echo "FAIL: $*" >&2; exit 1; }

repo=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
vendor_arg=${1:-}
[ -z "$vendor_arg" ] || [ -d "$vendor_arg" ] || fail "the argument is not a directory: $vendor_arg"
tmp=$(mktemp -d)
echo "Working in $tmp"
serve_pid=
trap '[ -z "$serve_pid" ] || kill -- -"$serve_pid" 2>/dev/null || true' EXIT

# 2. What is not committed yet; the files the exercise gave us must be unchanged since the baseline commit.
echo "== not committed yet"
git --no-optional-locks -C "$repo" status --porcelain
git --no-optional-locks -C "$repo" diff --exit-code 516f1ad -- routes/web.php tests/Feature/PartnerSummaryTest.php \
    database/migrations/2026_01_01_000000_create_partner_reports.php fixtures \
    || fail "a starter file or a fixture differs from the baseline commit 516f1ad"

# 3. A snapshot of the working tree, committed in its own copy of the repository (the repository's git is only read).
mkdir "$tmp/snapshot"
(cd "$repo" && tar --exclude=./vendor --exclude=./node_modules -cf - .) | (cd "$tmp/snapshot" && tar -xf -)
git -C "$tmp/snapshot" add -A
git -C "$tmp/snapshot" -c user.name=check -c user.email=check@example.invalid -c commit.gpgsign=false \
    commit -q -m "snapshot of the working tree" || true

# 4. A clone in a path with a space and non-Latin letters, checked out with Windows line endings.
clone="$tmp/Північ банк clone"
git clone -q --no-checkout "$tmp/snapshot" "$clone"
echo '* text=auto eol=crlf' > "$clone/.git/info/attributes"
git -C "$clone" checkout -q
cd "$clone"

# 5. The clone must look like a fresh checkout.
grep -q $'\r' fixtures/initial.csv || fail "fixtures/initial.csv has no carriage return: the clone does not have Windows line endings"
for p in .env vendor database/database.sqlite .github CHANGELOG.md .styleci.yml; do
    [ ! -e "$p" ] || fail "$p exists in a fresh clone"
done

# 6. Composer: install from the lockfile, or copy the given vendor/; then the lock check for PHP 8.2.0 and 8.4.0.
if [ -z "$vendor_arg" ]; then
    composer install --no-interaction --no-progress
else
    cp -R "$vendor_arg" vendor
    echo "Composer was not checked in this run: vendor/ was copied from $vendor_arg"
fi
for v in 8.2.0 8.4.0; do
    d=$(mktemp -d "$tmp/lock.XXXXXX")
    cp composer.json "$d/composer.json"
    php -r '$l = json_decode(file_get_contents("composer.lock")); $l->{"platform-overrides"} = (object) ["php" => $argv[1]];
        file_put_contents($argv[2] . "/composer.lock", json_encode($l, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));' "$v" "$d"
    (cd "$d" && composer install --dry-run --no-scripts --no-interaction >/dev/null 2>"$d/err") \
        || { cat "$d/err" >&2; fail "composer.lock does not install on PHP $v"; }
    echo "composer.lock installs on PHP $v (dry run)"
done

# 7. The setup of the README, then the tests.
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan test
# The suite must not write into the application log: in a fresh clone that file is the one a real failed import writes to.
[ ! -s storage/logs/laravel.log ] || { cat storage/logs/laravel.log >&2; fail "php artisan test wrote into storage/logs/laravel.log"; }

# 8. Six imports in the order of HANDOVER.md section 3, then one failed import in the form of HANDOVER.md section 4.
check_import() {
    local file=$1 code=$2 want=$3 out rc=0
    out=$(php artisan northbank:import "fixtures/$file") || rc=$?
    echo "$out"
    [ "$rc" -eq "$code" ] || fail "northbank:import fixtures/$file exited $rc, expected $code"
    case "$out" in *"$want"*) ;; *) fail "northbank:import fixtures/$file: the output lacks: $want" ;; esac
}
check_import initial.csv 0 '2026-06-02  0 / 0 / 0.00 -> 18 / 4 / 193.45'
check_import replacement.csv 0 '2026-06-02  18 / 4 / 193.45 -> 18 / 3 / 169.70'
check_import replacement.csv 0 '2026-06-02  18 / 3 / 169.70 -> 18 / 3 / 169.70'
check_import portal.csv 1 'line 1, header'
check_import initial.csv 0 '2026-06-02  18 / 3 / 169.70 -> 18 / 4 / 193.45'
check_import replacement.csv 0 '2026-06-02  18 / 4 / 193.45 -> 18 / 3 / 169.70'
# The form HANDOVER.md gives for the record of runs. A fresh bash, because a subshell would inherit the pipefail of
# this script and the check could not see its absence: with pipefail the exit code of a failed import survives the pipe.
rc=0
bash -c 'set -o pipefail; php artisan northbank:import fixtures/portal.csv | tee -a "$1"' _ "$tmp/imports.log" || rc=$?
[ "$rc" -eq 1 ] || fail "northbank:import fixtures/portal.csv through tee exited $rc, expected 1"

# 9. The endpoint, over HTTP, against the loaded database.
setsid php artisan serve --port=8799 >"$tmp/serve.log" 2>&1 &
serve_pid=$!
up=
for _ in $(seq 1 30); do
    if curl -s -o /dev/null "http://127.0.0.1:8799/up"; then up=1; break; fi
    sleep 1
done
[ -n "$up" ] || { cat "$tmp/serve.log" >&2; fail "php artisan serve did not answer on port 8799"; }
url='http://127.0.0.1:8799/reports/partners-summary?partner=northbank-za&day='
sum='$d = json_decode(stream_get_contents(STDIN), true)["data"]; echo array_sum(array_column($d, "registrations")), " / ", array_sum(array_column($d, "first_deposits")), " / ", array_sum(array_column($d, "commission_minor")), "\n";'
body=$(curl -s "${url}2026-06-02")
[ "$body" = '{"data":[{"campaign":null,"registrations":2,"first_deposits":0,"commission_minor":-75},{"campaign":101,"registrations":11,"first_deposits":2,"commission_minor":12045},{"campaign":202,"registrations":5,"first_deposits":1,"commission_minor":5000}]}' ] \
    || fail "the body of 2026-06-02 is not the expected one: $body"
[ "$(echo "$body" | php -r "$sum")" = '18 / 3 / 16970' ] || fail "the sums of 2026-06-02 are not 18 / 3 / 16970"
body=$(curl -s "${url}2026-06-03")
[ "$body" = '{"data":[{"campaign":101,"registrations":4,"first_deposits":0,"commission_minor":0}]}' ] \
    || fail "the body of 2026-06-03 is not the expected one: $body"
[ "$(echo "$body" | php -r "$sum")" = '4 / 0 / 0' ] || fail "the sums of 2026-06-03 are not 4 / 0 / 0"
echo "the endpoint bodies and the sums equal the portal"

# 10. The run must not leave a file that git would pick up.
left=$(git status --porcelain)
[ -z "$left" ] || { echo "$left" >&2; fail "the run left files that git does not ignore"; }

# 11. The documents.
! grep -q 'Laravel is a web application framework' README.md || fail "README.md is still the stock one"
grep -q 'northbank:import' README.md || fail "README.md does not document northbank:import"
[ -f HANDOVER.md ] || fail "HANDOVER.md is missing"
if grep -q 'TO BE FILLED' README.md HANDOVER.md; then
    echo "All other checks passed."
    echo "NOT READY TO SUBMIT: README.md or HANDOVER.md still has 'TO BE FILLED' in it."
    exit 3
fi
echo "CLEAN CLONE CHECK PASSED in $tmp"
