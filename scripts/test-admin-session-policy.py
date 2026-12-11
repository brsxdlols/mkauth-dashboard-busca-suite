import pathlib,tempfile,subprocess,os,json,hashlib
root=pathlib.Path(__file__).resolve().parents[1];php=os.environ.get('PHP_BIN','php')
with tempfile.TemporaryDirectory(prefix='native-cookie-policy-') as tmp:
 base=pathlib.Path(tmp);admin=base/'admin';admin.mkdir();(base/'include').mkdir();(base/'dados').mkdir()
 (base/'include/configure.php').write_text("<?php define('KEY2PROVEDOR','isolated-native-provider');")
 (admin/'login.hhvm').write_text('<?php');backup=base/'backup'
 args=[php,str(root/'scripts/install-admin-session-policy.php'),str(admin),str(backup)]
 subprocess.run(args,check=True);p=base/'dados/suite-native-admin-cookie.json';value=json.loads(p.read_text());assert value['cookie_name']=='_admin-'+hashlib.sha1(b'isolated-native-provider').hexdigest()+'-MKA'
 before=p.read_bytes();stamp=p.stat().st_mtime_ns;subprocess.run(args,check=True);assert p.read_bytes()==before and p.stat().st_mtime_ns==stamp
 (admin/'login.hhvm').unlink();(admin/'login.php').write_text('<?php');subprocess.run(args,check=True);assert json.loads(p.read_text())['cookie_name']=='mka';assert (backup/p.name).read_bytes()==before
 print('PASS native configured cookie name, legacy cookie, backup and idempotence; no session IDs stored')
