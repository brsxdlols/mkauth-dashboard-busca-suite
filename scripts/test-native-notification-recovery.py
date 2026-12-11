import os,pathlib,tempfile,subprocess,hashlib
ROOT=pathlib.Path(__file__).resolve().parents[1];php=os.environ.get('PHP_BIN','php')
with tempfile.TemporaryDirectory(prefix='native-notification-recovery-') as tmp:
 root=pathlib.Path(tmp);admin=root/'admin';admin.mkdir();storage=root/'immutable';storage.mkdir();backup=root/'backup'
 native=b"<?php echo 'native fixture';";digest=hashlib.sha256(native).hexdigest();original=storage/('avisobot-'+digest+'.hhvm');original.write_bytes(native)
 wrapper=b"<?php /* mka-suite-native-notifications-v1 */ $mkaNotificationOriginal='"+str(original).encode()+b"';"
 target=admin/'avisobot.hhvm';target.write_bytes(wrapper)
 script=(ROOT/'scripts/restore-native-notifications.php').read_text().replace('/var/lib/mkauth-suite-native-notifications',str(storage))
 runner=root/'recover.php';runner.write_text(script)
 args=[php,str(runner),str(admin),str(backup)];subprocess.run(args,check=True)
 assert target.read_bytes()==native and (backup/'avisobot-wrapper-before.hhvm').read_bytes()==wrapper
 subprocess.run(args,check=True);assert target.read_bytes()==native
 original.write_bytes(b'tampered');target.write_bytes(wrapper)
 assert subprocess.run(args,stdout=subprocess.PIPE,stderr=subprocess.PIPE).returncode!=0
 assert target.read_bytes()==wrapper
 print('PASS exact native recovery, backup, idempotence and corrupted-original refusal')
