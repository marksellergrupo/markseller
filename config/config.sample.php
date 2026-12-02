<?php
// Copie este ficheiro para config/config.php e preencha os dados.
// config/config.php NÃO vai para o git (contém palavras-passe).
return [
    'db_host' => 'localhost',
    'db_port' => 3306, // no XAMPP desta máquina é 3900 (ver my.ini)
    'db_name' => 'markseller',
    'db_user' => 'root',
    'db_pass' => '',
    // Chave pedida em admin/setup.php para criar o primeiro administrador.
    // Escolha um valor longo e aleatório.
    'setup_key' => 'MUDE-ESTA-CHAVE',
    // Formulário de contacto: as mensagens ficam sempre no painel (Mensagens).
    // Para receber também por email, preencha os dois campos. "mail_from" deve ser
    // uma caixa do próprio domínio, criada no alojamento. Vazio = não envia email.
    'contact_to' => '',
    'mail_from' => '',
    // Fuso horário usado nas datas de publicação.
    'timezone' => 'Africa/Luanda',
];
