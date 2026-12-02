<?php
return [
    // Unset preserves RC4 behavior locally. Production release-check requires explicit IDs.
    'staff_manager_ids' => array_values(array_filter(array_map('trim', explode(',', (string)env('PAWCARE_STAFF_MANAGER_IDS', ''))), fn ($id) => $id !== '')),
];
