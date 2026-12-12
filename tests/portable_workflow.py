import os
import signal
import subprocess
import sys
import time
from pathlib import Path
from urllib.error import URLError

from http_workflow import Client


def wait_for_site(url, process):
    for _ in range(40):
        if process.poll() is not None:
            raise RuntimeError("The defense launcher exited before opening the website.")
        try:
            if Client().open(url)[0] == 200:
                return
        except URLError:
            time.sleep(0.25)
    raise RuntimeError("The defense website did not become ready.")


def stop(process):
    if process.poll() is not None:
        return
    if os.name == 'nt':
        subprocess.run(['taskkill', '/PID', str(process.pid), '/T', '/F'], stdout=subprocess.DEVNULL, check=True)
    else:
        os.killpg(process.pid, signal.SIGTERM)
    process.wait(timeout=10)


def run(package, linux_php=None):
    is_windows = os.name == 'nt'
    command = ['cmd.exe', '/d', '/c', 'Start-BSCAN.cmd'] if is_windows else [linux_php, 'deploy/portable-defense.php']
    password_path = package / 'storage/app/portable-defense/reviewer-password'
    for attempt in range(2):
        with (package / 'portable-test.log').open('w', encoding='utf-8') as log:
            process = subprocess.Popen(command, cwd=package, stdout=log, stderr=subprocess.STDOUT, start_new_session=not is_windows)
            try:
                wait_for_site('/up', process)
                browse = Client()
                assert 'Internship defense demonstration' not in browse.open('/en')[2]
                assert 'ইন্টার্নশিপ প্রদর্শন' not in browse.open('/bn')[2]
                status, _, source = browse.post('/en/search', '/en', category='training', **{'required[]': ['step-free', 'toilet']})
                assert status == 200 and 'East Branch' in source and 'West Branch' not in source
                _, _, service = browse.open('/en/services/1')
                assert 'Accessible lift' in service and 'data-verification="example"' in service
                if attempt == 0:
                    _, _, source = browse.post('/en/services/1/correction', '/en/services/1',
                                               report='Portable demo restart fixture', reply_contact='portable@example.test')
                    assert 'Your report was received' in source
                password = password_path.read_text().strip()
                status, path, source = Client().post('/staff/login', '/staff/login',
                                                     email='reviewer@example.test', password=password)
                assert status == 200 and path == '/staff'
                assert 'Portable demo restart fixture' in source and 'portable@example.test' in source
            finally:
                stop(process)
    print('Portable launch and restart passed: public search, staff sign-in and saved correction.')


if __name__ == '__main__':
    run(Path(sys.argv[1]).resolve(), sys.argv[2] if len(sys.argv) > 2 else None)
