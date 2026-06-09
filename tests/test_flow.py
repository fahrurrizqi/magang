import random
import re
import string
from playwright.sync_api import Page, expect
from .pages.register_page import RegisterPage
from .pages.login_page import LoginPage


def _random_suffix(length: int = 6) -> str:
    return ''.join(random.choices(string.ascii_lowercase + string.digits, k=length))


def test_unified_flow(page: Page, base_url: str):
    # 1. REGISTER NEW USER
    register_page = RegisterPage(page)
    register_page.navigate(base_url)
    page.wait_for_timeout(1500)  # Pacing

    suffix = _random_suffix()
    username = f'auto_user_{suffix}'
    email = f'auto_{suffix}@example.com'
    password = 'Password123!'

    print(f"Registering user: {username}")
    register_page.register(
        full_name='Automation Tester',
        email=email,
        username=username,
        password=password,
        confirm_password=password,
    )

    # Verify registration success redirection to login.php
    expect(page).to_have_url(re.compile(r'.*/login.php'), timeout=15000)
    page.wait_for_timeout(1500)

    # 2. LOGIN FAILURE ATTEMPT
    login_page = LoginPage(page)
    print("Testing login failure...")
    login_page.clean_login(username, 'wrong_password')
    page.wait_for_timeout(2000)

    # Verify error message is displayed
    expect(login_page.error_message).to_be_visible(timeout=15000)
    page.wait_for_timeout(1500)

    # 3. LOGIN SUCCESS ATTEMPT
    print("Testing login success...")
    login_page.clean_login(username, password)
    page.wait_for_timeout(2000)

    # 4. DIRECTLY ENTER DASHBOARD
    print("Verifying dashboard entry...")
    expect(page).to_have_url(re.compile(r'.*/user/.*'), timeout=15000)
    page.wait_for_timeout(2000)

    # 5. TESTING FREE TRIAL
    print("Navigating to Free Trial page...")
    page.goto(f"{base_url}/trial.php")
    page.wait_for_timeout(2000)

    # --- LISTENING TRIAL ---
    print("Opening Listening Trial...")
    listening_btn = page.get_by_role('button', name=re.compile('View Sample Questions', re.I)).first
    listening_btn.click()
    page.wait_for_timeout(1500)

    expect(page.locator('#sampleModalTitle')).to_contain_text('Listening', timeout=5000)

    # Choose options for Listening (3 questions)
    for q_idx, option in [(0, 'A'), (1, 'B'), (2, 'C')]:
        opt_locator = page.locator(f'label[for="q_listening_{q_idx}_{option}"]')
        if opt_locator.is_visible():
            opt_locator.click()
            page.wait_for_timeout(1000)

    # Submit Listening quiz
    print("Submitting Listening Trial...")
    submit_btn = page.locator('#submitQuizBtn')
    if submit_btn.is_visible():
        submit_btn.click()
        page.wait_for_timeout(3000)  # Wait to let result modal be clearly viewed

    # Verify result modal, then close it
    expect(page.locator('#resultModal')).to_be_visible(timeout=5000)
    page.locator('#resultModal .btn-close').click()
    page.wait_for_timeout(1500)

    # --- STRUCTURE TRIAL ---
    print("Opening Structure Trial...")
    structure_btns = page.get_by_role('button', name=re.compile('View Sample Questions', re.I))
    if structure_btns.count() >= 2:
        structure_btns.nth(1).click()
        page.wait_for_timeout(1500)

        expect(page.locator('#sampleModalTitle')).to_contain_text('Structure', timeout=5000)

        # Choose options for Structure (3 questions)
        for q_idx, option in [(0, 'C'), (1, 'C'), (2, 'C')]:
            opt_locator = page.locator(f'label[for="q_structure_{q_idx}_{option}"]')
            if opt_locator.is_visible():
                opt_locator.click()
                page.wait_for_timeout(1000)

        # Submit Structure quiz
        print("Submitting Structure Trial...")
        if submit_btn.is_visible():
            submit_btn.click()
            page.wait_for_timeout(3000)

        # Verify result modal, then close it
        expect(page.locator('#resultModal')).to_be_visible(timeout=5000)
        page.locator('#resultModal .btn-close').click()
        page.wait_for_timeout(1500)

    # --- READING TRIAL ---
    print("Opening Reading Trial...")
    if structure_btns.count() >= 3:
        structure_btns.nth(2).click()
        page.wait_for_timeout(1500)

        expect(page.locator('#sampleModalTitle')).to_contain_text('Reading', timeout=5000)

        # Choose options for Reading (3 questions)
        for q_idx, option in [(0, 'A'), (1, 'B'), (2, 'C')]:
            opt_locator = page.locator(f'label[for="q_reading_{q_idx}_{option}"]')
            if opt_locator.is_visible():
                opt_locator.click()
                page.wait_for_timeout(1000)

        # Submit Reading quiz
        print("Submitting Reading Trial...")
        if submit_btn.is_visible():
            submit_btn.click()
            page.wait_for_timeout(3000)

        # Verify result modal, then close it
        expect(page.locator('#resultModal')).to_be_visible(timeout=5000)
        page.locator('#resultModal .btn-close').click()
        page.wait_for_timeout(2000)

    print("Unified test flow completed successfully!")
