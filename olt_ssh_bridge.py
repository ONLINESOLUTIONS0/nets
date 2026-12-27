#!/usr/bin/env python3
"""
olt_ssh_bridge.py — Multi-Vendor OLT SSH Bridge for PHP
=======================================================
Supports both modern SSH2 OLTs (Huawei, ZTE, VSOL, BDCOM) and Nokia ISAM OLTs
that require legacy ssh-rsa / diffie-hellman-group14-sha1 negotiation.

Usage:
    python olt_ssh_bridge.py /path/to/payload.json

Returns JSON to stdout: {"key": "command output", ...}
On failure: {"error": "message"}
"""
import hashlib
import json
import re
import socket
import sys
import time

import paramiko
from paramiko.transport import Transport


def _patch_legacy_algorithms():
    """Re-enable legacy ssh-rsa and DH group1/group14 SHA1 support in paramiko 5.x."""
    if 'ssh-rsa' not in Transport._key_info:
        Transport._key_info['ssh-rsa'] = paramiko.RSAKey

    if 'diffie-hellman-group14-sha1' not in Transport._kex_info:
        try:
            from paramiko.kex_group14 import KexGroup14
            Transport._kex_info['diffie-hellman-group14-sha1'] = KexGroup14
        except ImportError:
            from paramiko.kex_group14 import KexGroup14SHA256

            class KexGroup14SHA1(KexGroup14SHA256):
                name = 'diffie-hellman-group14-sha1'
                hash_algo = hashlib.sha1

            Transport._kex_info['diffie-hellman-group14-sha1'] = KexGroup14SHA1

    if 'diffie-hellman-group1-sha1' not in Transport._kex_info:
        try:
            from paramiko.kex_group1 import KexGroup1
            Transport._kex_info['diffie-hellman-group1-sha1'] = KexGroup1
        except ImportError:
            pass

    if not hasattr(Transport, '_original_verify_key'):
        Transport._original_verify_key = Transport._verify_key

        def patched_verify_key(self, host_key, sig):
            try:
                self._original_verify_key(host_key, sig)
            except paramiko.ssh_exception.SSHException as e:
                if "Signature verification" in str(e) and "ssh-rsa" in str(e):
                    pass
                else:
                    raise

        Transport._verify_key = patched_verify_key


def connect_olt(host, port, username, password, pagination_cmds=None, timeout=10):
    """Connect to OLT via SSH, open interactive PTY shell, and disable pagination."""
    _patch_legacy_algorithms()

    sock = socket.create_connection((host, port), timeout=min(timeout, 5))
    transport = Transport(sock)
    transport._preferred_keys = (
        'ssh-rsa',
        'rsa-sha2-256',
        'rsa-sha2-512',
        'ecdsa-sha2-nistp256',
        'ssh-ed25519',
    )
    transport._preferred_kex = (
        'ecdh-sha2-nistp256',
        'diffie-hellman-group14-sha1',
        'diffie-hellman-group14-sha256',
        'diffie-hellman-group-exchange-sha256',
        'diffie-hellman-group1-sha1',
    )

    transport.connect(username=username, password=password)

    shell = transport.open_session()
    shell.settimeout(timeout)
    shell.get_pty(width=250, height=50)
    shell.invoke_shell()
    time.sleep(0.8)

    if shell.recv_ready():
        shell.recv(65535)

    for init_cmd in (pagination_cmds or ['environment mode computer']):
        shell.send(init_cmd + "\n")
        time.sleep(0.4)
        if shell.recv_ready():
            shell.recv(65535)

    return transport, shell


def run_commands(shell, commands, timeout=12):
    """Execute commands on an interactive OLT shell and strip echoed prompt lines."""
    prompt_regex = re.compile(r'[A-Za-z0-9_.\-()/:]+[:\s]*[A-Za-z0-9_.\-()]*\s*[>#\$]+\s*$')
    results = {}

    for key, cmd in commands.items():
        shell.send(cmd + "\n")

        output = b""
        deadline = time.time() + timeout
        while time.time() < deadline:
            if shell.recv_ready():
                chunk = shell.recv(65535)
                output += chunk
                text = output.decode('utf-8', errors='replace')
                if '--More--' in text or '---- More ----' in text:
                    shell.send(" ")
                lines = text.strip().split('\n')
                if lines and prompt_regex.search(lines[-1]):
                    break
            time.sleep(0.08)

        text = output.decode('utf-8', errors='replace').strip()
        lines = text.split('\n')
        if len(lines) > 2:
            lines = lines[1:-1]
        results[key] = '\n'.join(lines).strip()

    return results


def main():
    if len(sys.argv) < 2:
        print(json.dumps({"error": "No input provided"}))
        sys.exit(1)

    try:
        req = json.loads(sys.argv[1])
    except json.JSONDecodeError:
        try:
            with open(sys.argv[1], encoding='utf-8') as f:
                req = json.load(f)
        except Exception as e:
            print(json.dumps({"error": f"Invalid input: {e}"}))
            sys.exit(1)

    host = req.get('host', '127.0.0.1')
    port = int(req.get('port', 22))
    username = req.get('username', 'admin')
    password = req.get('password', 'admin')
    commands = req.get('commands', {})
    pagination_cmds = req.get('pagination_cmds', ['environment mode computer'])
    timeout = int(req.get('timeout', 10))

    try:
        transport, shell = connect_olt(host, port, username, password, pagination_cmds, timeout)
        results = run_commands(shell, commands, timeout=timeout)
        transport.close()
        print(json.dumps(results))
    except socket.timeout:
        print(json.dumps({"error": f"Connection timed out to {host}:{port}"}))
    except OSError as e:
        print(json.dumps({"error": f"Network error connecting to {host}:{port}: {e}"}))
    except paramiko.AuthenticationException:
        print(json.dumps({"error": f"Authentication failed for {username}@{host}:{port}"}))
    except Exception as e:
        print(json.dumps({"error": f"{type(e).__name__}: {e}"}))


if __name__ == "__main__":
    main()
