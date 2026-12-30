#!/usr/bin/env python3
"""Isolated installer routing tests. Never invoke a production fiscal installer."""
import os
import shutil
from pathlib import Path
import subprocess
import tempfile
import unittest

ROOT = Path(__file__).resolve().parents[1]


class FiscalDependency(unittest.TestCase):
    def test_download_validate_execute_and_failures(self):
        with tempfile.TemporaryDirectory() as tmp:
            base = Path(tmp)
            bins = base / 'bin'
            bins.mkdir()
            curl = bins / 'curl'
            curl.write_text('''#!/bin/sh
set -eu
while [ "$1" != "-o" ]; do shift; done
shift
cp "$FISCAL_FIXTURE" "$1"
''')
            curl.chmod(0o755)
            fixture = base / 'fixture.sh'
            # Exercise CRLF normalization too. This fixture only writes a test marker.
            fixture.write_bytes(b'#!/bin/sh\r\nprintf installed > "$FISCAL_MARKER"\r\n')
            admin = base / 'admin'
            (base/'print_pdf/nfcom/modelo01').mkdir(parents=True)
            package = admin / 'addons/gerador_nf_dici'
            (package/'print').mkdir(parents=True)
            (package/'.installed-version').write_text('fixture-version\n')
            for name in ('print_xml.php','nfcom_xml_render.php','nfcom_pagination.php','print/nota.html','print/topo.html'):
                (package/name).write_text('fixture')
            # Shadow the fixed root in a disposable script; never write to a production root.
            runner = base/'install-nfcom-dependency.sh'
            runner.write_text((ROOT/'scripts/install-nfcom-dependency.sh').read_text().replace('/opt/mk-auth/admin',str(admin)))
            shutil.copy2(ROOT/'scripts/install-nfcom-menu.py',base/'install-nfcom-menu.py')
            marker = base / 'executed' 
            env = dict(os.environ, PATH=str(bins)+os.pathsep+os.environ['PATH'],
                       FISCAL_FIXTURE=str(fixture), FISCAL_MARKER=str(marker))
            command = ['bash', str(runner),str(admin), str(base/'backup')]
            subprocess.run(command, env=env, check=True)
            self.assertEqual(marker.read_text(), 'installed')
            self.assertEqual((base/'backup/nfcom-installed-version').read_text(),'fixture-version\n')
            (package/'print_xml.php').unlink()
            self.assertNotEqual(subprocess.run(command,env=env).returncode,0)
            (package/'print_xml.php').write_text('fixture')
            self.assertNotIn(b'\r', (base/'backup/install-all.sh').read_bytes())
            marker.unlink()
            fixture.write_text('#!/bin/sh\nexit 9\n')
            self.assertNotEqual(subprocess.run(command, env=env).returncode, 0)
            self.assertFalse(marker.exists())
            fixture.write_text('#!/bin/sh\nif\n')
            self.assertNotEqual(subprocess.run(command, env=env).returncode, 0)
            self.assertFalse(marker.exists())
            curl.write_text('#!/bin/sh\nexit 22\n')
            self.assertNotEqual(subprocess.run(command, env=env).returncode, 0)
            self.assertFalse(marker.exists())

    def test_missing_native_model_skips_only_nfcom(self):
        with tempfile.TemporaryDirectory() as tmp:
            base=Path(tmp);admin=base/'admin';bins=base/'bin';bins.mkdir()
            existing=admin/'addons/gerador_nf_dici/keep';existing.parent.mkdir(parents=True)
            existing.write_text('existing fiscal data')
            dici=admin/'addons/dici';dici.mkdir()
            marker=base/'called';download=base/'download-url'
            fixture=base/'fixture.sh'
            fixture.write_text('#!/bin/sh\necho installed > "$FISCAL_MARKER"\necho fixture > "$DICI_VERSION"\n')
            curl=bins/'curl';curl.write_text('#!/bin/sh\nprintf "%s\\n" "$*" > "$DOWNLOAD_URL"\nwhile [ "$1" != "-o" ]; do shift; done\nshift\ncp "$FISCAL_FIXTURE" "$1"\n');curl.chmod(0o755)
            runner=base/'runner.sh';runner.write_text((ROOT/'scripts/install-nfcom-dependency.sh').read_text().replace('/opt/mk-auth/admin',str(admin)))
            env=dict(os.environ,PATH=str(bins)+os.pathsep+os.environ['PATH'],FISCAL_FIXTURE=str(fixture),FISCAL_MARKER=str(marker),DICI_VERSION=str(dici/'.installed-version'),DOWNLOAD_URL=str(download))
            command=['bash',str(runner),str(admin),str(base/'backup')]
            result=subprocess.run(command,env=env,check=True,capture_output=True,text=True)
            self.assertIn('[aviso] NFCom nativo ausente',result.stdout)
            self.assertIn('mkauth-dici/main/install.sh',download.read_text())
            self.assertNotIn('mkauth-gerador-nfcom',download.read_text())
            self.assertEqual(existing.read_text(),'existing fiscal data')
            self.assertTrue((base/'backup/nfcom-status').exists())
            self.assertFalse((base/'backup/nfcom-installed-version').exists())
            self.assertTrue(marker.exists())
            fixture.write_text('#!/bin/sh\nexit 9\n')
            self.assertNotEqual(subprocess.run(command,env=env,capture_output=True).returncode,0)

    def test_alternative_root_never_runs_fixed_root_installer(self):
        with tempfile.TemporaryDirectory() as tmp:
            backup = Path(tmp)/'not-created'
            subprocess.run(['bash', str(ROOT/'scripts/install-nfcom-dependency.sh'),
                            str(Path(tmp)/'admin'), str(backup)], check=True)
            self.assertFalse(backup.exists())

    def test_suite_calls_bundle_before_completion(self):
        source = (ROOT/'install.sh').read_text()
        self.assertEqual(source.count('scripts/install-nfcom-dependency.sh'), 1)
        self.assertLess(source.index('scripts/install-nfcom-dependency.sh'),
                        source.index('echo "[OK] Todas as etapas da suite concluidas"'))


if __name__ == '__main__':
    unittest.main()
