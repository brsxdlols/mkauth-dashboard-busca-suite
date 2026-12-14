#!/usr/bin/env python3
"""Run the actual installer against isolated paths and a fake logrotate."""
from pathlib import Path
import os
import subprocess
import tempfile
import unittest


class RotationTests(unittest.TestCase):
    def install(self, existing=False):
        with tempfile.TemporaryDirectory() as name:
            root = Path(name)
            for directory in ('etc/logrotate.d', 'etc/cron.d', 'opt/mk-auth/scripts', 'var/log', 'bin'):
                (root/directory).mkdir(parents=True)
            policy = root/'etc/logrotate.d/existing'
            original = str(root)+'/var/log/mkauth_radius_ppp_reconcile.log { daily rotate 14 copytruncate }\n'
            if existing:
                policy.write_text(original, encoding='utf-8')
            helper = root/'opt/mk-auth/scripts/mkauth-radius-log-cleanup.sh'
            helper.write_text('#!/bin/sh\n: > /var/log/mkauth_radius_ppp_reconcile.log\n')
            for filename, body in [('id', '#!/bin/sh\necho 0\n'), ('logrotate', '#!/bin/sh\nexit 0\n')]:
                path = root/'bin'/filename
                path.write_text(body)
                path.chmod(0o755)
            source = Path(__file__).with_name('install-radius-log-cleanup.sh').read_text(encoding='utf-8')
            source = source.replace('/usr/sbin/logrotate', str(root/'bin/logrotate'))
            for prefix in ('/etc/', '/opt/', '/var/'):
                source = source.replace(prefix, str(root)+prefix)
            installer = root/'installer.sh'
            installer.write_text(source, encoding='utf-8')
            env = dict(os.environ, PATH=str(root/'bin')+':'+os.environ['PATH'])
            subprocess.run(['sh', str(installer)], env=env, check=True, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
            self.assertNotIn(': >', helper.read_text())
            self.assertIn('logrotate', helper.read_text())
            cron = (root/'etc/cron.d/mkauth-radius-log-cleanup').read_text()
            self.assertIn('7,17,27,37,47,57', cron)
            if existing:
                self.assertEqual(policy.read_text(), original)
                self.assertFalse((root/'etc/mkauth-suite-reconcile-logrotate.conf').exists())
                self.assertIn('logrotate.conf', helper.read_text())
            else:
                self.assertIn('size 20M', (root/'etc/mkauth-suite-reconcile-logrotate.conf').read_text())
            before = helper.read_bytes()
            subprocess.run(['sh', str(installer)], env=env, check=True, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
            self.assertEqual(before, helper.read_bytes())

    def test_fresh_and_repeat(self):
        self.install()

    def test_existing_global_policy_preserved_and_truncation_removed(self):
        self.install(existing=True)


if __name__ == '__main__':
    unittest.main()
