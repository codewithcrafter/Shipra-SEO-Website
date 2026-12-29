<?php
require_once __DIR__ . '/includes/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method not allowed.');}
$csrfToken=(string)($_POST['csrf_token']??'');
if(!$csrfToken||!hash_equals($_SESSION['csrf']??'',$csrfToken)){
    http_response_code(400);
    if(isset($_POST['ajax'])){header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>false,'message'=>'Your secure form session expired. Reload the page and try again.']);exit;}
    exit('Your secure form session expired. Reload the page and try again.');
}
$formKey=(string)($_POST['form_key']??'');$formId=(string)($_POST['form_id']??'');$validKey=$formId!==''&&!empty($_SESSION['form_keys'][$formId])&&hash_equals($_SESSION['form_keys'][$formId],$formKey);
if(!$validKey){http_response_code(400);if(isset($_POST['ajax'])){header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>false,'message'=>'This form expired. Please reload the page and try again.']);exit;}exit('This form was already submitted or expired. Reload the page and try again.');}
$name=trim($_POST['full_name']??$_POST['fullName']??$_POST['name']??'');
$email=trim($_POST['email']??'');
$phone='';
foreach(['phone','contactNumber','phoneNumber','phone_number','mobile','mobile_number','telephone'] as $phoneField){$postedPhone=$_POST[$phoneField]??null;if(is_scalar($postedPhone)&&trim((string)$postedPhone)!==''){$phone=trim((string)$postedPhone);break;}}
$isMainContact=$formId==='contact-main';
$hasWebsite=null;
$websiteUrl='';
$project=$isMainContact?'':trim((string)($_POST['project_name']??$_POST['projectName']??$_POST['website']??''));
if($isMainContact)$project='';
$service=trim((string)($_POST['selected_service']??$_POST['interest']??''));
$message=trim((string)($_POST['message']??''));
$formSource=match($formId){'callback-popup'=>'popup','contact-main'=>'contact',default=>str_starts_with($formId,'inline-')?'inline':'contact'};
$digits=preg_replace('/\D/','',$phone);
$phoneInvalid=$phone!==''&&(strlen($digits)<7||strlen($digits)>15);
if($isMainContact&&($phone===''||mb_strlen($phone)>40||!preg_match('/^[+\d\s().-]+$/',$phone)))$phoneInvalid=true;
$websiteInvalid=false;
$projectInvalid=!$isMainContact&&$project==='';
if(mb_strlen($name)<2||!filter_var($email,FILTER_VALIDATE_EMAIL)||$phoneInvalid||$websiteInvalid||$projectInvalid){http_response_code(422);if(isset($_POST['ajax'])){header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>false,'message'=>'Please provide valid required contact details.']);exit;}exit('Please provide valid required contact details.');}
try{$stmt=db()->prepare('INSERT INTO contact_enquiries(full_name,email,phone,has_website,website_url,project_name,selected_service,message,form_source) VALUES(?,?,?,?,?,?,?,?,?)');$stmt->execute([$name,$email,$phone,null,'',$project,$service,$message,$formSource]);}catch(Throwable $e){error_log('Contact enquiry insert failed: '.$e->getMessage());http_response_code(500);if(isset($_POST['ajax'])){header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>false,'message'=>'We could not save your enquiry right now. Please try again in a moment.']);exit;}exit('We could not save your enquiry. Please try again.');}
reset_form_token($formId);
$_SESSION['csrf']=bin2hex(random_bytes(32));
if(isset($_POST['ajax'])){header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>true,'message'=>'Thank you. Your enquiry has been submitted.','csrf_token'=>csrf_token(),'form_key'=>form_token($formId)]);exit;}
$returnTo=(string)($_POST['return_to']??'contact.php');if(!preg_match('#^(index|about|services|blog|contact)\.php$|^(blog|services)/[a-z0-9-]+\.php$#',$returnTo))$returnTo='contact.php';
$pathPrefix=str_contains($returnTo,'/')?'../':'';
$_SESSION['form_success']='Thank you. Your enquiry has been submitted.';header('Location: '.$pathPrefix.$returnTo.'#formSuccess');exit;
