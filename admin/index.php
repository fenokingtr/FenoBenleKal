<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';

require_admin('../');

$adminId = (int)$_SESSION['user_id'];
$tab = ($_GET['tab'] ?? 'users') === 'messages' ? 'messages' : 'users';
$search = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));

function admin_url(string $tab, string $search = '', int $page = 1): string
{
    $params = ['tab' => $tab];
    if ($search !== '') {
        $params['q'] = $search;
    }
    if ($page > 1) {
        $params['page'] = $page;
    }
    return 'index.php?' . http_build_query($params);
}

// POST İşlemleri (PRG + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $returnTab = ($_POST['return_tab'] ?? 'users') === 'messages' ? 'messages' : 'users';
    $returnSearch = trim((string)($_POST['return_q'] ?? ''));
    $returnPage = max(1, (int)($_POST['return_page'] ?? 1));

    if (!verify_csrf()) {
        set_flash('error', 'Güvenlik doğrulaması başarısız. Lütfen tekrar deneyin.');
        redirect(admin_url($returnTab, $returnSearch, $returnPage));
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'add_user') {
        $name = trim((string)($_POST['name'] ?? ''));
        $surname = trim((string)($_POST['surname'] ?? ''));
        $loginCode = trim((string)($_POST['login_code'] ?? ''));

        if ($loginCode === '') {
            $loginCode = generate_login_code();
        }

        if ($name === '' || $surname === '') {
            set_flash('error', 'Ad ve soyad alanları zorunludur.');
            redirect(admin_url('users', $returnSearch, $returnPage));
        }

        if (mb_strlen($name, 'UTF-8') > 100 || mb_strlen($surname, 'UTF-8') > 100 || mb_strlen($loginCode, 'UTF-8') > 64) {
            set_flash('error', 'Girilen bilgiler izin verilen karakter sınırını aşıyor.');
            redirect(admin_url('users', $returnSearch, $returnPage));
        }

        $dupStmt = $db->prepare('SELECT id FROM users WHERE login_code = ? LIMIT 1');
        $dupStmt->execute([$loginCode]);
        if ($dupStmt->fetch()) {
            set_flash('error', 'Bu giriş kodu başka bir kullanıcıda zaten tanımlı.');
            redirect(admin_url('users', $returnSearch, $returnPage));
        }

        $insertStmt = $db->prepare('INSERT INTO users (name, surname, login_code, is_admin) VALUES (?, ?, ?, 0)');
        $insertStmt->execute([$name, $surname, $loginCode]);
        set_flash('success', format_full_name($name, $surname) . ' eklendi (Kod: ' . $loginCode . ').');
        redirect(admin_url('users'));
    }

    if ($action === 'edit_user') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $surname = trim((string)($_POST['surname'] ?? ''));
        $loginCode = trim((string)($_POST['login_code'] ?? ''));

        if ($userId <= 0 || $name === '' || $surname === '' || $loginCode === '') {
            set_flash('error', 'Tüm alanları eksiksiz doldurun.');
            redirect(admin_url('users', $returnSearch, $returnPage));
        }

        $dupStmt = $db->prepare('SELECT id FROM users WHERE login_code = ? AND id != ? LIMIT 1');
        $dupStmt->execute([$loginCode, $userId]);
        if ($dupStmt->fetch()) {
            set_flash('error', 'Bu giriş kodu başka bir kullanıcı tarafından kullanılıyor.');
            redirect(admin_url('users', $returnSearch, $returnPage));
        }

        $updateStmt = $db->prepare('UPDATE users SET name = ?, surname = ?, login_code = ? WHERE id = ? AND is_admin = 0');
        $updateStmt->execute([$name, $surname, $loginCode, $userId]);
        set_flash('success', 'Kullanıcı bilgileri güncellendi.');
        redirect(admin_url('users', $returnSearch, $returnPage));
    }

    if ($action === 'delete_user') {
        $userId = (int)($_POST['user_id'] ?? 0);
        if ($userId > 0) {
            $delStmt = $db->prepare('DELETE FROM users WHERE id = ? AND is_admin = 0');
            $delStmt->execute([$userId]);
            set_flash('info', 'Kullanıcı ve ilişkili mesajları silindi.');
        }
        redirect(admin_url('users', $returnSearch, $returnPage));
    }

    if ($action === 'delete_message') {
        $messageId = (int)($_POST['message_id'] ?? 0);
        if ($messageId > 0) {
            $delStmt = $db->prepare('DELETE FROM messages WHERE id = ?');
            $delStmt->execute([$messageId]);
            set_flash('info', 'Mesaj veritabanından kalıcı olarak silindi.');
        }
        redirect(admin_url('messages', $returnSearch, $returnPage));
    }

    if ($action === 'change_admin_code') {
        $currentCode = trim((string)($_POST['current_code'] ?? ''));
        $newCode = trim((string)($_POST['new_code'] ?? ''));

        if ($currentCode === '' || mb_strlen($newCode, 'UTF-8') < 6 || mb_strlen($newCode, 'UTF-8') > 64) {
            set_flash('error', 'Yeni yönetici kodu en az 6, en fazla 64 karakter olmalıdır.');
            redirect(admin_url($returnTab, $returnSearch, $returnPage));
        }

        $adminStmt = $db->prepare('SELECT login_code FROM users WHERE id = ? AND is_admin = 1 LIMIT 1');
        $adminStmt->execute([$adminId]);
        $adminRow = $adminStmt->fetch();

        if (!$adminRow || !hash_equals((string)$adminRow['login_code'], $currentCode)) {
            set_flash('error', 'Mevcut yönetici kodu hatalı.');
            redirect(admin_url($returnTab, $returnSearch, $returnPage));
        }

        $dupStmt = $db->prepare('SELECT id FROM users WHERE login_code = ? AND id != ? LIMIT 1');
        $dupStmt->execute([$newCode, $adminId]);
        if ($dupStmt->fetch()) {
            set_flash('error', 'Bu kod başka bir hesap tarafından kullanılıyor.');
            redirect(admin_url($returnTab, $returnSearch, $returnPage));
        }

        $updStmt = $db->prepare('UPDATE users SET login_code = ? WHERE id = ? AND is_admin = 1');
        $updStmt->execute([$newCode, $adminId]);
        set_flash('success', 'Yönetici giriş kodu güncellendi.');
        redirect(admin_url($returnTab, $returnSearch, $returnPage));
    }

    redirect(admin_url($returnTab, $returnSearch, $returnPage));
}

// Özet istatistikler
$totalUsersCount = (int)$db->query('SELECT COUNT(*) FROM users WHERE is_admin = 0')->fetchColumn();
$totalMessagesCount = (int)$db->query('SELECT COUNT(*) FROM messages')->fetchColumn();
$last24hMessagesCount = (int)$db->query('SELECT COUNT(*) FROM messages WHERE created_at >= (CURRENT_TIMESTAMP - INTERVAL 1 DAY)')->fetchColumn();

// Aktif sekmeye göre veri çek
$rows = [];
$filteredTotal = 0;
$perPage = $tab === 'users' ? 10 : 15;
$totalPages = 1;

if ($tab === 'users') {
    $where = 'WHERE u.is_admin = 0';
    $params = [];
    if ($search !== '') {
        $where .= " AND (u.name LIKE ? OR u.surname LIKE ? OR CONCAT(u.name, ' ', u.surname) LIKE ? OR u.login_code LIKE ?)";
        $like = '%' . $search . '%';
        $params = [$like, $like, $like, $like];
    }

    $countStmt = $db->prepare("SELECT COUNT(*) FROM users u {$where}");
    $countStmt->execute($params);
    $filteredTotal = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($filteredTotal / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $sql = "
        SELECT u.id, u.name, u.surname, u.login_code, u.created_at,
               (SELECT COUNT(*) FROM messages m WHERE m.sender_id = u.id) AS sent_total,
               (SELECT COUNT(*) FROM messages m WHERE m.receiver_id = u.id) AS received_total
        FROM users u
        {$where}
        ORDER BY u.created_at DESC, u.id DESC
        LIMIT {$perPage} OFFSET {$offset}
    ";
    $listStmt = $db->prepare($sql);
    $listStmt->execute($params);
    $rows = $listStmt->fetchAll();
} else {
    $where = '';
    $params = [];
    if ($search !== '') {
        $where = "
            WHERE (
                s.name LIKE ? OR s.surname LIKE ? OR CONCAT(s.name, ' ', s.surname) LIKE ?
                OR r.name LIKE ? OR r.surname LIKE ? OR CONCAT(r.name, ' ', r.surname) LIKE ?
                OR m.message LIKE ?
            )
        ";
        $like = '%' . $search . '%';
        $params = [$like, $like, $like, $like, $like, $like, $like];
    }

    $countSql = "
        SELECT COUNT(*)
        FROM messages m
        JOIN users s ON m.sender_id = s.id
        JOIN users r ON m.receiver_id = r.id
        {$where}
    ";
    $countStmt = $db->prepare($countSql);
    $countStmt->execute($params);
    $filteredTotal = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($filteredTotal / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $sql = "
        SELECT m.id, m.message, m.is_read, m.deleted_by_sender, m.deleted_by_receiver, m.created_at,
               s.name AS sender_name, s.surname AS sender_surname,
               r.name AS receiver_name, r.surname AS receiver_surname
        FROM messages m
        JOIN users s ON m.sender_id = s.id
        JOIN users r ON m.receiver_id = r.id
        {$where}
        ORDER BY m.created_at DESC, m.id DESC
        LIMIT {$perPage} OFFSET {$offset}
    ";
    $listStmt = $db->prepare($sql);
    $listStmt->execute($params);
    $rows = $listStmt->fetchAll();
}

$suggestedCode = generate_login_code();

render_head('Yönetim Paneli', '../');
render_flashes();
?>

<header class="topbar">
    <div class="topbar-left">
        <a href="index.php" class="topbar-brand">
            <span class="topbar-brand-dot" aria-hidden="true"></span>
            <span><?= e(APP_NAME) ?></span>
        </a>
        <span class="badge badge-accent">Yönetici</span>
    </div>

    <div class="topbar-right">
        <button type="button" class="btn btn-secondary btn-sm" data-modal-open="adminCodeModal">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
            <span>Yönetici Kodu</span>
        </button>

        <form method="POST" action="../logout.php">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-ghost btn-sm">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                <span>Çıkış</span>
            </button>
        </form>
    </div>
</header>

<main class="admin-container">
    <section class="stats-grid" aria-label="Özet istatistikler">
        <div class="stat-card">
            <div class="stat-label">Toplam Kullanıcı</div>
            <div class="stat-value"><?= $totalUsersCount ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Toplam Mesaj</div>
            <div class="stat-value"><?= $totalMessagesCount ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Son 24 Saat</div>
            <div class="stat-value"><?= $last24hMessagesCount ?></div>
        </div>
    </section>

    <div class="tabs-bar">
        <nav class="tabs" aria-label="Yönetim sekmeleri">
            <a href="<?= e(admin_url('users')) ?>" class="tab-link <?= $tab === 'users' ? 'active' : '' ?>">
                <span>Kullanıcılar</span>
                <span class="tab-count"><?= $totalUsersCount ?></span>
            </a>
            <a href="<?= e(admin_url('messages')) ?>" class="tab-link <?= $tab === 'messages' ? 'active' : '' ?>">
                <span>Mesajlar</span>
                <span class="tab-count"><?= $totalMessagesCount ?></span>
            </a>
        </nav>

        <?php if ($tab === 'users'): ?>
            <button type="button" class="btn btn-primary btn-sm" data-modal-open="addUserModal">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>Yeni Kullanıcı</span>
            </button>
        <?php endif; ?>
    </div>

    <div class="toolbar">
        <form method="GET" action="index.php" class="search-form">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <input
                type="search"
                name="q"
                class="input"
                value="<?= e($search) ?>"
                placeholder="<?= $tab === 'users' ? 'Ad, soyad veya giriş kodu ara...' : 'Gönderen, alıcı veya mesaj içeriği ara...' ?>"
            >
            <button type="submit" class="btn btn-secondary">Ara</button>
            <?php if ($search !== ''): ?>
                <a href="<?= e(admin_url($tab)) ?>" class="btn btn-ghost">Temizle</a>
            <?php endif; ?>
        </form>
    </div>

    <section class="panel-card">
        <div class="table-wrap">
            <?php if ($tab === 'users'): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kullanıcı</th>
                            <th>Giriş Kodu</th>
                            <th>Mesajlar</th>
                            <th>Kayıt Tarihi</th>
                            <th style="text-align:right;">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="5" class="table-empty">
                                    <?= $search !== '' ? 'Aramanızla eşleşen kullanıcı bulunamadı.' : 'Henüz kullanıcı eklenmemiş.' ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $user):
                                $fullName = format_full_name($user['name'], $user['surname']);
                            ?>
                                <tr>
                                    <td>
                                        <div class="table-user">
                                            <span class="avatar avatar-sm"><?= e(name_initials($user['name'], $user['surname'])) ?></span>
                                            <span><?= e($fullName) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <button
                                            type="button"
                                            class="code-chip"
                                            data-copy-text="<?= e($user['login_code']) ?>"
                                            title="Kopyalamak için tıklayın"
                                        >
                                            <span><?= e($user['login_code']) ?></span>
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                            </svg>
                                        </button>
                                    </td>
                                    <td>
                                        <span class="badge" title="Gönderilen / Alınan">
                                            <?= (int)$user['sent_total'] ?> gönderdi · <?= (int)$user['received_total'] ?> aldı
                                        </span>
                                    </td>
                                    <td class="message-time"><?= e(format_timestamp($user['created_at'])) ?></td>
                                    <td>
                                        <div class="table-actions">
                                            <button
                                                type="button"
                                                class="btn btn-secondary btn-sm"
                                                data-modal-open="editUserModal"
                                                data-user-id="<?= (int)$user['id'] ?>"
                                                data-user-name="<?= e($user['name']) ?>"
                                                data-user-surname="<?= e($user['surname']) ?>"
                                                data-user-code="<?= e($user['login_code']) ?>"
                                            >Düzenle</button>

                                            <form method="POST" data-confirm="<?= e($fullName) ?> kullanıcısını ve tüm mesajlarını kalıcı olarak silmek istiyor musunuz?">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_user">
                                                <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">
                                                <input type="hidden" name="return_tab" value="users">
                                                <input type="hidden" name="return_q" value="<?= e($search) ?>">
                                                <input type="hidden" name="return_page" value="<?= $page ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Sil</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Gönderen → Alıcı</th>
                            <th>Mesaj</th>
                            <th>Tarih</th>
                            <th style="text-align:right;">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="4" class="table-empty">
                                    <?= $search !== '' ? 'Aramanızla eşleşen mesaj bulunamadı.' : 'Henüz gönderilmiş mesaj yok.' ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $msg):
                                $senderName = format_full_name($msg['sender_name'], $msg['sender_surname']);
                                $receiverName = format_full_name($msg['receiver_name'], $msg['receiver_surname']);
                            ?>
                                <tr>
                                    <td>
                                        <div class="table-route">
                                            <span><?= e($senderName) ?></span>
                                            <span class="table-route-arrow" aria-hidden="true">→</span>
                                            <span><?= e($receiverName) ?></span>
                                        </div>
                                        <div class="table-flags">
                                            <?php if ((int)$msg['is_read'] === 1): ?>
                                                <span class="badge badge-success">Okundu</span>
                                            <?php else: ?>
                                                <span class="badge">Okunmadı</span>
                                            <?php endif; ?>
                                            <?php if ((int)$msg['deleted_by_sender'] === 1): ?>
                                                <span class="badge badge-warning">Gönderen gizledi</span>
                                            <?php endif; ?>
                                            <?php if ((int)$msg['deleted_by_receiver'] === 1): ?>
                                                <span class="badge badge-warning">Alıcı gizledi</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="table-message-text"><?= e($msg['message']) ?></div>
                                    </td>
                                    <td class="message-time" style="white-space:nowrap;"><?= e(format_timestamp($msg['created_at'])) ?></td>
                                    <td>
                                        <div class="table-actions">
                                            <form method="POST" data-confirm="Bu mesajı veritabanından kalıcı olarak silmek istiyor musunuz?">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_message">
                                                <input type="hidden" name="message_id" value="<?= (int)$msg['id'] ?>">
                                                <input type="hidden" name="return_tab" value="messages">
                                                <input type="hidden" name="return_q" value="<?= e($search) ?>">
                                                <input type="hidden" name="return_page" value="<?= $page ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Kalıcı Sil</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <span>Toplam <?= $filteredTotal ?> kayıt · Sayfa <?= $page ?> / <?= $totalPages ?></span>
                <div class="pagination-links">
                    <a class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>" href="<?= e(admin_url($tab, $search, max(1, $page - 1))) ?>">Önceki</a>
                    <?php
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    for ($i = $start; $i <= $end; $i++):
                    ?>
                        <a class="page-btn <?= $i === $page ? 'active' : '' ?>" href="<?= e(admin_url($tab, $search, $i)) ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <a class="page-btn <?= $page >= $totalPages ? 'disabled' : '' ?>" href="<?= e(admin_url($tab, $search, min($totalPages, $page + 1))) ?>">Sonraki</a>
                </div>
            </div>
        <?php endif; ?>
    </section>
</main>

<!-- Yeni Kullanıcı Modalı -->
<div class="modal-backdrop" id="addUserModal" role="dialog" aria-modal="true" aria-labelledby="addUserTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title" id="addUserTitle">Yeni Kullanıcı Ekle</h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Kapat">&times;</button>
        </div>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_user">
            <input type="hidden" name="return_tab" value="users">
            <div class="modal-body">
                <div class="field">
                    <label class="field-label" for="addName">Ad</label>
                    <input type="text" id="addName" name="name" class="input" required maxlength="100">
                </div>
                <div class="field">
                    <label class="field-label" for="addSurname">Soyad</label>
                    <input type="text" id="addSurname" name="surname" class="input" required maxlength="100">
                </div>
                <div class="field">
                    <label class="field-label" for="addCode">Giriş Kodu</label>
                    <div class="input-group">
                        <input type="text" id="addCode" name="login_code" class="input input-mono" value="<?= e($suggestedCode) ?>" required maxlength="64">
                        <button type="button" class="btn btn-secondary" data-generate-code="addCode">Üret</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-modal-close>İptal</button>
                <button type="submit" class="btn btn-primary">Kullanıcıyı Ekle</button>
            </div>
        </form>
    </div>
</div>

<!-- Kullanıcı Düzenle Modalı -->
<div class="modal-backdrop" id="editUserModal" role="dialog" aria-modal="true" aria-labelledby="editUserTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title" id="editUserTitle">Kullanıcıyı Düzenle</h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Kapat">&times;</button>
        </div>
        <form method="POST" id="editUserForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="edit_user">
            <input type="hidden" name="user_id" value="">
            <input type="hidden" name="return_tab" value="users">
            <input type="hidden" name="return_q" value="<?= e($search) ?>">
            <input type="hidden" name="return_page" value="<?= $page ?>">
            <div class="modal-body">
                <div class="field">
                    <label class="field-label" for="editName">Ad</label>
                    <input type="text" id="editName" name="name" class="input" required maxlength="100">
                </div>
                <div class="field">
                    <label class="field-label" for="editSurname">Soyad</label>
                    <input type="text" id="editSurname" name="surname" class="input" required maxlength="100">
                </div>
                <div class="field">
                    <label class="field-label" for="editCode">Giriş Kodu</label>
                    <div class="input-group">
                        <input type="text" id="editCode" name="login_code" class="input input-mono" required maxlength="64">
                        <button type="button" class="btn btn-secondary" data-generate-code="editCode">Üret</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-modal-close>İptal</button>
                <button type="submit" class="btn btn-primary">Değişiklikleri Kaydet</button>
            </div>
        </form>
    </div>
</div>

<!-- Yönetici Kodu Değiştir Modalı -->
<div class="modal-backdrop" id="adminCodeModal" role="dialog" aria-modal="true" aria-labelledby="adminCodeTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title" id="adminCodeTitle">Yönetici Giriş Kodunu Değiştir</h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Kapat">&times;</button>
        </div>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_admin_code">
            <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
            <input type="hidden" name="return_q" value="<?= e($search) ?>">
            <input type="hidden" name="return_page" value="<?= $page ?>">
            <div class="modal-body">
                <div class="field">
                    <label class="field-label" for="currentAdminCode">Mevcut Kod</label>
                    <input type="password" id="currentAdminCode" name="current_code" class="input input-mono" required maxlength="64">
                </div>
                <div class="field">
                    <label class="field-label" for="newAdminCode">Yeni Kod (en az 6 karakter)</label>
                    <div class="input-group">
                        <input type="text" id="newAdminCode" name="new_code" class="input input-mono" required minlength="6" maxlength="64">
                        <button type="button" class="btn btn-secondary" data-generate-code="newAdminCode">Üret</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-modal-close>İptal</button>
                <button type="submit" class="btn btn-primary">Kodu Güncelle</button>
            </div>
        </form>
    </div>
</div>

<?php
render_footer('../');