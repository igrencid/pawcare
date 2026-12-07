<?php
return [
    // Unset preserves RC4 behavior locally. Production release-check requires explicit IDs.
    'finance_manager_ids' => array_values(array_filter(array_map('trim', explode(',', (string)env('PAWCARE_FINANCE_MANAGER_IDS', ''))), fn ($id) => $id !== '')),
    'staff_manager_ids' => array_values(array_filter(array_map('trim', explode(',', (string)env('PAWCARE_STAFF_MANAGER_IDS', ''))), fn ($id) => $id !== '')),
];
