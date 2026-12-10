<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

if (is_logged_in()) {
    redirect(is_admin_session() ? 'admin/index.php' : 'user/index.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lockRemaining = login_lockout_remaining();

    if (!verify_csrf()) {
        $error = 'Oturum doğrulaması başarısız. Lütfen tekrar deneyin.';
    } elseif ($lockRemaining > 0) {
        $error = sprintf('Çok fazla hatalı deneme yapıldı. Lütfen %d saniye bekleyin.', $lockRemaining);
    } else {
        $loginCode = trim((string)($_POST['login_code'] ?? ''));

        if ($loginCode === '') {
            $error = 'Lütfen giriş kodunuzu girin.';
        } else {
            $stmt = $db->prepare('SELECT id, name, surname, is_admin FROM users WHERE login_code = ? LIMIT 1');
            $stmt->execute([$loginCode]);
            $user = $stmt->fetch();

            if ($user) {
                clear_login_attempts();
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['is_admin'] = (bool)$user['is_admin'];
                $_SESSION['name'] = (string)$user['name'];
                $_SESSION['surname'] = (string)$user['surname'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                redirect($_SESSION['is_admin'] ? 'admin/index.php' : 'user/index.php');
            }

            record_failed_login();
            $remainingAfter = login_lockout_remaining();
            if ($remainingAfter > 0) {
                $error = sprintf('Çok fazla hatalı deneme yapıldı. Lütfen %d saniye bekleyin.', $remainingAfter);
            } else {
                $error = 'Geçersiz giriş kodu.';
            }
        }
    }
}

render_head('Giriş Yap', '', 'auth-page');
render_flashes();
?>
<main class="auth-card">
    <div class="auth-brand">
        <div class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
        </div>
        <div>
            <h1 class="auth-title"><?= e(APP_NAME) ?></h1>
            <p class="auth-subtitle">Gizli kal, anonim yaz.</p>
        </div>
    </div>

    <?php if ($error !== null): ?>
        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
        <?= csrf_field() ?>
        <div class="field">
            <label class="field-label" for="login_code">Giriş Kodu</label>
            <input
                type="password"
                id="login_code"
                name="login_code"
                class="input input-lg input-mono"
                placeholder="Size verilen kodu girin"
                required
                autofocus
                maxlength="64"
            >
        </div>
        <button type="submit" class="btn btn-primary btn-block">Giriş Yap</button>
    </form>

    <div class="auth-footer">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="16" x2="12" y2="12"></line>
            <line x1="12" y1="8" x2="12.01" y2="8"></line>
        </svg>
        <span>Mesajlarınız alıcıya tamamen anonim olarak iletilir.</span>
    </div>
</main>
<?php
render_footer();