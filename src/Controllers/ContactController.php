<?php

namespace App\Controllers;

use PDOException;
use RuntimeException;

class ContactController
{
    public function index(): void
    {
        $contactNotice = $_SESSION['contact_form_notice'] ?? null;
        $contactFormValues = $_SESSION['contact_form_values'] ?? [];
        unset($_SESSION['contact_form_notice'], $_SESSION['contact_form_values']);

        view('contact', [
            'pageTitle' => 'Contact Us',
            'contactNotice' => $contactNotice,
            'contactFormValues' => $contactFormValues,
        ]);
    }

    public function submit(): void
    {
        $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

        $respond = function (bool $success, string $message, int $statusCode = 200) use ($isAjax): void {
            if ($isAjax) {
                http_response_code($statusCode);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => $success, 'message' => $message]);
                exit;
            }

            $_SESSION['contact_form_notice'] = ['success' => $success, 'message' => $message];
            $_SESSION['contact_form_values'] = [
                'name' => trim($_POST['name'] ?? ''),
                'email' => trim($_POST['email'] ?? ''),
                'phone' => trim($_POST['phone'] ?? ''),
                'subject' => trim($_POST['subject'] ?? ''),
                'message' => trim($_POST['message'] ?? ''),
            ];
            header('Location: contact.php#contact-form');
            exit;
        };

        // CSRF verification
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
            $respond(false, 'Your session expired. Please reload the page and try again.', 403);
        }

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        $errors = [];
        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Enter your name (up to 100 characters).';
        }
        if ($email === '' || mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        }
        if (mb_strlen($phone) > 20) {
            $errors[] = 'Contact number must be 20 characters or fewer.';
        }
        if (mb_strlen($subject) > 200) {
            $errors[] = 'Subject must be 200 characters or fewer.';
        }
        if ($message === '') {
            $errors[] = 'Enter a message.';
        }

        if (!empty($errors)) {
            $respond(false, implode(' ', $errors), 422);
        }

        try {
            $statement = getDB()->prepare(
                'INSERT INTO leads (id, name, email, phone, subject, message, status, created_at, updated_at)
                 VALUES (:id, :name, :email, :phone, :subject, :message, \'new\', UTC_TIMESTAMP(), UTC_TIMESTAMP())'
            );
            $statement->execute([
                'id' => newAdminId(),
                'name' => $name,
                'email' => $email,
                'phone' => $phone === '' ? null : $phone,
                'subject' => $subject === '' ? null : $subject,
                'message' => $message,
            ]);
        } catch (PDOException|RuntimeException $e) {
            error_log('Contact form error saving lead: ' . $e->getMessage());
            $respond(false, 'We could not save your message right now. Please try again later.', 503);
        }

        $respond(true, 'Thank you. Your message has been sent successfully.');
    }
}
