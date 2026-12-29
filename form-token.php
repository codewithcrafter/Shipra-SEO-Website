<?php
require_once __DIR__ . '/includes/bootstrap.php';
$id=(string)($_GET['id']??'');
if(!preg_match('/^[a-z0-9-]{2,40}$/',$id)){http_response_code(400);exit;}
reset_form_token($id);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['csrf_token' => csrf_token(), 'form_key' => form_token($id)], JSON_UNESCAPED_SLASHES);
