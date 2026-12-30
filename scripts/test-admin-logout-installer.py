from pathlib import Path
import os,subprocess,tempfile
root=Path(__file__).resolve().parents[1]
with tempfile.TemporaryDirectory(prefix='logout-patch-test-') as name:
 base=Path(name);admin=base/'admin';bins=base/'bin';bins.mkdir()
 for folder in ('addons/shared','addons/dashboard','scripts'):(admin/folder).mkdir(parents=True)
 (admin/'conf_admin.hhvm').write_text('<?php // native fixture')
 assert not (admin/'addons/shared/notification_bootstrap.php').exists()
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

# Standalone endpoint must run native authentication and fail closed.
with tempfile.TemporaryDirectory(prefix='logout-native-auth-') as name:
 base=Path(name);admin=base/'admin';endpoint=admin/'addons/dashboard/admin_logout_value.php'
 endpoint.parent.mkdir(parents=True);(base/'include').mkdir();sessions=base/'sessions';sessions.mkdir()
 endpoint.write_bytes((root/'addons/dashboard/admin_logout_value.php').read_bytes())
 (base/'include/configure.php').write_text('<?php // fixture')
 (base/'include/conexao.php').write_text('<?php $LOADMYSQL=null;')
 guard=admin/'sessao_admin.hhvm'
 guard.write_text('<?php session_save_path('+repr(str(sessions))+');session_start();if(getenv("FIXTURE_AUTH")==="1")$_SESSION["MKA_Logado"]=true;function permissao($p){return false;}')
 for method,authenticated,expected in [('POST','0',405),('GET','0',401),('GET','1',403)]:
  code='$_SERVER["REQUEST_METHOD"]=$argv[1];register_shutdown_function(function(){echo " STATUS=".http_response_code();});require $argv[2];'
  output=subprocess.check_output(['php','-r',code,method,str(endpoint)],env=dict(os.environ,FIXTURE_AUTH=authenticated),text=True)
  assert 'STATUS='+str(expected) in output,output
 print('PASS standalone native guard, expired/absent authorization refusal and read-only HTTP method')
