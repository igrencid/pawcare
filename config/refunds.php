<?php
return [
 // Explicit opt-in after provider sandbox testing and merchant policy approval.
 'midtrans_api_enabled'=>filter_var(env('PAWCARE_REFUND_API_ENABLED',false),FILTER_VALIDATE_BOOLEAN),
 'provider_types'=>['credit_card','gopay','qris','shopeepay','dana','akulaku'],
 'manual_bank_types'=>['bank_transfer','echannel','cstore'],
];
