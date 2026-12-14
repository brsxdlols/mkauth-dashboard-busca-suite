#!/bin/sh
set -eu
[ "$(id -u)" -eq 0 ] || { echo "Execute como root." >&2; exit 1; }
# This exact suite-owned diagnostic log is separate from RADIUS accounting history.
LOG_FILE=/var/log/mkauth_radius_ppp_reconcile.log
HELPER=/opt/mk-auth/scripts/mkauth-radius-log-cleanup.sh
CRON_FILE=/etc/cron.d/mkauth-radius-log-cleanup
POLICY=/etc/mkauth-suite-reconcile-logrotate.conf
[ ! -L "$LOG_FILE" ] && [ ! -L "$HELPER" ] && [ ! -L "$POLICY" ] && [ ! -L "$CRON_FILE" ] || exit 1
command -v logrotate >/dev/null 2>&1 || { echo '[aviso] logrotate ausente; log existente preservado.'; exit 0; }
EXISTING_GLOBAL=0
if [ -f "$POLICY" ] && ! grep -q '^# mka-suite-reconcile-logrotate-v1$' "$POLICY"; then
  echo '[aviso] Politica personalizada do reconciliador preservada; revisao manual necessaria.' >&2
  exit 1
fi
if grep -rlF "$LOG_FILE" /etc/logrotate.d 2>/dev/null | grep -q .; then
  echo '[aviso] Rotacao global existente preservada; limite personalizado nao alterado. Removida apenas a truncagem incondicional do helper.' >&2
  logrotate -d /etc/logrotate.conf >/dev/null 2>&1
  EXISTING_GLOBAL=1
fi
mkdir -p /opt/mk-auth/scripts
# A private policy avoids duplicate global logrotate includes.
if [ "$EXISTING_GLOBAL" -eq 0 ]; then
cat > "$POLICY" <<'POLICY_EOF'
# mka-suite-reconcile-logrotate-v1
/var/log/mkauth_radius_ppp_reconcile.log {
    size 20M
    rotate 7
    missingok
    notifempty
    compress
    copytruncate
}
POLICY_EOF
chmod 0600 "$POLICY"
logrotate -d "$POLICY" >/dev/null 2>&1
fi
if [ "$EXISTING_GLOBAL" -eq 1 ]; then
cat > "$HELPER" <<'HELPER_GLOBAL_EOF'
#!/bin/sh
set -eu
exec /usr/sbin/logrotate /etc/logrotate.conf
HELPER_GLOBAL_EOF
else
cat > "$HELPER" <<'HELPER_EOF'
#!/bin/sh
set -eu
exec /usr/sbin/logrotate -s /var/lib/mkauth-suite-reconcile-logrotate.status /etc/mkauth-suite-reconcile-logrotate.conf
HELPER_EOF
fi
chmod 0750 "$HELPER"
sh -n "$HELPER"
cat > "$CRON_FILE" <<'CRON_EOF'
SHELL=/bin/sh
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
7,17,27,37,47,57 * * * * root /opt/mk-auth/scripts/mkauth-radius-log-cleanup.sh
CRON_EOF
chmod 0644 "$CRON_FILE"
"$HELPER"
echo '[OK] Verificacao de rotacao instalada; politica existente e historico preservados.'
