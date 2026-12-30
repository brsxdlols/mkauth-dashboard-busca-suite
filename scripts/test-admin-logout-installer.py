from pathlib import Path
import os,subprocess,tempfile
root=Path(__file__).resolve().parents[1]
with tempfile.TemporaryDirectory(prefix='logout-patch-test-') as name:
 base=Path(name);admin=base/'admin';bins=base/'bin';bins.mkdir()
 for folder in ('addons/shared','addons/dashboard','scripts'):(admin/folder).mkdir(parents=True)
 (admin/'addons/shared/notification_bootstrap.php').write_text('<?php // fixture')
 original=b'// existing custom menu\n';(admin/'addons/addon.js').write_bytes(original);(admin/'scripts/mk-auth.js').write_bytes(original)
 unrelated=admin/'.htaccess';unrelated.write_text('unchanged')
 curl=bins/'curl';curl.write_text('''#!/bin/sh
while [ "$1" != "-o" ]; do
 case "$1" in *admin_logout_options.js*) name=admin_logout_options.js;; *admin_logout_value.php*) name=admin_logout_value.php;; esac
 shift
done
shift
cp "$FIXTURE_ASSETS/$name" "$1"
''');curl.chmod(0o755)
 assets=base/'assets';assets.mkdir()
 for rel in ('addons/shared/admin_logout_options.js','addons/dashboard/admin_logout_value.php'):(assets/Path(rel).name).write_bytes((root/rel).read_bytes())
 script=base/'patch.sh';script.write_text((root/'scripts/install-admin-logout-option.sh').read_text().replace('/opt/mk-auth/admin',str(admin)).replace('/root/backups',str(base/'backups')))
 env=dict(os.environ,PATH=str(bins)+':'+os.environ['PATH'],FIXTURE_ASSETS=str(assets))
 first=subprocess.check_output(['bash',str(script)],env=env,text=True)
 before=(admin/'addons/addon.js').read_bytes();assert original in before
 assert b'MKA-LOGOUT-OPTION-START' in before and unrelated.read_text()=='unchanged'
 first_backup=Path(next(line[len('[backup] '):] for line in first.splitlines() if line.startswith('[backup] ')))
 second=subprocess.check_output(['bash',str(script)],env=env,text=True)
 assert (admin/'addons/addon.js').read_bytes()==before
 second_backup=Path(next(line[len('[backup] '):] for line in second.splitlines() if line.startswith('[backup] ')))
 subprocess.run(['python3',str(second_backup/'rollback.py')],check=True)
 subprocess.run(['python3',str(first_backup/'rollback.py')],check=True)
 assert (admin/'addons/addon.js').read_bytes()==original
 assert not (admin/'addons/shared/admin_logout_options.js').exists()
 assert unrelated.read_text()=='unchanged'
 print('PASS isolated logout-only installation, custom loader preservation, repeatability and rollback')
