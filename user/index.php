<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';

require_user('../');

$currentUserId = (int)$_SESSION['user_id'];

// Oturumdaki kullanıcının hâlâ aktif olduğunu doğrula
$meStmt = $db->prepare('SELECT id, name, surname FROM users WHERE id = ? AND is_admin = 0 LIMIT 1');
$meStmt->execute([$currentUserId]);
$currentUser = $meStmt->fetch();
if (!$currentUser) {
    session_destroy();
    redirect('../index.php');
}

// POST İşlemleri (PRG + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Güvenlik doğrulaması başarısız. Lütfen tekrar deneyin.');
        redirect('index.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'send_message') {
        $receiverId = (int)($_POST['receiver_id'] ?? 0);
        $message = trim((string)($_POST['message'] ?? ''));

        if ($receiverId <= 0 || $receiverId === $currentUserId) {
            set_flash('error', 'Geçersiz alıcı seçimi.');
            redirect('index.php');
        }

        $checkStmt = $db->prepare('SELECT id FROM users WHERE id = ? AND is_admin = 0 LIMIT 1');
        $checkStmt->execute([$receiverId]);
        if (!$checkStmt->fetch()) {
            set_flash('error', 'Alıcı bulunamadı.');
            redirect('index.php');
        }

        if ($message === '') {
            set_flash('error', 'Mesaj içeriği boş olamaz.');
            redirect('index.php?to=' . $receiverId);
        }

        if (mb_strlen($message, 'UTF-8') > APP_MAX_MESSAGE_LENGTH) {
            set_flash('error', sprintf('Mesaj en fazla %d karakter olabilir.', APP_MAX_MESSAGE_LENGTH));
            redirect('index.php?to=' . $receiverId);
        }

        $insertStmt = $db->prepare('INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)');
        $insertStmt->execute([$currentUserId, $receiverId, $message]);

        set_flash('success', 'Gizli mesajınız başarıyla gönderildi.');
        redirect('index.php?to=' . $receiverId);
    }

    if ($action === 'delete_received') {
        $messageId = (int)($_POST['message_id'] ?? 0);
        if ($messageId > 0) {
            $stmt = $db->prepare('UPDATE messages SET deleted_by_receiver = 1 WHERE id = ? AND receiver_id = ?');
            $stmt->execute([$messageId, $currentUserId]);
            set_flash('info', 'Mesaj gelen kutunuzdan kaldırıldı.');
        }
        redirect('index.php');
    }

    if ($action === 'delete_sent') {
        $messageId = (int)($_POST['message_id'] ?? 0);
        $toId = (int)($_POST['to'] ?? 0);
        if ($messageId > 0) {
            $stmt = $db->prepare('UPDATE messages SET deleted_by_sender = 1 WHERE id = ? AND sender_id = ?');
            $stmt->execute([$messageId, $currentUserId]);
            set_flash('info', 'Gönderilen mesaj listenizden kaldırıldı.');
        }
        redirect($toId > 0 ? 'index.php?to=' . $toId : 'index.php');
    }

    redirect('index.php');
}

// Kişi listesi (kendisi ve adminler hariç) + her kişiye gönderilmiş mesaj sayısı
$peopleStmt = $db->prepare('
    SELECT u.id, u.name, u.surname,
           COUNT(m.id) AS sent_count
    FROM users u
    LEFT JOIN messages m
        ON m.receiver_id = u.id
       AND m.sender_id = ?
       AND m.deleted_by_sender = 0
    WHERE u.id != ? AND u.is_admin = 0
    GROUP BY u.id, u.name, u.surname
    ORDER BY u.name ASC, u.surname ASC
');
$peopleStmt->execute([$currentUserId, $currentUserId]);
$people = $peopleStmt->fetchAll();

// Seçili kişi kontrolü
$selectedUserId = isset($_GET['to']) ? (int)$_GET['to'] : 0;
$selectedUser = null;

if ($selectedUserId > 0) {
    foreach ($people as $person) {
        if ((int)$person['id'] === $selectedUserId) {
            $selectedUser = $person;
            break;
        }
    }
    if ($selectedUser === null) {
        redirect('index.php');
    }
}

// Okunmamış mesaj sayısı
$unreadStmt = $db->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0 AND deleted_by_receiver = 0');
$unreadStmt->execute([$currentUserId]);
$unreadCount = (int)$unreadStmt->fetchColumn();

$inboxMessages = [];
$sentMessages = [];

if ($selectedUser === null) {
    // Gelen kutusu: gönderen bilgisi hiç sorgulanmaz, tamamen anonim
    $inboxStmt = $db->prepare('
        SELECT id, message, is_read, created_at
        FROM messages
        WHERE receiver_id = ? AND deleted_by_receiver = 0
        ORDER BY created_at DESC
    ');
    $inboxStmt->execute([$currentUserId]);
    $inboxMessages = $inboxStmt->fetchAll();

    if ($unreadCount > 0) {
        $markStmt = $db->prepare('UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND is_read = 0 AND deleted_by_receiver = 0');
        $markStmt->execute([$currentUserId]);
    }
} else {
    // Seçili kişiye sadece benim gönderdiğim mesajlar
    $sentStmt = $db->prepare('
        SELECT id, message, created_at
        FROM messages
        WHERE sender_id = ? AND receiver_id = ? AND deleted_by_sender = 0
        ORDER BY created_at DESC
    ');
    $sentStmt->execute([$currentUserId, $selectedUserId]);
    $sentMessages = $sentStmt->fetchAll();
}

$pageTitle = $selectedUser
    ? format_full_name($selectedUser['name'], $selectedUser['surname'])
    : 'Gelen Kutusu';

render_head($pageTitle, '../');
render_flashes();
?>

<header class="topbar">
    <div class="topbar-left">
        <button type="button" class="btn btn-ghost btn-icon mobile-menu-btn" data-sidebar-toggle aria-label="Menüyü aç">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>
        <a href="index.php" class="topbar-brand">
            <span class="topbar-brand-dot" aria-hidden="true"></span>
            <span><?= e(APP_NAME) ?></span>
        </a>
    </div>

    <div class="topbar-right">
        <span class="topbar-user"><?= e(format_full_name($currentUser['name'], $currentUser['surname'])) ?></span>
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

<div class="sidebar-overlay" data-sidebar-overlay></div>

<div class="workspace">
    <aside class="sidebar" data-sidebar>
        <div class="sidebar-section">
            <a href="index.php" class="sidebar-nav-item <?= $selectedUser === null ? 'active' : '' ?>">
                <span class="sidebar-nav-main">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline>
                        <path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path>
                    </svg>
                    <span>Gelen Kutusu</span>
                </span>
                <?php if ($unreadCount > 0): ?>
                    <span class="badge badge-accent"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
        </div>

        <div class="sidebar-section">
            <div class="sidebar-label">Kişiler (<?= count($people) ?>)</div>
            <div class="sidebar-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="search" class="input" placeholder="Kişi ara..." data-person-filter autocomplete="off">
            </div>
        </div>

        <nav class="sidebar-list" aria-label="Kişiler">
            <?php if (empty($people)): ?>
                <div class="sidebar-empty">Henüz başka kullanıcı eklenmemiş.</div>
            <?php else: ?>
                <?php foreach ($people as $person):
                    $fullName = format_full_name($person['name'], $person['surname']);
                    $isActive = $selectedUser !== null && (int)$selectedUser['id'] === (int)$person['id'];
                ?>
                    <a
                        href="index.php?to=<?= (int)$person['id'] ?>"
                        class="person-item <?= $isActive ? 'active' : '' ?>"
                        data-person-item
                        data-person-name="<?= e($fullName) ?>"
                    >
                        <span class="person-info">
                            <span class="avatar avatar-sm <?= $isActive ? 'avatar-accent' : '' ?>"><?= e(name_initials($person['name'], $person['surname'])) ?></span>
                            <span class="person-name"><?= e($fullName) ?></span>
                        </span>
                        <?php if ((int)$person['sent_count'] > 0): ?>
                            <span class="person-count" title="Gönderdiğin mesaj sayısı"><?= (int)$person['sent_count'] ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
                <div class="sidebar-empty" data-person-empty style="display:none;">Eşleşen kişi bulunamadı.</div>
            <?php endif; ?>
        </nav>
    </aside>

    <main class="main-pane">
        <?php if ($selectedUser === null): ?>
            <div class="pane-header">
                <div class="pane-title-group">
                    <div>
                        <h1 class="pane-title">Gelen Kutusu</h1>
                        <p class="pane-subtitle">Sana gönderilen tüm mesajlar anonim olarak listelenir.</p>
                    </div>
                </div>
                <span class="badge"><?= count($inboxMessages) ?> mesaj</span>
            </div>

            <?php if (empty($inboxMessages)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                            <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                    </div>
                    <h3>Henüz gizli mesajın yok</h3>
                    <p>Yeni mesajlar geldiğinde burada görünecek. Soldaki listeden bir kişiyi seçip ilk gizli mesajı sen gönderebilirsin.</p>
                </div>
            <?php else: ?>
                <div class="message-list">
                    <?php foreach ($inboxMessages as $msg):
                        $isUnread = ((int)$msg['is_read'] === 0);
                    ?>
                        <article class="message-card <?= $isUnread ? 'is-unread' : '' ?>">
                            <div class="message-meta">
                                <span class="message-sender">
                                    <?php if ($isUnread): ?>
                                        <span class="unread-dot" aria-label="Yeni mesaj"></span>
                                    <?php endif; ?>
                                    <span>Anonim</span>
                                    <?php if ($isUnread): ?>
                                        <span class="badge badge-accent">Yeni</span>
                                    <?php endif; ?>
                                </span>

                                <div class="message-meta-right">
                                    <time class="message-time" datetime="<?= e($msg['created_at']) ?>"><?= e(format_timestamp($msg['created_at'])) ?></time>
                                    <form method="POST" data-confirm="Bu mesajı gelen kutunuzdan kaldırmak istiyor musunuz?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_received">
                                        <input type="hidden" name="message_id" value="<?= (int)$msg['id'] ?>">
                                        <button type="submit" class="btn btn-danger-ghost btn-icon" title="Gelen kutumdan kaldır" aria-label="Mesajı kaldır">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                                <path d="M10 11v6"></path>
                                                <path d="M14 11v6"></path>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <p class="message-body"><?= e($msg['message']) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php else:
            $targetName = format_full_name($selectedUser['name'], $selectedUser['surname']);
        ?>
            <div class="pane-header">
                <div class="pane-title-group">
                    <span class="avatar avatar-accent"><?= e(name_initials($selectedUser['name'], $selectedUser['surname'])) ?></span>
                    <div>
                        <h1 class="pane-title"><?= e($targetName) ?></h1>
                        <p class="pane-subtitle">Gönderdiğin mesajlar alıcıya tamamen anonim olarak ulaşır.</p>
                    </div>
                </div>
                <a href="index.php" class="btn btn-secondary btn-sm">Gelen Kutusu</a>
            </div>

            <section class="composer-card" aria-label="Yeni gizli mesaj">
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="send_message">
                    <input type="hidden" name="receiver_id" value="<?= (int)$selectedUser['id'] ?>">
                    <div class="field">
                        <label class="field-label" for="messageInput">
                            <span>Gizli Mesajın</span>
                            <span id="charCounter" class="char-counter">0 / <?= APP_MAX_MESSAGE_LENGTH ?></span>
                        </label>
                        <textarea
                            id="messageInput"
                            name="message"
                            class="textarea"
                            maxlength="<?= APP_MAX_MESSAGE_LENGTH ?>"
                            data-char-target="charCounter"
                            placeholder="<?= e($targetName) ?> kişisine anonim bir mesaj yaz..."
                            required
                        ></textarea>
                    </div>
                    <div class="composer-footer">
                        <span class="composer-hint">Ctrl + Enter ile hızlı gönder</span>
                        <button type="submit" class="btn btn-primary">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="22" y1="2" x2="11" y2="13"></line>
                                <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                            </svg>
                            <span>Gizli Gönder</span>
                        </button>
                    </div>
                </form>
            </section>

            <h2 class="section-heading">
                <span>Ona Gönderdiklerin</span>
                <span><?= count($sentMessages) ?></span>
            </h2>

            <?php if (empty($sentMessages)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                    </div>
                    <h3>Henüz mesaj göndermedin</h3>
                    <p><?= e($targetName) ?> kişisine gönderdiğin mesajlar burada sadece sana özel olarak listelenir.</p>
                </div>
            <?php else: ?>
                <div class="message-list">
                    <?php foreach ($sentMessages as $msg): ?>
                        <article class="message-card">
                            <div class="message-meta">
                                <span class="message-sender">Sen (Anonim olarak iletildi)</span>
                                <div class="message-meta-right">
                                    <time class="message-time" datetime="<?= e($msg['created_at']) ?>"><?= e(format_timestamp($msg['created_at'])) ?></time>
                                    <form method="POST" data-confirm="Bu mesajı kendi gönderilen listenizden kaldırmak istiyor musunuz?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_sent">
                                        <input type="hidden" name="message_id" value="<?= (int)$msg['id'] ?>">
                                        <input type="hidden" name="to" value="<?= (int)$selectedUser['id'] ?>">
                                        <button type="submit" class="btn btn-danger-ghost btn-icon" title="Listemden kaldır" aria-label="Mesajı kaldır">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                                <path d="M10 11v6"></path>
                                                <path d="M14 11v6"></path>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <p class="message-body"><?= e($msg['message']) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</div>

<?php
render_footer('../');