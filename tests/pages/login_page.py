from playwright.sync_api import Page

class LoginPage:
    def __init__(self, page: Page):
        self.page = page
        self.username_input = page.locator('input[name="username"]')
        self.password_input = page.locator('input[name="password"]')
        self.login_button = page.get_by_role('button', name='Login')
        self.error_message = page.locator('.tg-alert.error')

    def navigate(self, base_url: str):
        self.page.goto(f"{base_url}/login.php")
        self.page.wait_for_timeout(800)

    def login(self, username: str, password: str):
        self.username_input.click()
        self.username_input.type(username, delay=80)
        self.page.wait_for_timeout(500)
        self.password_input.click()
        self.password_input.type(password, delay=80)
        self.page.wait_for_timeout(500)
        self.login_button.click()
        self.page.wait_for_timeout(800)

    def clean_login(self, username: str, password: str):
        self.username_input.fill("")
        self.username_input.click()
        self.username_input.type(username, delay=80)
        self.page.wait_for_timeout(500)
        self.password_input.fill("")
        self.password_input.click()
        self.password_input.type(password, delay=80)
        self.page.wait_for_timeout(500)
        self.login_button.click()
        self.page.wait_for_timeout(800)
