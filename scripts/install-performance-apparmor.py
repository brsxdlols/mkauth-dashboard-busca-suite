#!/usr/bin/env python3
"""Allow the PHP pools serving admin/addons to write private diagnostic state."""
from pathlib import Path
import argparse, shutil, subprocess, re, json, shlex

LOCK_RULES = '# Private Suite admission and indicator-cache files; worker-owned, no execution.\nowner /tmp/mka-suite-auto-*/ rw,\nowner /tmp/mka-suite-auto-*/*.lock rwk,\nowner /tmp/mka-suite-cache-*/ rw,\nowner /tmp/mka-suite-cache-*/*.json rw,\nowner /tmp/mka-suite-cache-*/*.json.lock rwk,\nowner /tmp/mka-suite-cache-*/.cache-* rw,\n'

RULES = """# MK-AUTH suite: private diagnostic files only; no execution permission.
/var/lib/mkauth-suite-performance/ rw,
owner /var/lib/mkauth-suite-performance/*.json rwk,
owner /var/lib/mkauth-suite-performance/*.runs rwk,
/var/lib/mkauth-suite-performance/optimization.lock rwk,
/opt/mk-auth/dados/suite-time-monitor/ rw,
/opt/mk-auth/dados/suite-time-monitor/status.json r,
/opt/mk-auth/dados/suite-time-monitor/queue.lock rwk,
# Native boleto PDF generation: locks owned by the PHP worker only.
owner /opt/mk-auth/print_pdf/boletos/**.suite.lock rwk,
owner /opt/mk-auth/dados/suite-time-monitor/.request-*.tmp rw,
owner /opt/mk-auth/dados/suite-time-monitor/request.json rw,
"""
RULES += LOCK_RULES
INCLUDE = "  #include if exists <local/mkauth-suite-performance>"

def diagnostic_pools(apache):
    pools = {"admin"}
    block = re.search(r'<Directory\s+[\"]?/opt/mk-auth/admin/addons[\"]?\s*>(.*?)</Directory>', apache, re.S)
    if block:
        handler = re.search(r'/run/php-(admin|central)\.sock', block.group(1))
        if not handler:
            raise ValueError("Processo PHP dos addons nao reconhecido.")
        pools.add(handler.group(1))
    return sorted(pools)

def patched_profile(source):
    if not re.search(r"/opt/mk-auth/hhvm/[0-9-]+/bin/php-(admin|central)(?:\s+flags=\([a-z_, \t]+\))?\s*\{", source):
        raise ValueError("Perfil PHP nativo nao reconhecido.")
    # Replace the initial admin-only hook if it was installed while diagnosing.
    source = source.replace("local/mkauth-suite-php-admin", "local/mkauth-suite-performance")
    if "local/mkauth-suite-performance" in source:
        return source
    end = re.search(r"\n}\s*$", source)
    if not end:
        raise ValueError("Fim do perfil AppArmor nao reconhecido.")
    return source[:end.start()] + "\n" + INCLUDE + source[end.start():]

def install_apache_indicator_locks(root, backup, loader):
    profile = root / 'apache2.d/admin'
    parent = root / 'usr.sbin.apache2'
    if not profile.is_file() or not parent.is_file():
        return False
    source = profile.read_text()
    if not re.match(r'^\s*\^admin\s*\{', source) or not re.search(r'\n}\s*$', source):
        raise ValueError('Subperfil Apache administrativo nao reconhecido.')
    if '#include <apache2.d>' not in parent.read_text():
        raise ValueError('Inclusao dos subperfis Apache nao reconhecida.')
    include = '  #include if exists <local/mkauth-suite-indicator-locks>'
    candidate = source if include in source else re.sub(r'\n}(\s*)$', '\n'+include+'\n}'+r'\1', source)
    local = root / 'local/mkauth-suite-indicator-locks'
    previous = local.read_bytes() if local.exists() else None
    backup.mkdir(parents=True, exist_ok=True)
    shutil.copy2(profile, backup / 'apache-admin-before')
    if previous is not None:
        (backup / 'apache-indicator-locks-before').write_bytes(previous)
    local.parent.mkdir(exist_ok=True)
    try:
        local.write_text(LOCK_RULES)
        local.chmod(0o644)
        profile.write_text(candidate)
        for options in (['-Q', '-T'], ['-r', '-T']):
            result = subprocess.run([loader]+options+[str(parent)], capture_output=True, text=True)
            if result.returncode:
                (backup / 'apache-indicator-locks-error.log').write_text(result.stdout+result.stderr)
                raise RuntimeError('AppArmor Apache recusou a regra; alteracao revertida.')
    except Exception:
        profile.write_text(source)
        if previous is None:
            if local.exists(): local.unlink()
        else:
            local.write_bytes(previous)
        subprocess.run([loader, '-r', '-T', str(parent)], capture_output=True)
        raise
    commands = ['#!/bin/sh', 'set -eu', 'cp -p '+shlex.quote(str(backup/'apache-admin-before'))+' '+shlex.quote(str(profile))]
    commands.append(('rm -f '+shlex.quote(str(local))) if previous is None else ('cp -p '+shlex.quote(str(backup/'apache-indicator-locks-before'))+' '+shlex.quote(str(local))))
    commands.append(shlex.quote(loader)+' -r -T '+shlex.quote(str(parent)))
    rollback=backup/'rollback-apache-indicator-locks.sh'
    rollback.write_text('\n'.join(commands)+'\n');rollback.chmod(0o700)
    print('[apparmor] Travas dos indicadores autorizadas no Apache administrativo.')
    return True

def install_legacy_indicator_locks(root, backup, loader):
    applied = []
    local = root / 'local/mkauth-suite-indicator-locks'
    previous = local.read_bytes() if local.exists() else None
    include = '  #include if exists <local/mkauth-suite-indicator-locks>'
    profiles = []
    if local.is_symlink(): raise ValueError('Inclusao AppArmor simbolica preservada.')
    for profile in sorted(root.glob('usr.sbin.php-fpm*')):
        if not re.fullmatch(r'usr[.]sbin[.]php-fpm[0-9]+[.][0-9]+', profile.name): continue
        if profile.is_symlink(): raise ValueError('Perfil PHP-FPM simbolico preservado.')
        source = profile.read_text()
        executable = '/usr/sbin/' + profile.name[len('usr.sbin.'):]
        if not re.search(r'(?m)^'+re.escape(executable)+r'(?:\s+flags=\([^)]*\))?\s*\{', source): continue
        if not re.search(r'\n}\s*$', source): raise ValueError('Fim do perfil PHP-FPM nao reconhecido.')
        candidate = source if include in source else re.sub(r'\n}(\s*)$', '\n'+include+'\n}'+r'\1', source)
        profiles.append((profile, source, candidate))
    if not profiles: return False
    backup.mkdir(parents=True, exist_ok=True)
    if previous is not None: (backup/'legacy-locks-before').write_bytes(previous)
    try:
        local.parent.mkdir(exist_ok=True);local.write_text(LOCK_RULES);local.chmod(0o644)
        for profile, source, candidate in profiles:
            shutil.copy2(profile, backup/(profile.name+'.before'))
            profile.write_text(candidate);applied.append((profile,source))
        for profile, _, _ in profiles:
            result=subprocess.run([loader,'-Q','-T',str(profile)],capture_output=True,text=True)
            if result.returncode: raise RuntimeError('Validacao PHP-FPM recusada: '+result.stderr)
        for profile, _, _ in profiles:
            result=subprocess.run([loader,'-r','-T',str(profile)],capture_output=True,text=True)
            if result.returncode: raise RuntimeError('Recarga PHP-FPM recusada: '+result.stderr)
    except Exception:
        for profile, source in applied: profile.write_text(source)
        if previous is None:
            if local.exists(): local.unlink()
        else: local.write_bytes(previous)
        for profile,_ in applied: subprocess.run([loader,'-r','-T',str(profile)],capture_output=True)
        raise
    commands=['#!/bin/sh','set -eu']
    for profile,_,_ in profiles:
        commands.append('cp -p '+shlex.quote(str(backup/(profile.name+'.before')))+' '+shlex.quote(str(profile)))
    commands.append('rm -f '+shlex.quote(str(local)) if previous is None else 'cp -p '+shlex.quote(str(backup/'legacy-locks-before'))+' '+shlex.quote(str(local)))
    for profile,_,_ in profiles: commands.append(shlex.quote(loader)+' -r -T '+shlex.quote(str(profile)))
    rollback=backup/'rollback-legacy-php-locks.sh';rollback.write_text('\n'.join(commands)+'\n');rollback.chmod(0o700)
    print('[apparmor] Travas privadas dos indicadores autorizadas no PHP-FPM legado.')
    return True


def archived_parser_package(apt, package, os_release=Path('/etc/os-release'), keyring=Path('/usr/share/keyrings/debian-archive-keyring.gpg')):
    # MK-AUTH 25.x may still use Debian 10 after the public Buster mirror retired.
    # Use private APT state and a signed official archive, never rewrite system sources.
    values={}
    if os_release.is_file():
        for line in os_release.read_text().splitlines():
            if '=' in line:
                key,value=line.split('=',1);values[key]=value.strip().strip('"')
    if values.get('VERSION_CODENAME') not in ('buster','beowulf') or not keyring.is_file():
        raise RuntimeError('Repositorio sem candidato e sem alternativa de arquivo compativel. Politica nativa preservada.')
    archive=package/'official-buster-archive';archive.mkdir(mode=0o700,exist_ok=True)
    lists=archive/'lists';(lists/'partial').mkdir(parents=True,exist_ok=True)
    cache=archive/'cache';cache.mkdir(exist_ok=True)
    source=archive/'sources.list';source.write_text('deb [signed-by='+str(keyring)+'] https://archive.debian.org/debian buster main\n')
    options=['-o','Dir::Etc::sourcelist='+str(source),'-o','Dir::Etc::sourceparts=-','-o','Dir::State::lists='+str(lists),'-o','Dir::Cache='+str(cache),'-o','Acquire::Check-Valid-Until=false','-o','Acquire::Retries=1']
    for label,command in [('update',[apt]+options+['update']),('download',[apt]+options+['download','apparmor'])]:
        result=subprocess.run(command,cwd=str(archive),capture_output=True,text=True,timeout=120)
        log=archive/(label+'.log');log.write_text(result.stdout+result.stderr);log.chmod(0o600)
        if result.returncode:raise RuntimeError('Arquivo oficial Debian indisponivel ou assinatura recusada. Politica nativa preservada; consulte '+str(log))
    files=list(archive.glob('apparmor_*.deb'))
    if len(files)!=1:raise RuntimeError('Pacote AppArmor do arquivo oficial ausente ou ambiguo. Politica nativa preservada.')
    print('[apparmor] Parser obtido do arquivo oficial Debian com assinatura APT; repositorios do sistema preservados.',flush=True)
    return files[0]

def find_parser(backup):
    loader=shutil.which('apparmor_parser',path='/usr/sbin:/usr/bin:/sbin:/bin')
    if loader:return loader
    # Some MK-AUTH images keep active kernel profiles but omit the userspace parser.
    # Extract only the distro package into the private backup; do not enable/reload
    # the global AppArmor service or replace unrelated profiles.
    apt=shutil.which('apt-get',path='/usr/bin:/bin');deb=shutil.which('dpkg-deb',path='/usr/bin:/bin')
    if not apt or not deb:raise RuntimeError('AppArmor ativo sem parser; apt-get/dpkg-deb indisponiveis.')
    package=backup/'parser-package';package.mkdir(mode=0o700,exist_ok=True)
    print('[apparmor] Parser ausente; obtendo ferramenta do repositorio Debian para validar somente os perfis PHP.',flush=True)
    result=subprocess.run([apt,'download','apparmor'],cwd=str(package),capture_output=True,text=True,timeout=120)
    (package/'download.log').write_text(result.stdout+result.stderr)
    (package/'download.log').chmod(0o600)
    files=list(package.glob('apparmor_*.deb'))
    archive=files[0] if result.returncode==0 and len(files)==1 else archived_parser_package(apt,package)
    subprocess.run([deb,'--extract',str(archive),str(package/'extracted')],check=True,timeout=30)
    candidates=[p for p in (package/'extracted').rglob('apparmor_parser') if p.is_file() and not p.is_symlink()]
    if len(candidates)!=1:raise RuntimeError('Parser nao encontrado no pacote Debian.')
    # Keep distro include files private too: minimal images may lack tunables/global.
    real_parser=candidates[0];include=package/'extracted/etc/apparmor.d'
    if not (include/'tunables/global').is_file():raise RuntimeError('Tunables do parser ausentes no pacote Debian.')
    wrapper=package/'apparmor-parser-with-includes'
    wrapper.write_text('#!/bin/sh\nexec '+shlex.quote(str(real_parser))+' -I /etc/apparmor.d -I '+shlex.quote(str(include))+' "$@"\n')
    wrapper.chmod(0o700)
    return str(wrapper)

def ensure_securityfs(backup, security=Path('/sys/kernel/security'), mounts=Path('/proc/self/mounts'), filesystems=Path('/proc/filesystems')):
    interface = security / 'apparmor/.load'
    if interface.exists():
        return
    if security.is_symlink() or any(parent.is_symlink() for parent in security.parents) or not security.is_dir():
        raise RuntimeError('Caminho securityfs nao reconhecido; politica preservada.')
    for line in mounts.read_text().splitlines():
        fields = line.split()
        if len(fields) >= 3 and fields[1] == str(security):
            raise RuntimeError('securityfs ja montado sem interface AppArmor utilizavel; politica preservada. Verifique as restricoes do host.')
    if 'securityfs' not in filesystems.read_text().split():
        raise RuntimeError('Kernel sem securityfs disponivel; politica preservada.')
    mount = shutil.which('mount', path='/usr/sbin:/usr/bin:/sbin:/bin')
    if not mount:
        raise RuntimeError('Comando mount indisponivel; politica preservada.')
    print('[apparmor] Disponibilizando securityfs para carregar somente os perfis PHP da suite.', flush=True)
    result = subprocess.run([mount, '-t', 'securityfs', 'securityfs', str(security)], capture_output=True, text=True, timeout=15)
    log = backup / 'securityfs-mount.log'
    log.write_text(result.stdout + result.stderr)
    log.chmod(0o600)
    if result.returncode or not interface.exists():
        raise RuntimeError('Nao foi possivel disponibilizar a interface AppArmor; politica preservada. Consulte securityfs-mount.log. O host pode restringir a montagem.')

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("backup")
    args = parser.parse_args()
    print("[apparmor] Verificando perfil PHP do diagnostico.")
    backup = Path(args.backup)
    root = Path("/etc/apparmor.d")
    enabled = Path("/sys/module/apparmor/parameters/enabled")
    if not enabled.is_file() or enabled.read_text().strip() != "Y":
        print("[apparmor] AppArmor PHP administrativo inativo ou ausente; nenhuma alteracao.")
        return
    backup.mkdir(parents=True, exist_ok=True)
    backup.chmod(0o700)
    ensure_securityfs(backup)
    loader = find_parser(backup)
    install_legacy_indicator_locks(root, backup, loader)
    install_apache_indicator_locks(root, backup, loader)
    if not (root / "sistema.php-admin").is_file():
        print('[apparmor] Perfil PHP separado ausente; verificacao Apache concluida.')
        return
    apache = Path("/etc/apache2/conf-enabled/admin.conf")
    pools = diagnostic_pools(apache.read_text() if apache.is_file() else "")
    originals = {}
    candidates = {}
    for pool in pools:
        profile = root / ("sistema.php-" + pool)
        if not profile.is_file():
            raise ValueError("Perfil PHP dos addons indisponivel: " + pool)
        originals[profile] = profile.read_text()
        candidates[profile] = patched_profile(originals[profile])
        shutil.copy2(profile, backup / ("php-" + pool + "-apparmor-before"))
    local = root / "local/mkauth-suite-performance"
    previous = local.read_bytes() if local.exists() else None
    if previous is not None:
        (backup / "php-admin-apparmor-local-before").write_bytes(previous)
    local.parent.mkdir(exist_ok=True)
    try:
        local.write_text(RULES)
        local.chmod(0o644)
        for profile, candidate in candidates.items():
            profile.write_text(candidate)
        for profile in originals:
            # Validate all profiles before updating the running policy.
            result = subprocess.run([loader, "-Q", "-T", str(profile)], capture_output=True, text=True)
            if result.returncode:
                (backup / "validation.log").write_text(result.stdout+result.stderr)
                raise RuntimeError("AppArmor recusou o perfil; alteracao revertida. Consulte validation.log no backup.")
        for profile in originals:
            result = subprocess.run([loader, "-r", "-T", str(profile)], capture_output=True, text=True)
            if result.returncode:
                (backup / "reload.log").write_text(result.stdout+result.stderr)
                raise RuntimeError("AppArmor recusou a recarga; alteracao revertida. Consulte reload.log no backup.")
    except Exception:
        for profile, source in originals.items():
            profile.write_text(source)
        if previous is None:
            if local.exists():
                local.unlink()
        else:
            local.write_bytes(previous)
        for profile in originals:
            subprocess.run([loader, "-r", "-T", str(profile)], capture_output=True)
        raise
    (backup / "performance-apparmor.json").write_text(json.dumps({"status": "applied", "profiles": [str(p) for p in originals], "include": str(local)}, indent=2))
    print("[apparmor] AppArmor: arquivos privados do diagnostico autorizados nos processos " + ", ".join(pools) + ".")

if __name__ == "__main__":
    try:
        main()
    except (ValueError, RuntimeError, OSError, subprocess.SubprocessError) as error:
        print("[aviso] AppArmor preservado: " + str(error))
        raise SystemExit(1)

