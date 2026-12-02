<?php
declare(strict_types=1);

/**
 * Mensagens do formulário de contacto: validação, gravação e aviso por email.
 */

/** Limite de mensagens por IP em cada hora (anti-spam). */
const CONTACT_MAX_PER_HOUR = 5;

/** Cria a tabela em instalações feitas antes de o formulário existir. */
function ensure_contact_table(): void
{
    db()->exec('CREATE TABLE IF NOT EXISTS contact_messages (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT,
      name VARCHAR(120) NOT NULL,
      email VARCHAR(190) NOT NULL,
      phone VARCHAR(40) NOT NULL DEFAULT \'\',
      message TEXT NOT NULL,
      ip VARCHAR(45) NOT NULL DEFAULT \'\',
      notified TINYINT(1) NOT NULL DEFAULT 0,
      read_at DATETIME NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY idx_msg_ip (ip, created_at),
      KEY idx_msg_read (read_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
}

/** Lê e valida os campos enviados. Devolve [dados, erro]. */
function contact_input(array $post): array
{
    $field = static fn(string $k): string => is_string($post[$k] ?? null) ? trim($post[$k]) : '';
    $in = [
        'name' => preg_replace('/\s+/u', ' ', $field('nome')) ?? '',
        'email' => $field('email'),
        'phone' => preg_replace('/\s+/u', ' ', $field('telefone')) ?? '',
        'message' => str_replace("\r\n", "\n", $field('mensagem')),
    ];
    $error = '';
    if ($in['name'] === '' || mb_strlen($in['name']) > 120) {
        $error = 'Indique o seu nome.';
    } elseif (mb_strlen($in['email']) > 190 || !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Indique um email válido.';
    } elseif (mb_strlen($in['phone']) > 40 || !preg_match('/^[0-9+() .\/-]*$/', $in['phone'])) {
        $error = 'Indique um número de telefone válido.';
    } elseif ($in['message'] === '' || mb_strlen($in['message']) > 5000) {
        $error = 'Escreva a sua mensagem (até 5000 caracteres).';
    }
    return [$in, $error];
}

/** Envia o aviso por email, se "contact_to" estiver definido em config/config.php. */
function notify_contact(array $in): bool
{
    $to = (string) cfg('contact_to', '');
    $from = (string) cfg('mail_from', '');
    if ($to === '' || $from === '') {
        return false;
    }
    $body = "Nova mensagem do site\n\n"
        . 'Nome: ' . $in['name'] . "\n"
        . 'Email: ' . $in['email'] . "\n"
        . 'Telefone: ' . ($in['phone'] !== '' ? $in['phone'] : '—') . "\n\n"
        . $in['message'] . "\n";
    $headers = [
        'From' => $from,
        'Reply-To' => $in['email'], // já validado: não pode conter quebras de linha
        'MIME-Version' => '1.0',
        'Content-Type' => 'text/plain; charset=UTF-8',
        'Content-Transfer-Encoding' => '8bit',
    ];
    $subject = mb_encode_mimeheader('Contacto pelo site — ' . $in['name'], 'UTF-8', 'B', "\r\n");
    return @mail($to, $subject, $body, $headers);
}

/** Processa um pedido do formulário. Devolve [código HTTP, mensagem para o visitante]. */
function handle_contact(array $post, string $ip): array
{
    $ok = 'Obrigado! Recebemos o seu pedido e vamos responder em breve.';

    // Campo-armadilha invisível: só os robôs o preenchem.
    if (!empty($post['website'])) {
        return [200, $ok];
    }
    [$in, $error] = contact_input($post);
    if ($error !== '') {
        return [422, $error];
    }
    try {
        ensure_contact_table();
        $st = db()->prepare('SELECT COUNT(*) FROM contact_messages WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
        $st->execute([$ip]);
        if ((int) $st->fetchColumn() >= CONTACT_MAX_PER_HOUR) {
            return [429, 'Já recebemos várias mensagens suas. Tente mais tarde ou ligue-nos.'];
        }
        db()->prepare('INSERT INTO contact_messages (name, email, phone, message, ip) VALUES (?, ?, ?, ?, ?)')
            ->execute([$in['name'], $in['email'], $in['phone'], $in['message'], $ip]);
        $id = (int) db()->lastInsertId();
        if (notify_contact($in)) {
            db()->prepare('UPDATE contact_messages SET notified = 1 WHERE id = ?')->execute([$id]);
        }
    } catch (Throwable $e) {
        error_log('contacto: ' . $e->getMessage());
        // Sem base de dados, tenta pelo menos entregar por email.
        if (!notify_contact($in)) {
            return [503, 'Não foi possível enviar a mensagem. Escreva-nos para geral@marksellerangola.com ou ligue (+244) 923 859 536.'];
        }
    }
    return [200, $ok];
}
