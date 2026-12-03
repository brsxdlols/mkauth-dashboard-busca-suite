#!/usr/bin/env python3
"""Install the Dashboard policy and its optional native-form visual helper."""
from pathlib import Path
import argparse,json,os,re,shutil,subprocess

START=b'/* MKA-DASHBOARD-PG-FLAGS-START */'
END=b'/* MKA-DASHBOARD-PG-FLAGS-END */'
BLOCK=START+b"\n;(function(){if(!/\\/cliente_(alt|ins)\\.(hhvm|php)$/.test(location.pathname))return;var s=document.createElement('script');s.src='/admin/addons/dashboard/pg_flags_form.js?v=20261203-2';document.head.appendChild(s);})();\n"+END+b'\n'
def patch_loader(raw):
    return re.sub(re.escape(START)+b'.*?'+re.escape(END)+b'\r?\n?',b'',raw,flags=re.S).rstrip(b'\r\n')+b'\n'+BLOCK
def install(admin,backup):
    root=Path(__file__).resolve().parent.parent
    backup.mkdir(parents=True,exist_ok=False,mode=0o700)
    result=subprocess.run(['php',str(root/'scripts/install-dashboard-pg-flags.php')],stdout=subprocess.PIPE,stderr=subprocess.STDOUT,universal_newlines=True)
    (backup/'database-install.log').write_text(result.stdout)
    os.chmod(str(backup/'database-install.log'),0o600)
    if result.returncode:raise RuntimeError('Configuração PGCORTE/PGAVISO não instalada; consulte o backup')
    records=[]
    for rel in ['addons/addon.js','scripts/mk-auth.js']:
        path=admin/rel
        if path.is_symlink():raise RuntimeError('Loader simbólico preservado')
        if not path.exists() and rel!='addons/addon.js':continue
        old=path.read_bytes() if path.exists() else b''
        saved=backup/rel;saved.parent.mkdir(parents=True,exist_ok=True);saved.write_bytes(old)
        updated=patch_loader(old);staged=path.with_name(path.name+'.pg-next')
        fd=os.open(str(staged),os.O_CREAT|os.O_EXCL|os.O_WRONLY,0o644)
        with os.fdopen(fd,'wb') as stream:stream.write(updated)
        if path.exists():
            attrs=path.stat();os.chmod(str(staged),attrs.st_mode & 0o777);os.chown(str(staged),attrs.st_uid,attrs.st_gid)
        os.replace(str(staged),str(path));records.append(rel)
    (backup/'loaders.json').write_text(json.dumps(records))
    print(result.stdout.strip())
if __name__=='__main__':
    parser=argparse.ArgumentParser();parser.add_argument('admin',type=Path);parser.add_argument('backup',type=Path);args=parser.parse_args()
    install(args.admin,args.backup)
