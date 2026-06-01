import re
from playwright.sync_api import Page, expect
from .pages.login_page import LoginPage


def test_login_success(page: Page, base_url: str, valid_credentials: tuple[str, str]):
    login_page = LoginPage(page)
    login_page.navigate(base_url)
    page.wait_for_timeout(800)

    username, password = valid_credentials
    login_page.login(username, password)
    page.wait_for_timeout(1200)

    expect(page).to_have_url(re.compile(r'.*/user/.*'), timeout=15000)


def test_login_failure(page: Page, base_url: str):
    login_page = LoginPage(page)
    login_page.navigate(base_url)
    page.wait_for_timeout(800)

    login_page.login('invalid_user', 'wrong_password')
    page.wait_for_timeout(1200)

    expect(login_page.error_message).to_be_visible(timeout=15000)
