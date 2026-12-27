<?php

return [
    'max_upload_kb' => 20480,
    'allowed_extensions' => ['pdf', 'docx', 'png', 'jpg', 'jpeg'],
    'allowed_roles' => ['approver', 'signer', 'reviewer', 'witness'],
    'allowed_route_types' => ['sequential', 'parallel'],
    'allowed_verification_methods' => ['token', 'token_otp', 'sanctum_token'],
    'invitation_ttl_hours' => 72,
    'max_verify_attempts' => 5,
    'storage_subdir' => 'sign/documents',
];
