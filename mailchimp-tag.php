<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: https://www.aub.edu.lb');

// ⚠️ ONLY place the API key lives. Never in HTML/JS.
$API_KEY = 'PASTE_YOUR_MAILCHIMP_API_KEY_HERE';
$LIST_ID = 'ee8a1b6bbb';

$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$tag   = isset($_POST['tag'])   ? trim($_POST['tag'])   : 'Form Submitted';
$fname = isset($_POST['fname']) ? trim($_POST['fname']) : '';
$lname = isset($_POST['lname']) ? trim($_POST['lname']) : '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid email']);
    exit;
}

$dc   = substr($API_KEY, strpos($API_KEY, '-') + 1);
$hash = md5(strtolower($email));

function mc($url, $method, $body, $key) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Basic ' . base64_encode('anystring:' . $key),
            'Content-Type: application/json'
        ],
        CURLOPT_POSTFIELDS     => json_encode($body)
    ]);
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, $res];
}

// 1) Add or update the member
mc("https://$dc.api.mailchimp.com/3.0/lists/$LIST_ID/members/$hash", 'PUT', [
    'email_address' => $email,
    'status_if_new' => 'subscribed',
    'merge_fields'  => ['FNAME' => $fname, 'LNAME' => $lname]
], $API_KEY);

// 2) Add the tag — this is what makes the automation repeatable
list($code, $res) = mc("https://$dc.api.mailchimp.com/3.0/lists/$LIST_ID/members/$hash/tags", 'POST', [
    'tags' => [['name' => $tag, 'status' => 'active']]
], $API_KEY);

echo json_encode(['ok' => $code < 300, 'status' => $code]);