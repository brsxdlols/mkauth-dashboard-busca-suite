#!/bin/bash
set -euo pipefail
[ "$(id -u)" -eq 0 ] || { echo '[erro] Execute como root.' >&2; exit 1; }
admin=/opt/mk-auth/admin
[ -f "$admin/conf_admin.hhvm" ] || [ -f "$admin/conf_admin.php" ] || { echo '[erro] Tela nativa de recursos do MK-AUTH nao encontrada.' >&2; exit 1; }
[ -f "$admin/scripts/mk-auth.js" ] || [ -f "$admin/addons/addon.js" ] || { echo '[erro] Carregador nativo do MK-AUTH nao encontrado.' >&2; exit 1; }
for required in curl python3 php; do command -v "$required" >/dev/null || { echo "[erro] Comando ausente: $required" >&2; exit 1; }; done
stage=$(mktemp -d /tmp/mka-logout-option.XXXXXXXX)
trap 'rm -rf -- "$stage"' EXIT
url=https://raw.githubusercontent.com/brsxdlols/mkauth-dashboard-busca-suite/main
for relative in addons/shared/admin_logout_options.js addons/dashboard/admin_logout_value.php; do
 name=${relative##*/}
 curl -fsSL --retry 3 --connect-timeout 15 --max-time 90 -H 'Cache-Control: no-cache' "$url/$relative?cache=$(date +%s)" -o "$stage/$name"
done
php -l "$stage/admin_logout_value.php" >/dev/null
python3 - "$admin" "$stage" <<'PY'
from pathlib import Path
import hashlib,json,os,re,stat,sys,tempfile,time
admin,stage=map(Path,sys.argv[1:])
base=Path('/root/backups')
if any(p.is_symlink() for p in [base]+list(base.parents)):raise RuntimeError('Backup simbolico recusado')
base.mkdir(parents=True,exist_ok=True)
backup=Path(tempfile.mkdtemp(prefix='suite-logout-'+time.strftime('%Y%m%d-%H%M%S')+'-',dir=str(base)));backup.chmod(0o700)
start=b'/* MKA-LOGOUT-OPTION-START */';end=b'/* MKA-LOGOUT-OPTION-END */'
block=start+b"\n;(function(){if(!/\\/admin\\/conf_admin\\.(?:hhvm|php)$/.test(location.pathname))return;var s=document.createElement('script');s.charset='utf-8';s.src='/admin/addons/shared/admin_logout_options.js?v=20261231-1';document.head.appendChild(s);})();\n"+end+b'\n'
changes=[]
for relative in ('addons/shared/admin_logout_options.js','addons/dashboard/admin_logout_value.php','addons/addon.js','scripts/mk-auth.js'):
 target=admin/relative
 if target.is_symlink() or any(p.is_symlink() for p in target.parents):raise RuntimeError('Destino simbolico recusado: '+str(target))
 if relative=='scripts/mk-auth.js' and not target.exists():continue
 before=target.read_bytes() if target.exists() else None
 if relative.endswith(('admin_logout_options.js','admin_logout_value.php')):after=(stage/target.name).read_bytes()
 else:after=re.sub(re.escape(start)+b'.*?'+re.escape(end)+b'\r?\n?',b'',before or b'',flags=re.S).rstrip(b'\r\n')+b'\n'+block
 st=target.stat() if target.exists() else None
 saved=str(len(changes))+'.before'
 if before is not None:(backup/saved).write_bytes(before);(backup/saved).chmod(0o600)
 changes.append(dict(path=str(target),before=saved if before is not None else None,mode=stat.S_IMODE(st.st_mode) if st else 0o644,uid=st.st_uid if st else 0,gid=st.st_gid if st else 0,sha256=hashlib.sha256(after).hexdigest(),data=after))
applied=[]
try:
 for change in changes:
  target=Path(change['path']);target.parent.mkdir(parents=True,exist_ok=True)
  fd,name=tempfile.mkstemp(prefix='.logout-option-',dir=str(target.parent))
  try:
   with os.fdopen(fd,'wb') as output:output.write(change['data'])
   os.chmod(name,change['mode']);os.chown(name,change['uid'],change['gid']);os.replace(name,str(target));applied.append(change)
  finally:
   if os.path.exists(name):os.unlink(name)
except Exception:
 for change in reversed(applied):
  target=Path(change['path'])
  if change['before'] is None:target.unlink()
  else:target.write_bytes((backup/change['before']).read_bytes());target.chmod(change['mode']);os.chown(str(target),change['uid'],change['gid'])
 raise
records=[{k:v for k,v in change.items() if k!='data'} for change in changes]
(backup/'files.json').write_text(json.dumps(records,indent=2));(backup/'files.json').chmod(0o600)
rollback='''#!/usr/bin/env python3
from pathlib import Path
import hashlib,json,os
base=Path(__file__).resolve().parent
records=json.loads((base/'files.json').read_text())
for item in records:
 p=Path(item['path'])
 if p.is_symlink() or not str(p).startswith('/opt/mk-auth/admin/') or hashlib.sha256(p.read_bytes()).hexdigest()!=item['sha256']:raise RuntimeError('Arquivo mudou depois do patch; rollback manual necessario: '+str(p))
for item in records:
 p=Path(item['path'])
 if item['before'] is None:p.unlink()
 else:p.write_bytes((base/item['before']).read_bytes());p.chmod(item['mode']);os.chown(str(p),item['uid'],item['gid'])
print('Interface anterior restaurada; prazo salvo no banco preservado.')
'''
(backup/'rollback.py').write_text(rollback);(backup/'rollback.py').chmod(0o700)
print('[OK] Somente a opcao de logout instalada: 365 dias (prazo estendido).')
print('[OK] Prazo atual, sessoes e demais componentes preservados. Recarregue com Ctrl+F5.')
print('[backup] '+str(backup))
print('[rollback] python3 '+str(backup/'rollback.py'))
PY
