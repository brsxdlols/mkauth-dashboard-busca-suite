#!/usr/bin/env python3
"""Exercise the real report-copy installation block inside a disposable tree."""
from pathlib import Path
import tempfile,subprocess,re,shlex,os
source=Path(__file__).resolve().parent.parent
shell=(source/'install.sh').read_text()
start=shell.index('for addon in ',shell.index('echo "[3/8] Instalando arquivos"'))
end=shell.index('python3 "${SCRIPT_DIR}/scripts/install-report-menus.py"',start)
block='mka_backup_copy() { cp -a "$1" "$2"; }\n'+shell[start:end]
with tempfile.TemporaryDirectory(prefix='mka-offline-install-')as tmp:
 root=Path(tmp);package=root/'package';target=root/'admin/addons';backup=root/'backup'
 (backup/'addons').mkdir(parents=True)
 (package/'scripts').mkdir(parents=True)
 (package/'scripts/install-art-pdf.sh').write_text('#!/bin/sh\nexit 0\n')
 for name in ['rel_clientes','graf_faturamento','rel_cli_offline','clientes_score','rel_plano','rel_bloqueados','rel_desativados']:
  d=package/'addons'/name;d.mkdir(parents=True);(d/'index.php').write_text('<?php // fixture')
 critical=['rel_cli_offline/config.php','rel_cli_offline/offline-filters.php','rel_cli_offline/offline-settings.php','rel_cli_offline/offline-disconnect.php','rel_desativados/index.php','rel_desativados/config.php','rel_desativados/registrar_retirada.php']
 for name in critical:(package/'addons'/name).write_bytes((source/'addons'/name).read_bytes())
 d=target/'rel_cli_offline';d.mkdir(parents=True);old=b"<?php $legacyHost='localhost';";(d/'config.php').write_bytes(old);(d/'preferences.json').write_text('{"keep":"existing"}')
 command='set -eu\nSCRIPT_DIR='+shlex.quote(package.as_posix())+'\nTARGET_ADDONS_DIR='+shlex.quote(target.as_posix())+'\nBACKUP_DIR='+shlex.quote(backup.as_posix())+'\nlint_file(){ php -l "$1" >/dev/null; }\n'+block
 subprocess.run([os.environ.get('BASH_BIN','bash'),'-c',command],check=True)
 assert (d/'config.php').read_bytes()==(source/'addons/rel_cli_offline/config.php').read_bytes()
 assert (backup/'addons/rel_cli_offline/config.php').read_bytes()==old
 assert (d/'preferences.json').read_text()=='{"keep":"existing"}'
 for name in critical:assert (target/name).is_file()
 print('PASS actual installer replaces stale Offline config, keeps backup/preferences and installs both report packages')

