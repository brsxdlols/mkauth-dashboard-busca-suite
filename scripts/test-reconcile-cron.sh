#!/bin/sh
# Isolated schedule tests, without installing cron or contacting any NAS.
set -eu
dir=$(mktemp -d)
trap 'rm -rf -- "$dir"' EXIT HUP INT TERM
base=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
sed -n '/^# BEGIN MKA-CRON-PRESERVE$/,/^# END MKA-CRON-PRESERVE$/p' "$base/install-radius-reconcile.sh" > "$dir/function.sh"
. "$dir/function.sh"
unset CRON_INTERVAL
printf '%s\n' '3,13,23,33,43,53 * * * * root /usr/bin/php /opt/mk-auth/scripts/mkauth_radius_ppp_reconcile.php --apply' > "$dir/cron"
[ "$(mka_reconcile_schedule "$dir/cron")" = '3,13,23,33,43,53 * * * *' ]
CRON_INTERVAL='*/7 * * * *'; export CRON_INTERVAL
[ "$(mka_reconcile_schedule "$dir/cron")" = '*/7 * * * *' ]
unset CRON_INTERVAL
printf '%s\n' '0 * * * * root /unknown/command' > "$dir/cron"
if mka_reconcile_schedule "$dir/cron" >/dev/null 2>&1; then exit 1; fi
printf '%s\n' '*/2 * * * * root php mkauth_radius_ppp_reconcile.php' '*/3 * * * * root php mkauth_radius_ppp_reconcile.php' > "$dir/cron"
if mka_reconcile_schedule "$dir/cron" >/dev/null 2>&1; then exit 1; fi
rm "$dir/cron"
new=$(mka_reconcile_schedule "$dir/cron")
[ "$new" = "$(mka_reconcile_schedule "$dir/cron")" ]
[ "$(printf '%s' "$new" | cut -d ' ' -f 1 | tr ',' '\n' | wc -l)" -ge 5 ]
echo 'PASS preserve custom schedule, explicit override, ambiguous/unknown rejection and stable new-install spread'
