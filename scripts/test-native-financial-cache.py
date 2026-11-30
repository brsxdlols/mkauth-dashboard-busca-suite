from pathlib import Path
import importlib.util
import json
import os
import pwd
import tempfile
import unittest

spec=importlib.util.spec_from_file_location('repair',Path(__file__).with_name('repair-native-financial-cache.py'))
module=importlib.util.module_from_spec(spec);spec.loader.exec_module(module)

class CachePermissionTests(unittest.TestCase):
    def test_scoped_repair_keeps_contents_documents_and_permissions_private(self):
        with tempfile.TemporaryDirectory() as folder:
            base=Path(folder);root=base/'mk-auth';account=pwd.getpwnam('www-data')
            for name in module.RELATIVE:
                path=root/name;path.mkdir(parents=True);path.chmod(0o755)
                (path/'existing').write_bytes(b'UNCHANGED CACHE');(path/'existing').chmod(0o644)
            document=root/'mkfiles/signed.pdf';document.parent.mkdir();document.write_bytes(b'SIGNED PDF')
            financial=root/'admin/receber.hhvm';financial.parent.mkdir();financial.write_bytes(b'NATIVE SOURCE')
            before=(document.stat().st_uid,document.stat().st_mode,financial.stat().st_uid,financial.stat().st_mode)
            self.assertEqual(module.apply(root,base/'backup',account),4)
            for name in module.RELATIVE:
                path=root/name;self.assertEqual(path.stat().st_uid,account.pw_uid)
                self.assertEqual((path/'existing').read_bytes(),b'UNCHANGED CACHE')
                self.assertEqual((path/'existing').stat().st_uid,account.pw_uid)
                self.assertFalse(path.stat().st_mode & 0o002)
            self.assertEqual(before,(document.stat().st_uid,document.stat().st_mode,financial.stat().st_uid,financial.stat().st_mode))
            self.assertEqual(document.read_bytes(),b'SIGNED PDF');self.assertEqual(financial.read_bytes(),b'NATIVE SOURCE')
            report=base/'backup/native-financial-cache.json'
            self.assertEqual(report.stat().st_mode & 0o777,0o600)
            self.assertEqual(len(json.loads(report.read_text())['changes']),4)
            self.assertEqual(module.apply(root,base/'repeat',account),0)

    def test_symlinks_cannot_reach_outside_caches(self):
        with tempfile.TemporaryDirectory() as folder:
            base=Path(folder);root=base/'mk-auth';(root/'cache/xp').mkdir(parents=True)
            outside=base/'outside';outside.write_bytes(b'EXTERNAL');before=outside.stat()
            (root/'cache/xp/link').symlink_to(outside)
            module.apply(root,base/'backup')
            self.assertEqual(outside.stat().st_uid,before.st_uid)
            self.assertEqual(outside.read_bytes(),b'EXTERNAL')
            (root/'boleto').mkdir();(root/'boleto/qrcode').symlink_to(base,target_is_directory=True)
            with self.assertRaises(RuntimeError):module.apply(root,base/'refused')

    def test_absent_cache_paths_are_not_created(self):
        with tempfile.TemporaryDirectory() as folder:
            root=Path(folder)/'mk-auth';root.mkdir()
            self.assertEqual(module.apply(root,Path(folder)/'backup'),0)
            self.assertFalse((root/'cache').exists());self.assertFalse((root/'boleto').exists())

if __name__=='__main__':unittest.main(verbosity=2)
