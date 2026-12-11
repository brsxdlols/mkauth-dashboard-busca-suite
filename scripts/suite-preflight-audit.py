#!/usr/bin/env python3
"""Bounded, read-only, manual audit. No services, grants, DNS or database changes."""
import argparse, concurrent.futures, datetime, json, os, pathlib, re, shutil, socket, stat, subprocess, time

def command(argv, seconds=2):
    started=time.monotonic()
    try:
        p=subprocess.run(argv,stdout=subprocess.PIPE,stderr=subprocess.DEVNULL,timeout=seconds,check=False)
        return {"ok":p.returncode==0,"exit":p.returncode,"milliseconds":round((time.monotonic()-started)*1000,2)}
    except subprocess.TimeoutExpired:return {"ok":False,"reason":"timeout","milliseconds":round((time.monotonic()-started)*1000,2)}
    except OSError:return {"ok":False,"reason":"unavailable"}

def file_metadata(path):
    p=pathlib.Path(path)
    try:
        s=p.lstat()
        return {"exists":True,"symlink":stat.S_ISLNK(s.st_mode),"mode":oct(stat.S_IMODE(s.st_mode)),"uid":s.st_uid,"gid":s.st_gid,"bytes":s.st_size}
    except OSError:return {"exists":False}

def dns_check(family):
    # A separate bounded process avoids an uninterruptible resolver thread.
    code="import socket;socket.getaddrinfo(socket.gethostname(),None,"+str(int(family))+")"
    return command([os.sys.executable,"-c",code])

def php_workers():
    result={"workers":0,"lock_waiters":0,"session_file_holders":0,"session_lock_waiters":0,"by_process_name":{},"unreadable":0}
    for p in pathlib.Path('/proc').glob('[0-9]*'):
        try:
            name=(p/'comm').read_text().strip()
            if not (name.startswith(('php','lsphp')) or name in ('apache2','httpd','hhvm')):continue
            result['workers']+=1;result['by_process_name'][name]=result['by_process_name'].get(name,0)+1
            wchan=(p/'wchan').read_text().strip()
            if 'lock' in wchan:result['lock_waiters']+=1
            for fd in (p/'fd').iterdir():
                try:
                    if pathlib.Path(os.readlink(str(fd))).name.startswith('sess_'):
                        result['session_file_holders']+=1
                        if 'lock' in wchan:result['session_lock_waiters']+=1
                        break
                except OSError:pass
        except (OSError,UnicodeError):result['unreadable']+=1
    # Counts only. Never expose session filenames, cookie values or command lines.
    return result

def cron_summary():
    summary=[]
    for p in pathlib.Path('/etc/cron.d').glob('*'):
        if not p.is_file() or p.is_symlink():continue
        if not any(x in p.name.lower() for x in ('mka','radius','guardian','cgnat','ipv6','sistel')):continue
        try:
            jobs=[]
            for line in p.read_text(errors='replace').splitlines():
                parts=line.split()
                if not line.lstrip().startswith('#') and len(parts)>=7 and '=' not in parts[0]:
                    jobs.append({"schedule":" ".join(parts[:5]),"uses_flock":'flock' in line})
            summary.append({"file":p.name,"jobs":jobs})
        except OSError:pass
    return summary

def memory_summary():
    allowed={'MemTotal','MemAvailable','SwapTotal','SwapFree'}
    values={}
    try:
        for line in pathlib.Path('/proc/meminfo').read_text().splitlines():
            key,value=line.split(':',1)
            if key in allowed:values[key+'_kib']=int(value.split()[0])
    except (OSError,ValueError):pass
    values['logical_cpus']=os.cpu_count()
    return values

def apache_limits():
    allowed={'MaxRequestWorkers','ServerLimit','FcgidMaxProcesses','FcgidIOTimeout','FcgidBusyTimeout','FcgidConnectTimeout','FcgidMaxRequestsPerProcess'}
    limits=[]
    paths=[]
    for pattern in ('apache2.conf','mods-enabled/*.conf','conf-enabled/*.conf','sites-enabled/*.conf'):paths.extend(pathlib.Path('/etc/apache2').glob(pattern))
    for path in paths:
        try:
            if path.stat().st_size>262144:continue
            for line in path.read_text(errors='replace').splitlines():
                fields=line.split('#',1)[0].split()
                if len(fields)==2 and fields[0] in allowed and fields[1].isdigit():limits.append({'file':str(path),'directive':fields[0],'value':int(fields[1])})
        except OSError:pass
    return {'configured_limits':limits,'note':'Configuration inventory; not a measurement of busy Apache/FPM workers'}

def authentication_hooks():
    hooks=[]
    for path in [pathlib.Path('/opt/mk-auth/admin')/x for x in ('.htaccess','addons/.htaccess','addons/dashboard/.htaccess','addons/busca_inteligente/.htaccess')]:
        try:
            scope='global'
            for line in path.read_text(errors='replace').splitlines():
                stripped=line.strip()
                if stripped.startswith(('<FilesMatch ','<Files ')):scope=stripped[:300]
                elif stripped.startswith(('</FilesMatch','</Files>')):scope='global'
                if re.match(r'^php_(?:value|admin_value)\s+auto_prepend_file\s+',stripped):
                    value=stripped.split(None,2)[2].strip('"'+chr(39))
                    hooks.append({'file':str(path),'scope':scope,'prepend_path':value if re.fullmatch(r'/[A-Za-z0-9_./-]+',value) else '[nonstandard value withheld]'})
        except OSError:pass
    return hooks

def log_summary():
    logs=[]
    markers=('Undefined index','Undefined array key','session_start','session_write_close','MaxRequestWorkers','scoreboard is full','Maximum execution time')
    for name in ('/var/log/apache2/error.log','/var/log/php_errors.log','/var/log/mkauth_radius_ppp_reconcile.log','/var/log/freeradius/radius.log'):
        path=pathlib.Path(name);item={'path':name,'metadata':file_metadata(name)}
        if path.is_file() and not path.is_symlink() and name.endswith('error.log'):
            try:
                with path.open('rb') as stream:
                    stream.seek(max(0,path.stat().st_size-65536));text=stream.read(65536).decode(errors='replace')
                item['last_64kib_keyword_counts']={key:text.count(key) for key in markers}
            except OSError:pass
        logs.append(item)
    return logs

def audit():
    now=datetime.datetime.now(datetime.timezone.utc).isoformat()
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
        futures=[pool.submit(dns_check,f) for f in (socket.AF_INET,socket.AF_INET6)]
        dns=dict(zip(('ipv4','ipv6'),[f.result() for f in futures]))
    host_entries=0
    try:
        hostname=socket.gethostname()
        for line in pathlib.Path('/etc/hosts').read_text().splitlines():
            fields=line.split('#',1)[0].split()
            if hostname in fields[1:]:host_entries+=1
    except OSError:pass
    sudoers=[]
    for p in pathlib.Path('/etc/sudoers.d').glob('*'):
        if 'mkbot' not in p.name.lower():continue
        item={"file":p.name,"metadata":file_metadata(p)}
        if shutil.which('visudo'):item['syntax']=command(['visudo','-cf',str(p)])
        sudoers.append(item)
    disk=shutil.disk_usage('/')
    return {"schema":1,"timestamp_utc":now,"mode":"diagnostic-only","dns":dns,"hosts_matching_hostname_entries":host_entries,
      "mkbot_sudoers":sudoers,"workers":php_workers(),"suite_cron":cron_summary(),"memory":memory_summary(),"apache":apache_limits(),"authentication_hooks":authentication_hooks(),"logs":log_summary(),
      "load_average":os.getloadavg(),"disk":{"total":disk.total,"free":disk.free},
      "limits":["No corrective changes or database queries performed","Lock waiters include kernel locks other than PHP sessions","Apache/FPM capacity and SQL plans require explicit environment-specific diagnostics","Does not execute sudo as mkbot or grant permissions"]}

if __name__=='__main__':
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--json',action='store_true',help='Emit the machine-readable diagnostic (default).')
    parser.parse_args()
    print(json.dumps(audit(),ensure_ascii=True,indent=2))
