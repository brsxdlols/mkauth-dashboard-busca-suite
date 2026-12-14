#!/usr/bin/env python3
"""Bounded local fsync service for the root-owned accounting write-ahead journal.

No database/network access, content reads or user data in responses. EOF/90s idle
ends the helper. Only exact managed regular filenames beneath one pinned root.
"""
import argparse
import json
import os
from pathlib import Path
import re
import select
import stat
import sys


def checked_directory(path):
    path = Path(path)
    if not path.is_absolute() or path.resolve() != path:
        raise RuntimeError('unsafe directory')
    info = path.stat()
    if not stat.S_ISDIR(info.st_mode) or info.st_uid != os.geteuid() or info.st_mode & 0o022:
        raise RuntimeError('unsafe ownership')
    return path


def synchronize(root, requested):
    path = Path(requested)
    pending = path.parent == root/'journal-pending' and re.fullmatch(r'[a-f0-9]{64}[.]json', path.name)
    applied = path.parent == root and re.fullmatch(r'(reopen|offline)-rollback-[0-9]{8}[.]jsonl', path.name)
    if not (pending or applied):
        raise RuntimeError('outside managed journal')
    flags = os.O_RDONLY | getattr(os, 'O_NOFOLLOW', 0)
    rootfd = os.open(str(root), flags | os.O_DIRECTORY)
    directoryfd = rootfd
    filefd = None
    try:
        if pending:
            directoryfd = os.open('journal-pending', flags | os.O_DIRECTORY, dir_fd=rootfd)
        directory = os.fstat(directoryfd)
        if directory.st_uid != os.geteuid() or directory.st_mode & 0o022:
            raise RuntimeError('unsafe pending directory')
        filefd = os.open(path.name, flags, dir_fd=directoryfd)
        info = os.fstat(filefd)
        if not stat.S_ISREG(info.st_mode) or info.st_uid != os.geteuid() or info.st_nlink != 1 or info.st_mode & 0o077:
            raise RuntimeError('unsafe journal file')
        os.fsync(filefd)
        os.fsync(directoryfd)
        if directoryfd != rootfd:
            os.fsync(rootfd)
    finally:
        if filefd is not None:
            os.close(filefd)
        if directoryfd != rootfd:
            os.close(directoryfd)
        os.close(rootfd)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--root', required=True)
    args = parser.parse_args()
    root = checked_directory(args.root)
    print('READY', flush=True)
    buffered = b''
    while True:
        while b'\n' not in buffered:
            if not select.select([sys.stdin], [], [], 90)[0]:
                return
            chunk = os.read(sys.stdin.fileno(), 8192)
            if not chunk:
                return
            buffered += chunk
            if len(buffered) > 8192 and b'\n' not in buffered:
                print('ERR', flush=True)
                return
        line, buffered = buffered.split(b'\n', 1)
        if len(line) > 8192:
            print('ERR', flush=True)
            return
        try:
            request = json.loads(line.decode('utf-8'))
            if set(request) != {'path'} or not isinstance(request['path'], str):
                raise ValueError('invalid request')
            synchronize(root, request['path'])
        except (OSError, ValueError, RuntimeError, TypeError):
            print('ERR', flush=True)
            return
        print('OK', flush=True)



if __name__ == '__main__':
    main()
