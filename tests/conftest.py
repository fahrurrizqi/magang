import os

import pytest


@pytest.fixture(scope='session')
def base_url() -> str:
    return os.getenv('BASE_URL', 'http://127.0.0.1:8000')


@pytest.fixture(scope='session')
def valid_credentials(base_url) -> tuple[str, str]:
    """Create a fresh test user via the app registration endpoint and return credentials.
    Falls back to environment defaults if creation fails.
    """
    import requests
    import random
    import string
    import os
    # base defaults
    base_user = os.getenv('TEST_USER', 'student_test')
    pwd = os.getenv('TEST_PASSWORD', 'password_test')

    for _ in range(6):
        suffix = ''.join(random.choices(string.ascii_lowercase + string.digits, k=6))
        username = f"{base_user}_{suffix}"
        email = f"{username}@example.com"
        try:
            resp = requests.post(base_url.rstrip('/') + '/register.php', data={
                'username': username,
                'password': pwd,
                'confirm_password': pwd,
                'full_name': 'Automation Test',
                'email': email
            }, timeout=10)
            if resp.status_code == 200 and ('Akun berhasil dibuat' in resp.text or 'Akun berhasil' in resp.text):
                return (username, pwd)
        except Exception:
            pass
    # fallback to environment values (may or may not exist in DB)
    return (os.getenv('TEST_USER', 'student_test'), os.getenv('TEST_PASSWORD', 'password_test'))


# Ensure a test user exists in the database for login tests
@pytest.fixture(scope='session', autouse=True)
def ensure_test_user(valid_credentials, base_url) -> None:
    """Create or replace the test user using the application's registration endpoint
    (preferred) or fall back to direct DB insertion if necessary.
    """
    import requests
    import time

    user, pwd = valid_credentials

    # Try to create user via register.php (uses the same server-side hashing)
    try:
        url = base_url.rstrip('/') + '/register.php'
        # Remove existing user by attempting a registration with same username will fail,
        # so first try a cleanup via a direct request to a helper endpoint if present (skip otherwise).
        resp = requests.post(url, data={
            'username': user,
            'password': pwd,
            'confirm_password': pwd,
            'full_name': 'Automation Test',
            'email': f'{user}@example.com'
        }, timeout=10)
        # If registration returns success text, we're done. Wait shortly for DB to commit.
        if resp.status_code == 200 and ('Akun berhasil dibuat' in resp.text or 'success' in resp.text.lower()):
            time.sleep(0.5)
            return
    except Exception:
        # proceed to DB fallback
        pass

    # Fallback: try direct DB insertion (best-effort)
    try:
        import subprocess
        import pymysql
        import os

        # Get DB connection info from env with sensible defaults matching includes/config.php
        db_host = os.getenv('DB_HOST', os.getenv('MYSQLHOST', '127.0.0.1'))
        db_port = int(os.getenv('DB_PORT', os.getenv('MYSQLPORT', '3306')))
        db_user = os.getenv('DB_USERNAME', os.getenv('MYSQLUSER', 'oseecoid_itp'))
        db_pass = os.getenv('DB_PASSWORD', os.getenv('MYSQLPASSWORD', 'vG_M6ANKnZF^`]+9))'))
        db_name = os.getenv('DB_NAME', os.getenv('MYSQLDATABASE', 'oseecoid_itp'))

        # Compute PHP-compatible hash via PHP CLI
        try:
            out = subprocess.check_output(['php', '-r', f"echo password_hash('{pwd}', PASSWORD_DEFAULT);"], stderr=subprocess.STDOUT, universal_newlines=True)
            pwd_hash = out.strip()
        except Exception:
            pwd_hash = None

        conn = pymysql.connect(host=db_host, port=db_port, user=db_user, password=db_pass, database=db_name, autocommit=True)
        with conn.cursor() as cur:
            cur.execute("DELETE FROM users WHERE username = %s", (user,))
            if pwd_hash:
                cur.execute("INSERT INTO users (username, password, full_name, email, role) VALUES (%s, %s, %s, %s, %s)", (user, pwd_hash, 'Automation Test', f'{user}@example.com', 'student'))
            else:
                cur.execute("INSERT INTO users (username, password, full_name, email, role) VALUES (%s, %s, %s, %s, %s)", (user, '!', 'Automation Test', f'{user}@example.com', 'student'))
    except Exception:
        # Do not raise — leave tests to fail with clear error instead
        return
