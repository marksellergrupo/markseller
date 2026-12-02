<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/contact.php';
require __DIR__ . '/_layout.php';

$user = require_login();
ensure_contact_table();

$per = 20;
$page = max(1, (int) ($_GET['p'] ?? 1));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $act = (string) ($_POST['action'] ?? '');
    if ($act === 'delete') {
        db()->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
        flash('Mensagem eliminada.');
    } elseif ($act === 'toggle') {
        db()->prepare('UPDATE contact_messages SET read_at = IF(read_at IS NULL, NOW(), NULL) WHERE id = ?')->execute([$id]);
    }
    redirect('mensagens.php' . ($page > 1 ? '?p=' . $page : ''));
}

$total = (int) db()->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();
$unread = (int) db()->query('SELECT COUNT(*) FROM contact_messages WHERE read_at IS NULL')->fetchColumn();
$pages = max(1, (int) ceil($total / $per));
$page = min($page, $pages);
$rows = db()->query("SELECT * FROM contact_messages ORDER BY created_at DESC, id DESC LIMIT $per OFFSET " . (($page - 1) * $per))->fetchAll();

admin_header('Mensagens', $user, 'mensagens.php');
?>
<div class="head">
  <div><h1>Mensagens</h1><p class="muted">Pedidos enviados pelo formulário de contacto. <?= $unread ?> por ler, <?= $total ?> no total.</p></div>
</div>

<?php if (!$rows): ?>
  <div class="empty"><p>Ainda não há mensagens.</p></div>
<?php else: ?>
<div class="table">
  <?php foreach ($rows as $r): ?>
  <article class="msg<?= $r['read_at'] ? '' : ' new' ?>">
    <div class="msg-head">
      <strong><?= e($r['name']) ?></strong>
      <div class="meta"><?php if (!$r['read_at']): ?><span class="badge sched">Nova</span><?php endif; ?>
        <span><?= e(data_pt($r['created_at'])) ?>, <?= e(date('H:i', strtotime((string) $r['created_at']))) ?></span>
        <a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a>
        <?php if ($r['phone'] !== ''): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $r['phone'])) ?>"><?= e($r['phone']) ?></a><?php endif; ?>
      </div>
    </div>
    <p class="msg-body"><?= nl2br(e($r['message'])) ?></p>
    <div class="actions">
      <a class="mini" href="mailto:<?= e($r['email']) ?>?subject=<?= e(rawurlencode('Mark Seller — resposta ao seu pedido')) ?>">Responder</a>
      <form method="post" action="mensagens.php?p=<?= $page ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
        <button class="mini" name="action" value="toggle" type="submit"><?= $r['read_at'] ? 'Marcar como nova' : 'Marcar como lida' ?></button>
        <button class="mini danger" name="action" value="delete" type="submit" data-confirm="Eliminar esta mensagem? Esta acção não pode ser desfeita.">Eliminar</button>
      </form>
    </div>
  </article>
  <?php endforeach; ?>
</div>

<?php if ($pages > 1): ?>
<nav class="pager" aria-label="Páginas">
  <?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="mensagens.php?p=<?= $i ?>"><?= $i ?></a><?php endfor; ?>
</nav>
<?php endif; endif; ?>
<?php admin_footer();
