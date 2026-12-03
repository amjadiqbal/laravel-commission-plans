#!/usr/bin/env bash
# Local CI. No GitHub workflow runs. Usage: scripts/ci-local.sh
set -euo pipefail
cd "$(dirname "$0")/.."
echo "== identity"; test "$(git log -1 --format=%an)" = "Amjad Iqbal" || { echo "wrong commit author"; exit 1; }
echo "== no co-author line"; if git log --format=%B | grep -qi "co-authored-by"; then echo "co-author line found"; exit 1; fi
echo "== lint"; find src tests config database routes -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null
echo "== forbidden features (src/config must not mention fee/ROI payouts as features)"
if grep -rniE "enroll?ment_fee|signup_bonus|daily_return|roi_percent" src config routes resources | grep -v PlanGuard.php; then echo "forbidden feature reference"; exit 1; fi
echo "== no brown"
if grep -rnIiE --exclude-dir=src "#(8b4513|a0522d|d2691e|cd853f|deb887|d2b48c|800000|5c4033)|\b(brown|maroon|sienna|chocolate|tan)\b" resources art README.md 2>/dev/null | grep -v "tan[a-z]" ; then echo "brown found"; exit 1; fi
echo "== phpunit"; vendor/bin/phpunit
echo "CI OK"
