#!/usr/bin/env python3
"""Isolated fixtures: no production files or accounting changes."""
import datetime
import fcntl
import importlib.util
import os
from pathlib import Path
import tempfile
import time

spec = importlib.util.spec_from_file_location('cleanup', str(Path(__file__).with_name('cleanup-worker.py')))
worker = importlib.util.module_from_spec(spec)
spec.loader.exec_module(worker)
with tempfile.TemporaryDirectory() as tmp:
    root = Path(tmp)
    directory = root/'var/lib/mkauth_radius_ppp_reconcile'
    directory.mkdir(parents=True)
    lock = directory/'run.lock'
    lock.touch()
    old = time.time()-100*3600
    names = ['reopen-rollback-20200101.jsonl', 'offline-rollback-20200101.jsonl',
             'offline-rollback-20200102.jsonl', 'status.json', 'offline-state.json',
             'reopen-rollback-'+datetime.datetime.now().strftime('%Y%m%d')+'.jsonl']
    for name in names:
        path = directory/name
        path.write_text('evidence')
        os.utime(str(path), (old, old))
    (directory/'reopen-rollback-20200103.jsonl').symlink_to(directory/'status.json')
    held = (directory/names[2]).open('rb')
    report = {}
    worker.radius_rollback_retention(root, 72, False, report)
    assert report['radius_rollback']['candidates'] == 3
    assert report['radius_rollback']['removed'] == 0
    with lock.open('r+') as active:
        fcntl.flock(active, fcntl.LOCK_EX|fcntl.LOCK_NB)
        worker.radius_rollback_retention(root, 72, True, report)
        assert isinstance(report['radius_rollback'], str)
    worker.radius_rollback_retention(root, 72, True, report)
    assert report['radius_rollback']['removed'] == 2, report
    assert report['radius_rollback']['deferred'] == 1
    assert all((directory/name).exists() for name in names[2:])
    assert (directory/'reopen-rollback-20200103.jsonl').is_symlink()
    held.close()
    worker.radius_rollback_retention(root, 120, True, report)
    assert report['radius_rollback']['removed'] == 0
    worker.radius_rollback_retention(root, 72, True, report)
    assert report['radius_rollback']['removed'] == 1
print('PASS dry-run, retention configuration, active lock, open files, symlinks, current day and state preservation')
