<?php

return [
    'routes' => [
        ['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
        ['name' => 'api#state', 'url' => '/api/state', 'verb' => 'GET'],
        ['name' => 'api#year', 'url' => '/api/years/{year}', 'verb' => 'GET'],
        ['name' => 'api#saveEntry', 'url' => '/api/entries', 'verb' => 'POST'],
        ['name' => 'api#deleteEntry', 'url' => '/api/entries/{year}/{month}', 'verb' => 'DELETE'],
        ['name' => 'api#payrollPdf', 'url' => '/api/entries/{year}/{month}/payroll.pdf', 'verb' => 'GET'],
        ['name' => 'api#payrollPdfSigned', 'url' => '/api/entries/{year}/{month}/payroll.pdf', 'verb' => 'POST'],
        ['name' => 'api#reminderPreview', 'url' => '/api/reminders/preview', 'verb' => 'GET'],
        ['name' => 'api#saveAddress', 'url' => '/api/profile/address', 'verb' => 'PUT'],
        ['name' => 'capabilitySettings#update', 'url' => '/api/capability-settings', 'verb' => 'PUT'],
        ['name' => 'roleSettings#update', 'url' => '/api/role-settings', 'verb' => 'PUT'],
        ['name' => 'localeSettings#update', 'url' => '/api/locale-settings', 'verb' => 'PUT'],
        ['name' => 'documentSettings#state', 'url' => '/api/document-settings', 'verb' => 'GET'],
        ['name' => 'documentSettings#saveDraft', 'url' => '/api/document-settings', 'verb' => 'PUT'],
        ['name' => 'documentSettings#approve', 'url' => '/api/document-settings/approve', 'verb' => 'POST'],
        ['name' => 'documentSettings#uploadForm', 'url' => '/api/document-settings/form', 'verb' => 'POST'],
        ['name' => 'documentSettings#saveForm', 'url' => '/api/document-settings/form', 'verb' => 'PUT'],
        ['name' => 'documentSettings#formPreview', 'url' => '/api/document-settings/form', 'verb' => 'GET'],
        ['name' => 'demo_admin#install', 'url' => '/api/admin/demo-pack/install', 'verb' => 'POST'],
        ['name' => 'demo_admin#cleanup', 'url' => '/api/admin/demo-pack/cleanup', 'verb' => 'POST'],
    ],
];
