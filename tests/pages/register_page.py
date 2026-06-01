from playwright.sync_api import Page

class RegisterPage:
    def __init__(self, page: Page):
        self.page = page
        self.full_name_input = page.locator('input[name="full_name"]')
        self.email_input = page.locator('input[name="email"]')
        self.phone_input = page.locator('input[name="phone"]')
        self.username_input = page.locator('input[name="username"]')
        self.password_input = page.locator('input[name="password"]')
        self.confirm_password_input = page.locator('input[name="confirm_password"]')
        self.terms_checkbox = page.locator('input#terms')
        self.submit_button = page.locator('button[type="submit"]')
        self.success_alert = page.locator('.tg-alert.success')
        self.error_alert = page.locator('.tg-alert.error')

    def navigate(self, base_url: str):
        self.page.goto(f"{base_url}/register.php")
        self.page.wait_for_timeout(800)

    def register(self, full_name: str, email: str, username: str, password: str, confirm_password: str | None = None):
        self.full_name_input.click()
        self.full_name_input.type(full_name, delay=60)
        self.page.wait_for_timeout(500)
        self.email_input.click()
        self.email_input.type(email, delay=60)
        self.page.wait_for_timeout(500)
        self.phone_input.click()
        self.phone_input.type('', delay=60)
        self.page.wait_for_timeout(300)
        self.username_input.click()
        self.username_input.type(username, delay=60)
        self.page.wait_for_timeout(500)
        self.password_input.click()
        self.password_input.type(password, delay=60)
        self.page.wait_for_timeout(500)
        self.confirm_password_input.click()
        self.confirm_password_input.type(confirm_password or password, delay=60)
        self.page.wait_for_timeout(500)
        self.terms_checkbox.check()
        self.page.wait_for_timeout(300)
        self.submit_button.click()
        self.page.wait_for_timeout(1000)
