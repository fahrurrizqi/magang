---
name: "pdf-reader"
description: "Reads PDF files and extracts text content for analysis. Invoke when user provides a PDF file path and asks to read or analyze it."
---

# PDF Reader

This skill enables reading and extracting text from PDF files using Python.

## Prerequisites

- Python 3.x installed
- `pypdf` library installed (`pip install pypdf`)

## Usage

1.  **Install Dependencies**:
    Check if `pypdf` is installed. If not, install it:
    ```bash
    pip install pypdf
    ```

2.  **Create Extraction Script**:
    Create a temporary Python script (e.g., `extract_pdf.py`) with the following content:

    ```python
    import sys
    from pypdf import PdfReader

    def extract_text(pdf_path):
        try:
            reader = PdfReader(pdf_path)
            text = ""
            for page in reader.pages:
                text += page.extract_text() + "\n"
            return text
        except Exception as e:
            return f"Error reading PDF: {str(e)}"

    if __name__ == "__main__":
        if len(sys.argv) < 2:
            print("Usage: python extract_pdf.py <pdf_path>")
            sys.exit(1)
        
        pdf_path = sys.argv[1]
        print(extract_text(pdf_path))
    ```

3.  **Run Extraction**:
    Execute the script with the target PDF file path:
    ```bash
    python extract_pdf.py "path/to/file.pdf"
    ```

4.  **Process Output**:
    The script will output the text content of the PDF. Use this text to answer user queries or generate content.

5.  **Cleanup**:
    Remove the temporary script if desired.
