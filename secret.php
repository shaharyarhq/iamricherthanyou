<?php

// test_webhook.php - Place in project root and run with: ddev exec php test_webhook.php

$secret = 'whsec_MjDszFslSrqRDHzo0l5JDRzDdqOqnOxXXPBig2BdzIc';
$webhookId = '53b2c0f8-9038-438b-8e11-e031ad37eca2';
$timestamp = '1787941501';
$signatureHeader = 'v1,CjUSYtZkZcrHVIeLGlL2ZbzHhg2h5GbRyERVm5F+OU4=';

// The actual payload from your logs
$payload = '{"type":"checkout.updated","timestamp":"2026-08-28T17:26:09.367485Z","data":{"id":"3c6bc2bc-41b1-4ce3-8000-f4747a2ee299","created_at":"2026-08-28T17:25:49.735199Z","modified_at":"2026-08-28T17:26:05.362665Z","custom_field_data":{},"payment_processor":"stripe","status":"open","client_secret":"polar_c_2hbUyn8gfzOg9qalaHXnuZPLfBB7c8JtGQs5a3Y5rfl","url":"https://sandbox.polar.sh/checkout/polar_c_2hbUyn8gfzOg9qalaHXnuZPLfBB7c8JtGQs5a3Y5rfl","expires_at":"2026-08-29T17:25:49.735173Z","success_url":"https://secluding-debrief-lunar.ngrok-free.dev/?paid=1","return_url":null,"embed_origin":null,"amount":1500,"seats":null,"min_seats":null,"max_seats":null,"units":null,"min_units":null,"max_units":null,"discount_amount":0,"net_amount":1500,"tax_amount":null,"tax_behavior":null,"total_amount":1500,"currency":"usd","allow_trial":true,"active_trial_interval":null,"active_trial_interval_count":null,"trial_end":null,"organization_id":"59dad60e-5f71-4cf1-b67b-337a8c2d0434","product_id":"4a2db32b-a6e0-4f7e-9db7-ec8e63bb2423","product_price_id":"a7c63eeb-5813-4637-a3f4-cecd9ddb9d35","discount_id":null,"allow_discount_codes":true,"require_billing_address":false,"is_discount_applicable":true,"is_free_product_price":false,"is_payment_required":true,"is_payment_setup_required":false,"is_payment_form_required":true,"customer_id":null,"is_business_customer":false,"customer_name":"Shery","customer_email":"shery.codes@gmail.com","customer_ip_address":null,"customer_billing_name":null,"customer_billing_address":null,"customer_tax_id":null,"locale":"en","payment_method_type":"card","payment_processor_metadata":{"publishable_key":"pk_test_51Q025lDIA9pgt25rcR0OlBAZmrUlTJlbGDlCiumahhlqiHSzcBJvtKTsXptB0FXgBcrJ1nG6LbIZGMRZrohO0JZN00MQPYIDJu"},"customer_billing_address_fields":{"country":true,"state":false,"city":false,"postal_code":false,"line1":false,"line2":false},"billing_address_fields":{"country":"required","state":"disabled","city":"disabled","postal_code":"disabled","line1":"disabled","line2":"disabled"},"trial_interval":null,"trial_interval_count":null,"metadata":{"type":"climb","amount":"15","listing_id":"1"},"external_customer_id":null,"customer_external_id":null,"products":[{"id":"4a2db32b-a6e0-4f7e-9db7-ec8e63bb2423","created_at":"2026-08-28T10:37:40.665485Z","modified_at":null,"trial_interval":null,"trial_interval_count":null,"name":"Board Bid","description":null,"visibility":"public","recurring_interval":null,"recurring_interval_count":null,"meter_interval":null,"meter_interval_count":null,"is_recurring":false,"is_archived":false,"organization_id":"59dad60e-5f71-4cf1-b67b-337a8c2d0434","prices":[{"created_at":"2026-08-28T10:37:40.680808Z","modified_at":null,"id":"a7c63eeb-5813-4637-a3f4-cecd9ddb9d35","source":"catalog","amount_type":"custom","price_currency":"usd","tax_behavior":null,"is_archived":false,"product_id":"4a2db32b-a6e0-4f7e-9db7-ec8e63bb2423","type":"one_time","recurring_interval":null,"minimum_amount":500,"maximum_amount":null,"preset_amount":500}],"benefits":[],"medias":[]}],"product":{"id":"4a2db32b-a6e0-4f7e-9db7-ec8e63bb2423","created_at":"2026-08-28T10:37:40.665485Z","modified_at":null,"trial_interval":null,"trial_interval_count":null,"name":"Board Bid","description":null,"visibility":"public","recurring_interval":null,"recurring_interval_count":null,"meter_interval":null,"meter_interval_count":null,"is_recurring":false,"is_archived":false,"organization_id":"59dad60e-5f71-4cf1-b67b-337a8c2d0434","prices":[{"created_at":"2026-08-28T10:37:40.680808Z","modified_at":null,"id":"a7c63eeb-5813-4637-a3f4-cecd9ddb9d35","source":"catalog","amount_type":"custom","price_currency":"usd","tax_behavior":null,"is_archived":false,"product_id":"4a2db32b-a6e0-4f7e-9db7-ec8e63bb2423","type":"one_time","recurring_interval":null,"minimum_amount":500,"maximum_amount":null,"preset_amount":500}],"benefits":[],"medias":[]},"product_price":{"created_at":"2026-08-28T10:37:40.680808Z","modified_at":null,"id":"a7c63eeb-5813-4637-a3f4-cecd9ddb9d35","source":"catalog","amount_type":"custom","price_currency":"usd","tax_behavior":null,"is_archived":false,"product_id":"4a2db32b-a6e0-4f7e-9db7-ec8e63bb2423","type":"one_time","recurring_interval":null,"minimum_amount":500,"maximum_amount":null,"preset_amount":500},"prices":{"4a2db32b-a6e0-4f7e-9db7-ec8e63bb2423":[{"created_at":"2026-08-28T10:37:40.680808Z","modified_at":null,"id":"a7c63eeb-5813-4637-a3f4-cecd9ddb9d35","source":"catalog","amount_type":"custom","price_currency":"usd","tax_behavior":null,"is_archived":false,"product_id":"4a2db32b-a6e0-4f7e-9db7-ec8e63bb2423","type":"one_time","recurring_interval":null,"minimum_amount":500,"maximum_amount":null,"preset_amount":500}]},"discount":null,"subscription_id":null,"attached_custom_fields":[],"customer_metadata":{},"subtotal_amount":1500}}';

$signedContent = "{$webhookId}.{$timestamp}.{$payload}";

// Test different secret formats
$secrets = [
    'Original with whsec_' => $secret,
    'Without whsec_' => substr($secret, 6),
];

foreach ($secrets as $label => $secretKey) {
    echo "\n===== Testing: {$label} =====\n";

    // Try as base64 decoded
    $decoded = base64_decode($secretKey, true);
    if ($decoded === false) {
        echo "Failed to base64 decode\n";
        $decoded = $secretKey;
    }

    // Compute signature
    $computed = base64_encode(hash_hmac('sha256', $signedContent, $decoded, true));
    echo "Computed: {$computed}\n";

    // Extract the signature from header
    $extracted = trim(substr($signatureHeader, 3));
    echo "Extracted: {$extracted}\n";
    echo "Match: " . ($computed === $extracted ? "✓ YES" : "✗ NO") . "\n";
}

// Also test with the raw secret (not base64 decoded)
echo "\n===== Testing: Raw secret (no base64 decode) =====\n";
$computed = base64_encode(hash_hmac('sha256', $signedContent, $secret, true));
echo "Computed: {$computed}\n";
$extracted = trim(substr($signatureHeader, 3));
echo "Extracted: {$extracted}\n";
echo "Match: " . ($computed === $extracted ? "✓ YES" : "✗ NO") . "\n";

// Test if the problem is with the payload string
echo "\n===== Testing: Different payload formatting =====\n";

// Try with escaped JSON
$payload2 = json_encode(json_decode($payload));
$signedContent2 = "{$webhookId}.{$timestamp}.{$payload2}";
$decoded = base64_decode(substr($secret, 6), true);
$computed = base64_encode(hash_hmac('sha256', $signedContent2, $decoded, true));
echo "With re-encoded JSON: {$computed}\n";
echo "Match: " . ($computed === $extracted ? "✓ YES" : "✗ NO") . "\n";
