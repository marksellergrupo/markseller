# Site Mark Seller

Site institucional estático (HTML/CSS/JS) + blog com painel de administração em **PHP 8 + MySQL**.

## Pôr o blog a funcionar (XAMPP)

1. Copie a pasta do projecto para `C:\xampp\htdocs\markseller` (ou aponte um virtual host para ela).
2. No XAMPP, inicie **Apache** e **MySQL**.
3. Confirme os dados em `config/config.php` (criado a partir de `config/config.sample.php`; não vai para o git).
   Em produção, use uma base de dados e um utilizador próprios, com palavra-passe forte.
4. Abra `http://localhost/markseller/admin/setup.php`, introduza a `setup_key` do `config/config.php` e crie o administrador.
   Isto cria a base de dados, as tabelas (`database/schema.sql`) e, opcionalmente, importa 4 artigos de exemplo.
5. Entre em `http://localhost/markseller/admin/` e escreva artigos.

## Publicar no servidor

Requisitos: PHP 8.1 ou superior (extensões `pdo_mysql`, `mbstring`, `fileinfo`), MySQL/MariaDB e Apache.

1. No painel do alojamento, crie uma base de dados e um utilizador com palavra-passe forte.
2. Envie os ficheiros do site. **Não envie** `.git/`, `_originais/`, `tools/` nem o seu `config/config.php` local.
   Envie os `.htaccess` (são ficheiros ocultos).
3. No servidor, crie `config/config.php` a partir de `config/config.sample.php`: dados da base de dados,
   uma `setup_key` nova, longa e aleatória, `contact_to` e `mail_from`.
4. Active o HTTPS (certificado SSL) antes de iniciar sessão no painel.
5. Abra `https://o-seu-dominio/admin/setup.php` e crie o administrador.
6. Confirme que `uploads/blog/` permite escrita.
7. Teste: envie uma mensagem em Contactos, veja-a em `/admin/` → Mensagens e confirme a chegada do email.
8. Confirme que `/config/config.php`, `/.git/config` e `/database/schema.sql` **não** abrem no browser.

Para levar os artigos e mensagens locais, exporte a base de dados no phpMyAdmin e importe-a no servidor
(nesse caso o passo 5 não é necessário: a conta é a mesma).

## Estrutura

| Caminho | Função |
|---|---|
| `blog.php`, `artigo.php` | Páginas públicas do blog (lêem da base de dados) |
| `api/posts.php` | Últimos artigos em JSON (usado na página inicial) |
| `admin/` | Painel: entrar, lista, editor, conta |
| `includes/` | Arranque, markdown, layout partilhado |
| `database/` | `schema.sql` e artigos de exemplo |
| `uploads/blog/` | Imagens enviadas pelo admin (não vai para o git) |
| `tools/` | Scripts Python para o HTML estático |

## Alterar o menu ou o rodapé

O cabeçalho e o rodapé das páginas PHP vêm de `includes/layout-*.html`, gerados a partir de `tools/template.py`:

```
python tools/export_layout.py
```

## Segurança (resumo)

- Palavras-passe com `password_hash`, sessão com cookie `HttpOnly`/`SameSite`, CSRF em todos os formulários,
  limite de tentativas de login, consultas preparadas (PDO) e conteúdo escapado.
- Envio de imagens: valida tipo real e tamanho; nomes aleatórios; `uploads/blog/.htaccess` impede executar scripts.
- `config/`, `includes/` e `database/` estão protegidos por `.htaccess` (Apache). Em Nginx, bloqueie estas pastas na configuração.
- Depois da instalação, `admin/setup.php` deixa de funcionar (só corre se não existir nenhum administrador).
