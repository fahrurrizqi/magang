import random
import re
import string
from playwright.sync_api import Page, expect
from .pages.register_page import RegisterPage


def _random_suffix(length: int = 6) -> str:
    return ''.join(random.choices(string.ascii_lowercase + string.digits, k=length))


def test_register_success(page: Page, base_url: str):
    register_page = RegisterPage(page)
    register_page.navigate(base_url)
    page.wait_for_timeout(800)

    suffix = _random_suffix()
    username = f'auto_user_{suffix}'
    email = f'auto_{suffix}@example.com'
    password = 'Password123!'

    register_page.register(
        full_name='Automation Tester',
        email=email,
        username=username,
        password=password,
        confirm_password=password,
    )
    page.wait_for_timeout(1500)

    expect(register_page.success_alert).to_be_visible(timeout=15000)
    expect(page).to_have_url(re.compile(r'.*/login.php'), timeout=15000)
