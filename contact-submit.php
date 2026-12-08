<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

if (!is_post()) { redirect(base_url().'/contact.php'); }
csrf_verify();

$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$company = trim((string)($_POST['company'] ?? ''));
$country = trim((string)($_POST['country'] ?? ''));
$product_id = (int)($_POST['product_id'] ?? 0) ?: null;
$subject = trim((string)($_POST['subject'] ?? 'Website inquiry'));
$message = trim((string)($_POST['message'] ?? ''));
$quantity = trim((string)($_POST['quantity'] ?? ''));
$type = (string)($_POST['type'] ?? 'contact');
if (!in_array($type, ['general','quote','oem','contact'], true)) $type = 'contact';
$redirect = trim((string)($_POST['redirect'] ?? ''));

$errors = [];
if ($name === '') $errors[] = 'Name is required.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
if ($message === '' && $subject === '') $errors[] = 'Message is required.';

if ($errors) {
    flash('error', implode(' ', $errors));
    redirect($redirect ?: (base_url().'/contact.php?error=1'));
}

db_insert('INSERT INTO inquiries (type,name,email,phone,company,country,product_id,subject,message,quantity,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?, ?,?)',
    [$type,$name,$email,$phone,$company,$country,$product_id,$subject,$message,$quantity,'new',now_iso(),now_iso()]);
log_activity('create','inquiry',null,'New inquiry from '.$email);

$to = (string)setting('contact_email', '');
if ($to && filter_var($to, FILTER_VALIDATE_EMAIL)) {
    $body = "New inquiry on ".site_name()."\n\nName: $name\nEmail: $email\nPhone: $phone\nCompany: $company\nCountry: $country\nType: $type\nSubject: $subject\nQuantity: $quantity\n\nMessage:\n$message\n";
    @mail($to, '['.site_name().'] '.$subject, $body, "From: ".$to."\r\nReply-To: ".$email);
}

if ($redirect) redirect($redirect);
redirect(base_url().'/contact.php?sent=1');
