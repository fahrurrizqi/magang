<?php
// includes/PdfHelper.php

function attemptPdfGeneration($html, $filename = 'document.pdf', $orientation = 'P')
{
    // Check if composer autoload exists
    $autoload_path = __DIR__ . '/../vendor/autoload.php';
    if (file_exists($autoload_path)) {
        require_once $autoload_path;

        if (class_exists(\Mpdf\Mpdf::class)) {
            try {
                // Initialize mPDF
                $mpdf = new \Mpdf\Mpdf([
                    'mode' => 'utf-8',
                    'format' => 'A4',
                    'orientation' => $orientation,
                    'margin_left' => 15,
                    'margin_right' => 15,
                    'margin_top' => 15,
                    'margin_bottom' => 15
                ]);

                // Set metadata
                $mpdf->SetCreator('TOEFL ITP System');
                $mpdf->SetAuthor('Admin');
                $mpdf->SetTitle($filename);

                // Write HTML
                $mpdf->WriteHTML($html);

                // Output PDF
                $mpdf->Output($filename, 'I'); // I = Inline browser view, D = Download
                exit;
            } catch (\Mpdf\MpdfException $e) {
                // Fallback if mPDF errors
                error_log("mPDF Error: " . $e->getMessage());
            }
        }
    }

    // Fallback behavior: Just show HTML with print script
    echo $html;
    echo '<script>window.print();</script>';
}
