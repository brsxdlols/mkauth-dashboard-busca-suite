#!/usr/bin/env python3
"""Remove only verified legacy overlaps from mkauth-controle, retaining native policies."""
from pathlib import Path
import argparse,fnmatch,json,os,re,subprocess,shutil
NATIVE=('apache2','freeradius','rsyslog','check_backup_freeradius','mkauth-suite-cleanup')
DIRECTIVES={'daily','rotate 7','missingok','notifempty','compress','delaycompress','copytruncate'}
class Preserved(RuntimeError):pass

def parse_legacy(text):
    clean=re.sub(r'(?m)#.*$','',text);blocks=[];position=0
    for match in re.finditer(r'([^{}]+)\{([^{}]*)\}',clean):
        if clean[position:match.start()].strip():raise Preserved('Estrutura personalizada em mkauth-controle; preservada')
        paths=match[1].split();directives={line.strip() for line in match[2].splitlines() if line.strip()}
        if not paths or any(not p.startswith('/var/log/') for p in paths) or directives!=DIRECTIVES:
            raise Preserved('Politica personalizada em mkauth-controle; preservada')
        blocks.append((paths,match[2]));position=match.end()
    if clean[position:].strip() or not blocks:raise Preserved('Politica mkauth-controle nao reconhecida; preservada')
    return blocks

def native_paths(directory):
    paths=[]
    for name in NATIVE:
        p=directory/name
        if not p.is_file() or p.is_symlink():continue
        # Header-only paths; commands/scripts in native blocks are never executed or changed.
        inside=False;script=False
        for line in p.read_text().splitlines():
            line=line.split('#',1)[0].strip()
            if script:
                if line=='endscript':script=False
                continue
            if inside:
                if line in ('postrotate','prerotate','firstaction','lastaction'):script=True
                if line=='}':inside=False
                continue
            header=line.split('{',1)[0].strip()
            if header:
                words=header.split()
                if all(word.startswith('/var/log/') for word in words):paths.extend(words)
            if '{' in line:inside=True
    return paths

def repair_legacy(root,backup,validator=None):
    backup.mkdir(parents=True,exist_ok=False,mode=0o700)
    directory=root/'etc/logrotate.d';target=directory/'mkauth-controle'
    if not target.exists():return {'status':'absent','removed_paths':[]}
    if target.is_symlink():raise Preserved('Link mkauth-controle preservado')
    original=target.read_bytes()
    if original==b'# Legacy overlaps removed; native policies preserved.\n':return {'status':'unchanged','removed_paths':[]}
    blocks=parse_legacy(original.decode('utf-8'));native=native_paths(directory)
    removed=[];new=[]
    for paths,body in blocks:
        keep=[]
        for path in paths:
            if any(path==other or ('*' not in path and fnmatch.fnmatchcase(path,other)) for other in native):removed.append(path)
            else:keep.append(path)
        if keep:new.append('\n'.join(keep)+'\n{'+body+'}\n')
    if not removed:return {'status':'unchanged','removed_paths':[]}
    (backup/'mkauth-controle.before').write_bytes(original);os.chmod(str(backup/'mkauth-controle.before'),0o600)
    result='\n'.join(new).encode() if new else b'# Legacy overlaps removed; native policies preserved.\n'
    attrs=target.stat();temporary=target.with_name(target.name+'.suite-next')
    if temporary.exists() or temporary.is_symlink():raise Preserved('Arquivo temporario inesperado; politica preservada')
    try:
        temporary.write_bytes(result);os.chmod(str(temporary),attrs.st_mode&0o777)
        if hasattr(os,'chown'):os.chown(str(temporary),attrs.st_uid,attrs.st_gid)
        os.replace(str(temporary),str(target))
        if validator is not None:code,output=validator()
        elif root==Path('/'):
            check=subprocess.run(['/usr/sbin/logrotate','-d','/etc/logrotate.conf'],stdout=subprocess.PIPE,stderr=subprocess.STDOUT,universal_newlines=True,timeout=30);code,output=check.returncode,check.stdout
        else:code,output=0,''
        (backup/'validation.log').write_text(output)
        if code:raise Preserved('Validacao ainda apresenta conflitos; mkauth-controle original restaurado')
    except Exception:
        target.write_bytes(original);os.chmod(str(target),attrs.st_mode&0o777)
        if hasattr(os,'chown'):os.chown(str(target),attrs.st_uid,attrs.st_gid)
        if temporary.exists():temporary.unlink()
        raise
    report={'status':'repaired','removed_paths':removed,'native_policies_unchanged':True}
    (backup/'result.json').write_text(json.dumps(report,indent=2));return report

def repair(root,backup,validator=None):
    backup.mkdir(parents=True,exist_ok=False,mode=0o700)
    directory=root/'etc/logrotate.d';moved=[]
    target=directory/'mkauth-controle'
    original=target.read_bytes() if target.is_file() and not target.is_symlink() else None
    attrs=target.stat() if original is not None else None
    try:
        for name in NATIVE:
            canonical=directory/name
            if canonical.is_symlink() or not canonical.is_file():continue
            for candidate in directory.glob(name+'.bak-*'):
                if not re.fullmatch(re.escape(name)+r'\.bak-\d{8}-\d{6}',candidate.name):continue
                if candidate.is_symlink() or not candidate.is_file():continue
                if candidate.read_bytes()!=canonical.read_bytes():continue
                saved=backup/candidate.name
                shutil.move(str(candidate),str(saved));moved.append((candidate,saved))
        report=repair_legacy(root,backup/'legacy',validator)
        if moved:
            if validator is not None:code,output=validator()
            elif root==Path('/'):
                check=subprocess.run(['/usr/sbin/logrotate','-d','/etc/logrotate.conf'],stdout=subprocess.PIPE,stderr=subprocess.STDOUT,universal_newlines=True,timeout=30);code,output=check.returncode,check.stdout
            else:code,output=0,''
            (backup/'validation.log').write_text(output)
            if code:raise Preserved('Validacao global falhou; regras e copias restauradas')
            report['status']='repaired'
        report['inactive_identical_backups']=[p.name for p,s in moved]
        (backup/'result.json').write_text(json.dumps(report,indent=2));return report
    except Exception:
        if original is not None:
            target.write_bytes(original);os.chmod(str(target),attrs.st_mode&0o777)
            if hasattr(os,'chown'):os.chown(str(target),attrs.st_uid,attrs.st_gid)
        for candidate,saved in reversed(moved):shutil.move(str(saved),str(candidate))
        raise

if __name__=='__main__':
    parser=argparse.ArgumentParser();parser.add_argument('backup',type=Path);parser.add_argument('--root',type=Path,default=Path('/'));args=parser.parse_args()
    try:
        report=repair(args.root,args.backup);print('[logs] Sobreposicoes legadas: '+report['status']+'; '+str(len(report['removed_paths']))+' caminho(s) removido(s) da regra duplicada.')
    except Preserved as error:print('[aviso] Regras de log preservadas: '+str(error)+'; backup '+str(args.backup))
