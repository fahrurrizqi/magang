import os

import pytest


@pytest.fixture(scope='session')
def base_url() -> str:
    return os.getenv('BASE_URL', 'http://127.0.0.1:8000')


@pytest.fixture(scope='session')
def valid_credentials() -> tuple[str, str]:
    return (
        os.getenv('TEST_USER', 'student_test'),
        os.getenv('TEST_PASSWORD', 'password_test'),
    )
