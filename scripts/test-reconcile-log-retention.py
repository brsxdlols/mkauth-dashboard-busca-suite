#!/usr/bin/env python3
"""Run the actual installer against isolated paths and a fake logrotate."""
from pathlib import Path
import os
import sys
import subprocess
import tempfile
import unittest


class RotationTests(unittest.TestCase):
    def install(self, existing=False, unsafe=False, grouped=False):
        with tempfile.TemporaryDirectory() as name:
            root = Path(name)
            for directory in ('etc/logrotate.d', 'etc/cron.d', 'opt/mk-auth/scripts', 'var/log', 'bin'):
                (root/directory).mkdir(parents=True)
            policy = root/'etc/logrotate.d/existing'
            original = str(root)+'/var/log/mkauth_radius_ppp_reconcile.log { daily rotate 14 copytruncate }\n'
            if grouped:
                original=original.replace(" { daily", "\n"+str(root)+"/var/log/docker.log\n { daily")
            if existing:
                if unsafe: original=original.replace('copytruncate','copytruncate postrotate touch /tmp/not-allowed endscript')
                policy.write_text(original, encoding='utf-8')
            helper = root/'opt/mk-auth/scripts/mkauth-radius-log-cleanup.sh'
            helper.write_text('#!/bin/sh\n: > /var/log/mkauth_radius_ppp_reconcile.log\n')
            for filename, body in [('id', '#!/bin/sh\necho 0\n'), ('logrotate', '#!/bin/sh\ncase \"$*\" in *\"/etc/logrotate.conf\"*) echo duplicate >&2; exit 1;; esac\nexit 0\n')]:
                path = root/'bin'/filename
                path.write_text(body)
                path.chmod(0o755)
            (root/'prepare-reconcile-log.py').write_bytes(Path(__file__).with_name('prepare-reconcile-log.py').read_bytes())
            shim=root/'bin/python3';shim.write_text('#!/bin/sh\ncase "$1" in */mkauth-reconcile-log-prepare.py) exit 0;; esac\nexec "'+sys.executable+'" "$@"\n');shim.chmod(0o755)
            source = Path(__file__).with_name('install-radius-log-cleanup.sh').read_text(encoding='utf-8')
            source = source.replace('/usr/sbin/logrotate', str(root/'bin/logrotate'))
            for prefix in ('/etc/', '/opt/', '/var/'):
                source = source.replace(prefix, str(root)+prefix)
            installer = root/'installer.sh'
            installer.write_text(source, encoding='utf-8')
            env = dict(os.environ, PATH=str(root/'bin')+':'+os.environ['PATH'])
            if unsafe:
                result=subprocess.run(['sh',str(installer)],env=env,stdout=subprocess.PIPE,stderr=subprocess.PIPE)
                self.assertNotEqual(result.returncode,0)
                self.assertEqual(policy.read_text(),original)
                self.assertIn(': >',helper.read_text())
                self.assertFalse((root/'etc/cron.d/mkauth-radius-log-cleanup').exists())
                return
            subprocess.run(['sh', str(installer)], env=env, check=True, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
            self.assertNotIn(': >', helper.read_text())
            self.assertIn('logrotate', helper.read_text())
            cron = (root/'etc/cron.d/mkauth-radius-log-cleanup').read_text()
            self.assertIn('7,17,27,37,47,57', cron)
            if existing:
                self.assertEqual(policy.read_text(), original)
                extracted=(root/'etc/mkauth-suite-reconcile-logrotate.conf').read_text()
                self.assertIn('rotate 14',extracted)
                self.assertNotIn('docker.log',extracted)
                self.assertIn('mkauth-suite-reconcile-logrotate.conf', helper.read_text())
                self.assertNotIn('/etc/logrotate.conf', helper.read_text())
            else:
                self.assertIn('size 20M', (root/'etc/mkauth-suite-reconcile-logrotate.conf').read_text())
            before = helper.read_bytes()
            subprocess.run(['sh', str(installer)], env=env, check=True, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
            self.assertEqual(before, helper.read_bytes())

    def test_rotation_precedes_space_check_and_snapshot(self):
        source=Path(__file__).parents[1].joinpath('install.sh').read_text(encoding='utf-8')
        self.assertLess(source.index('scripts/install-radius-log-cleanup.sh'),source.index('--prepare-install'))
        self.assertLess(source.index('--prepare-install'),source.index('mka_backup_copy()'))

    def test_custom_rotation_hooks_are_not_copied_or_executed(self):
        self.install(existing=True,unsafe=True)

    def test_grouped_literal_policy_preserved(self):
        self.install(existing=True,grouped=True)

    def test_grouped_scripts_are_refused(self):
        self.install(existing=True,unsafe=True,grouped=True)

    def test_fresh_and_repeat(self):
        self.install()

    def test_existing_global_policy_preserved_and_truncation_removed(self):
        self.install(existing=True)


if __name__ == '__main__':
    unittest.main()
