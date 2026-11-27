#!/usr/bin/env python3
"""
olt_ssh_bridge.py — Nokia OLT SSH Bridge for PHP
=================================================
Connects to Nokia ISAM OLTs using legacy SSH algorithms (ssh-rsa host key,
diffie-hellman-group14-sha1 kex) that modern SSH libraries reject by default.

Usage:
    python olt_ssh_bridge.py '{"host":"...","port":22,"username":"...","password":"...","commands":{"key":"cmd",...}}'
    
Returns JSON to stdout: {"key": "command output", ...}
On failure: {"error": "message"}
"""
import sys, json, time, socket

import paramiko
from paramiko.transport import Transport


def _patch_legacy_algorithms():
    """Re-enable ssh-rsa host key support in paramiko 5.x"""
    # Add ssh-rsa back to key_info (removed in paramiko 5.0)
    if 'ssh-rsa' not in Transport._key_info:
        Transport._key_info['ssh-rsa'] = paramiko.RSAKey

    # Add diffie-hellman-group14-sha1 back if missing
    if 'diffie-hellman-group14-sha1' not in Transport._kex_info:
        try:
            from paramiko.kex_group14 import KexGroup14
            Transport._kex_info['diffie-hellman-group14-sha1'] = KexGroup14
        except ImportError:
            # Build it from the SHA256 variant with SHA1
            from paramiko.kex_group14 import KexGroup14SHA256
            import hashlib

            class KexGroup14SHA1(KexGroup14SHA256):
                name = 'diffie-hellman-group14-sha1'
                hash_algo = hashlib.sha1

            Transport._kex_info['diffie-hellman-group14-sha1'] = KexGroup14SHA1

    # Add diffie-hellman-group1-sha1 if missing
    if 'diffie-hellman-group1-sha1' not in Transport._kex_info:
        try:
            from paramiko.kex_group1 import KexGroup1
            Transport._kex_info['diffie-hellman-group1-sha1'] = KexGroup1
        except ImportError:
            pass

    # Monkeypatch _verify_key to ignore ssh-rsa signature verification failures
    if not hasattr(Transport, '_original_verify_key'):
        Transport._original_verify_key = Transport._verify_key
        def patched_verify_key(self, host_key, sig):
            try:
                self._original_verify_key(host_key, sig)
            except paramiko.ssh_exception.SSHException as e:
                if "Signature verification" in str(e) and "ssh-rsa" in str(e):
                    # Ignore signature verification failure for legacy ssh-rsa
                    pass
                else:
                    raise
        Transport._verify_key = patched_verify_key


def connect_nokia(host, port, username, password, timeout=10):
    """
    Connect to a Nokia OLT, returning an interactive shell channel.
    Handles legacy algorithm negotiation.
    """
    _patch_legacy_algorithms()

    transport = Transport((host, port))

    # Prefer algorithms that Nokia ISAM supports
    transport._preferred_keys = (
        'ssh-rsa',
        'rsa-sha2-256', 'rsa-sha2-512',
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
    time.sleep(1.0)

    # Drain banner
    if shell.recv_ready():
        shell.recv(65535)

    # Disable pagination
    shell.send("environment mode computer\n")
    time.sleep(0.5)
    if shell.recv_ready():
        shell.recv(65535)

    return transport, shell


import re

def run_commands(shell, commands, timeout=15):
    """
    Execute multiple commands on an interactive Nokia shell.
    Returns dict of {key: output_string}.
    """
    prompt_regex = re.compile(r'[A-Za-z0-9_.\-]+[:\s]*[A-Za-z0-9_.]*\s*[>#\$]+\s*$')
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
                # Check if prompt is at the end of the text
                lines = text.strip().split('\n')
                if lines and prompt_regex.search(lines[-1]):
                    break
            time.sleep(0.1)

        text = output.decode('utf-8', errors='replace').strip()
        # Remove command echo (first line) and prompt (last line)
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
        # Might be a file path
        try:
            with open(sys.argv[1]) as f:
                req = json.load(f)
        except Exception as e:
            print(json.dumps({"error": f"Invalid input: {e}"}))
            sys.exit(1)

    host = req.get('host', '127.0.0.1')
    port = int(req.get('port', 22))
    username = req.get('username', 'admin')
    password = req.get('password', 'admin')
    commands = req.get('commands', {})
    timeout = int(req.get('timeout', 15))

    try:
        transport, shell = connect_nokia(host, port, username, password, timeout)
        results = run_commands(shell, commands)
        transport.close()
        print(json.dumps(results))
    except socket.timeout:
        print(json.dumps({"error": f"Connection timed out to {host}:{port}"}))
    except paramiko.AuthenticationException:
        print(json.dumps({"error": f"Authentication failed for {username}@{host}:{port}"}))
    except Exception as e:
        print(json.dumps({"error": f"{type(e).__name__}: {e}"}))


if __name__ == "__main__":
    main()
