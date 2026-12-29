#!/bin/sh
set -eu
[ "$(id -u)" -eq 0 ] || { echo "Execute como root." >&2; exit 1; }
# This exact suite-owned diagnostic log is separate from RADIUS accounting history.
LOG_FILE=/var/log/mkauth_radius_ppp_reconcile.log
HELPER=/opt/mk-auth/scripts/mkauth-radius-log-cleanup.sh
PREPARE=/opt/mk-auth/scripts/mkauth-reconcile-log-prepare.py
CRON_FILE=/etc/cron.d/mkauth-radius-log-cleanup
POLICY=/etc/mkauth-suite-reconcile-logrotate.conf
[ ! -L "$PREPARE" ] && [ ! -L "$LOG_FILE" ] && [ ! -L "$HELPER" ] && [ ! -L "$POLICY" ] && [ ! -L "$CRON_FILE" ] || exit 1
command -v logrotate >/dev/null 2>&1 || { echo '[aviso] logrotate ausente; log existente preservado.'; exit 0; }
EXISTING_GLOBAL=0
if [ -f "$POLICY" ] && ! grep -q '^# mka-suite-reconcile-logrotate-v1$' "$POLICY"; then
  echo '[aviso] Politica personalizada do reconciliador preservada; revisao manual necessaria.' >&2
  exit 1
fi
if grep -rlF "$LOG_FILE" /etc/logrotate.d 2>/dev/null | grep -q .; then
  echo '[aviso] Rotacao global existente encontrada; somente o log do reconciliador sera processado, com a politica existente.' >&2
  EXISTING_GLOBAL=1
fi
mkdir -p /opt/mk-auth/scripts
SOURCE_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
install -m 0700 "$SOURCE_DIR/prepare-reconcile-log.py" "$PREPARE"
# Extract only the exact diagnostic-log stanza. Never execute unrelated global
# rotations: third-party duplicate entries must not abort Suite installation.
if [ "$EXISTING_GLOBAL" -eq 1 ]; then
  python3 - "$LOG_FILE" "$POLICY" <<'PY_POLICY'
from pathlib import Path
import re, shlex, sys, os, tempfile
log, destination = sys.argv[1:]
found = []
for path in sorted(Path('/etc/logrotate.d').iterdir()):
    if not path.is_file() or path.is_symlink(): continue
    source = path.read_text()
    # Literal grouped paths may share a policy. Extract only our own log;
    # never rotate the other members or execute hooks from a grouped stanza.
    for match in re.finditer(r'([^{}]+)\{([^{}]*)\}', source):
        paths = shlex.split(match.group(1), comments=True)
        if log not in paths: continue
        if not paths or any(not p.startswith('/') or any(c in p for c in '*?[]') for p in paths):
            raise SystemExit('Cabecalho personalizado nao suportado; original preservado: '+str(path))
        body = match.group(2)
        tokens = shlex.split(body, comments=True)
        flags = {'daily','weekly','monthly','yearly','hourly','missingok','notifempty','ifempty',
                 'compress','nocompress','delaycompress','nodelaycompress','copytruncate',
                 'nocopytruncate','dateext','nodateext','noolddir','nomail','nosharedscripts'}
        values = {'size','minsize','maxsize','rotate','maxage','minage','start','dateformat'}
        i = 0
        while i < len(tokens):
            token = tokens[i]; i += 1
            if token in flags: continue
            if token in values and i < len(tokens) and re.match(r'^[A-Za-z0-9%+_.:-]+$',tokens[i]):
                i += 1; continue
            raise SystemExit('Diretiva personalizada nao suportada na rotacao isolada: '+token+'; politica preservada.')
        # copytruncate keeps the running producer's descriptor valid; do not infer
        # reopen hooks or execute custom scripts outside this one diagnostic log.
        if 'copytruncate' not in tokens or 'nocopytruncate' in tokens:
            raise SystemExit('Politica sem copytruncate; revisao manual necessaria. Original preservado.')
        found.append(log+' {\n'+body.strip()+'\n}\n')
if len(found) != 1:
    raise SystemExit('Esperada uma unica politica literal do reconciliador; encontradas '+str(len(found))+'. Originais preservados.')
path = Path(destination)
fd, temp = tempfile.mkstemp(prefix='.suite-logrotate-', dir=str(path.parent))
try:
    with os.fdopen(fd,'w') as stream:
        stream.write('# mka-suite-reconcile-logrotate-v1\n'+found[0])
    os.chmod(temp,0o600);os.replace(temp,str(path))
finally:
    if os.path.exists(temp): os.unlink(temp)
PY_POLICY
else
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
fi
chmod 0600 "$POLICY"
# Show the actual parser error instead of silently stopping at preparation.
logrotate -d "$POLICY" >/dev/null
if [ "$EXISTING_GLOBAL" -eq 1 ]; then
cat > "$HELPER" <<'HELPER_GLOBAL_EOF'
#!/bin/sh
set -eu
# Reuse the global state to avoid rotating the same log twice on the same day.
python3 /opt/mk-auth/scripts/mkauth-reconcile-log-prepare.py
exec /usr/sbin/logrotate /etc/mkauth-suite-reconcile-logrotate.conf
HELPER_GLOBAL_EOF
else
cat > "$HELPER" <<'HELPER_EOF'
#!/bin/sh
set -eu
python3 /opt/mk-auth/scripts/mkauth-reconcile-log-prepare.py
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
