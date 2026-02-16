I will implement the certificate generation feature by enhancing the existing functionality and making it accessible to administrators.

### 1. Enable Certificate Access for Admins
Currently, certificate generation (`user/export_pdf.php`) is restricted to students only. I will:
-   **Update Access Control**: Allow users with the `admin` role to access the certificate generation page.
-   **Adjust Data Retrieval**: Modify the database query to allow admins to view any test session's certificate (students are restricted to their own sessions).

### 2. Improve Certificate Generation (Student & Admin)
The current certificate page is just a web view. I will improve the user experience to make it function like a real generator:
-   **Auto-Print**: Uncomment the `window.print()` JavaScript command in `user/export_pdf.php` so the print/save-as-pdf dialog opens automatically when the page loads.
-   **Clearer UI**: Update the button text in the Student Dashboard (`user/result.php`) from "Download PDF" to **"Print / Save Certificate"** to accurately reflect the functionality.

### 3. Add Certificate Button to Admin Panel
Admins currently cannot see the certificate link. I will:
-   **Update `admin/view_result.php`**: Add a **"Print Certificate"** button to the Score Card section, linking to the enhanced certificate page.

### Summary of Changes
-   **`user/export_pdf.php`**: Allow admin access + Auto-trigger print dialog.
-   **`user/result.php`**: Rename button for clarity.
-   **`admin/view_result.php`**: Add certificate button for admins.