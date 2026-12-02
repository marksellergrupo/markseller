<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/contact.php';

// Recebe o formulário de contactos.html (por JavaScript ou, sem ele, por envio normal).
security_headers();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('contactos.html');
}

[$status, $message] = handle_contact($_POST, substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45));

if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => $status === 200, 'message' => $message], JSON_UNESCAPED_UNICODE);
    return;
}

$body = page_hero('Contactos', $status === 200 ? 'Mensagem <span class="accent">enviada</span>' : 'Mensagem <span class="accent">não enviada</span>', $message)
    . '<section class="sec"><div class="wrap center narrow"><div class="btn-row"><a class="btn primary" href="contactos.html">'
    . roll_label('Voltar aos contactos') . '<i aria-hidden="true">↗</i></a></div></div></section>';
render_layout('Contactos — Mark Seller', 'Contacte a Mark Seller.', $body, $status);
