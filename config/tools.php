<?php
return [
    // AI model for the paid CV revamp (quality matters more than speed here).
    'cv_model'      => env('AI_CV_MODEL', 'claude-sonnet-5-5'),
    // AI model used only as a fallback to read scanned PDFs in the PDF-to-Word converter.
    'convert_model' => env('AI_CONVERT_MODEL', 'claude-haiku-5-5'),
    'max_upload_bytes' => 5 * 1024 * 1024,
];
