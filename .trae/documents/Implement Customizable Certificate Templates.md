I will implement a certificate customization system allowing administrators to modify the certificate's appearance and content using the `site_settings` table.

### 1. Database Configuration
I will use the existing `site_settings` table to store certificate configuration. Key settings will include:
-   `cert_title`: The main title (e.g., "Certificate of Achievement")
-   `cert_subtitle`: The subtitle (e.g., "TOEFL Institutional Testing Program")
-   `cert_body_text`: The main text with placeholders like `{name}`, `{score}`, `{level}`, `{date}`.
-   `cert_signature_name`: Name of the signer.
-   `cert_signature_title`: Title of the signer.
-   `cert_background_css`: Custom CSS for styling (colors, borders).

### 2. Admin Interface (`admin/certificate_config.php`)
I will create a new page in the admin panel:
-   **Form Fields**: Inputs for all the settings above.
-   **Live Preview**: A section showing what the certificate looks like with dummy data as the admin edits.
-   **Save Handler**: A backend script (or self-posting form) to update the `site_settings` table.

### 3. Update Certificate Generation (`user/export_pdf.php`)
I will modify the student's certificate page to:
-   **Fetch Settings**: Retrieve the custom values from `site_settings`.
-   **Apply Template**: Use the stored title, body, and CSS instead of the hardcoded values.
-   **Replace Placeholders**: Dynamically inject the student's name, score, and date into the customized text.

### Implementation Steps
1.  **Create `admin/certificate_config.php`**: The editor UI with preview.
2.  **Update `admin/sidebar.php`**: Add a link to the new Certificate Settings page.
3.  **Update `user/export_pdf.php`**: Refactor to use dynamic settings.
4.  **Seed Default Settings**: Ensure the `site_settings` table has default values so the certificate works immediately.