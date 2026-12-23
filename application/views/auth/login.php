<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — App Jadwal &amp; Undian 818-Project.com</title>
  <link rel="icon" type="image/png" href="<?= file_exists(FCPATH . 'assets/img/logo-818project.png') ? base_url('assets/img/logo-818project.png?v=20261219') : 'https://818-project.com/assets/img/logo-818project.png?v=20261219' ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@600;700&family=Space+Grotesk:wght@700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <style>
    :root {
      --brand-red: #e11d48;
      --brand-red-dark: #be123c;
      --bg-canvas: #090a0d;
      --bg-card: #12151c;
      --border-hairline: rgba(255, 255, 255, 0.1);
      --text-primary: #f4f4f5;
      --text-secondary: #a1a1aa;
    }
    * { box-sizing: border-box; }
    body {
      min-height: 100vh;
      margin: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px 16px;
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      color: var(--text-primary);
      background-color: var(--bg-canvas);
      background-image:
        radial-gradient(640px circle at 20% 20%, rgba(225, 29, 72, 0.16), transparent 65%),
        radial-gradient(560px circle at 82% 80%, rgba(37, 99, 235, 0.14), transparent 65%),
        linear-gradient(rgba(255, 255, 255, 0.025) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255, 255, 255, 0.025) 1px, transparent 1px);
      background-size: 100% 100%, 100% 100%, 44px 44px, 44px 44px;
      -webkit-font-smoothing: antialiased;
    }
    .login-shell {
      width: 100%;
      max-width: 430px;
    }
    .login-card {
      background: rgba(18, 21, 28, 0.94);
      backdrop-filter: blur(18px);
      -webkit-backdrop-filter: blur(18px);
      border: 1px solid var(--border-hairline);
      border-radius: 20px;
      box-shadow: 0 28px 70px rgba(0, 0, 0, 0.65), inset 0 1px 0 rgba(255, 255, 255, 0.06);
      overflow: hidden;
    }
    .login-accent-bar {
      height: 4px;
      background: linear-gradient(90deg, #2563eb 0%, #e11d48 52%, #f59e0b 100%);
    }
    .login-body {
      padding: 34px 30px 28px;
    }
    .brand-emblem {
      width: auto;
      height: 112px;
      padding: 0;
      background: transparent;
      box-shadow: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 14px;
    }
    .brand-emblem img {
      max-width: 100%;
      max-height: 100%;
      object-fit: contain;
    }
    .login-badge {
      display: inline-block;
      font-family: 'JetBrains Mono', monospace;
      font-size: 0.7rem;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      padding: 5px 12px;
      border-radius: 999px;
      background: linear-gradient(135deg, #fbbf24, #f59e0b);
      color: #0f172a;
      margin-bottom: 12px;
    }
    .login-title {
      font-family: 'Space Grotesk', system-ui, sans-serif;
      font-weight: 800;
      font-size: 1.75rem;
      letter-spacing: -0.025em;
      color: #ffffff;
      margin: 0 0 6px;
    }
    .login-sub {
      font-size: 0.84rem;
      color: var(--text-secondary);
      margin: 0;
    }
    .form-label-dark {
      font-size: 0.78rem;
      font-weight: 600;
      color: #d4d4d8;
      margin-bottom: 6px;
      letter-spacing: 0.01em;
    }
    .input-wrap {
      position: relative;
      display: flex;
      align-items: center;
    }
    .input-wrap .input-icon {
      position: absolute;
      left: 14px;
      color: #71717a;
      font-size: 0.9rem;
      pointer-events: none;
      transition: color 0.18s ease;
    }
    .input-wrap .form-control-dark {
      width: 100%;
      background: rgba(255, 255, 255, 0.045);
      border: 1px solid rgba(255, 255, 255, 0.14);
      border-radius: 12px;
      color: #ffffff;
      font-size: 0.92rem;
      padding: 11px 42px 11px 40px;
      outline: none;
      transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
    }
    .input-wrap .form-control-dark::placeholder {
      color: #71717a;
    }
    .input-wrap .form-control-dark:focus {
      border-color: var(--brand-red);
      background: rgba(255, 255, 255, 0.07);
      box-shadow: 0 0 0 3px rgba(225, 29, 72, 0.22);
    }
    .input-wrap:focus-within .input-icon {
      color: #fb7185;
    }
    .btn-toggle-pass {
      position: absolute;
      right: 10px;
      background: transparent;
      border: none;
      color: #a1a1aa;
      width: 32px;
      height: 32px;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: color 0.15s ease, background-color 0.15s ease;
    }
    .btn-toggle-pass:hover {
      color: #ffffff;
      background: rgba(255, 255, 255, 0.08);
    }
    .btn-submit-crimson {
      width: 100%;
      border: none;
      border-radius: 999px;
      padding: 12px 18px;
      font-weight: 700;
      font-size: 0.94rem;
      color: #ffffff;
      background: linear-gradient(135deg, #f43f5e 0%, #e11d48 55%, #be123c 100%);
      box-shadow: 0 10px 26px -6px rgba(225, 29, 72, 0.6), inset 0 1px 0 rgba(255, 255, 255, 0.22);
      transition: transform 0.18s ease, box-shadow 0.18s ease, opacity 0.18s ease;
    }
    .btn-submit-crimson:hover {
      transform: translateY(-1px);
      box-shadow: 0 14px 30px -6px rgba(225, 29, 72, 0.72);
    }
    .btn-submit-crimson:disabled {
      opacity: 0.75;
      transform: none;
    }
    .login-alert {
      background: rgba(225, 29, 72, 0.14);
      border: 1px solid rgba(244, 63, 94, 0.4);
      color: #fecdd3;
      border-radius: 12px;
      padding: 10px 14px;
      font-size: 0.84rem;
      margin-bottom: 18px;
      display: flex;
      align-items: center;
      gap: 9px;
    }
    .login-footer {
      text-align: center;
      margin-top: 22px;
      padding-top: 16px;
      border-top: 1px solid rgba(255, 255, 255, 0.08);
      font-size: 0.78rem;
      color: #71717a;
    }
    .login-footer a {
      color: #fb7185;
      text-decoration: none;
      font-weight: 600;
    }
    .login-footer a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <div class="login-shell">
    <div class="login-card">
      <div class="login-accent-bar"></div>
      <div class="login-body">
        <div class="text-center mb-4">
          <div class="brand-emblem">
            <img src="<?= file_exists(FCPATH . 'assets/img/logo-818project.png') ? base_url('assets/img/logo-818project.png?v=20261219') : 'https://818-project.com/assets/img/logo-818project.png?v=20261219' ?>" alt="818-Project.com">
          </div>
          <div><span class="login-badge">SISTEM JADWAL &amp; UNDIAN</span></div>
          <h1 class="login-title">818-PROJECT.COM</h1>
          <p class="login-sub">Super Admin &middot; Admin Turnamen &middot; Operator</p>
        </div>

        <?php if (!empty($expired_msg)): ?>
          <div class="login-alert" style="background:rgba(245,158,11,0.14);border-color:rgba(251,191,36,0.45);color:#fde68a;" role="alert">
            <i class="fas fa-clock flex-shrink-0"></i>
            <span><?= e($expired_msg) ?></span>
          </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
          <div class="login-alert" role="alert">
            <i class="fas fa-circle-exclamation flex-shrink-0"></i>
            <span><?= e($error) ?></span>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= site_url('login') ?>" id="loginForm">
          <div class="mb-3">
            <label for="inpUsername" class="form-label-dark d-block">Username</label>
            <div class="input-wrap">
              <i class="fas fa-user input-icon"></i>
              <input type="text" id="inpUsername" name="username" class="form-control-dark"
                     value="<?= e(set_value('username')) ?>" placeholder="Masukkan username"
                     autocomplete="username" required autofocus>
            </div>
          </div>

          <div class="mb-4">
            <label for="inpPassword" class="form-label-dark d-block">Password</label>
            <div class="input-wrap">
              <i class="fas fa-lock input-icon"></i>
              <input type="password" id="inpPassword" name="password" class="form-control-dark"
                     placeholder="Masukkan password" autocomplete="current-password" required>
              <button type="button" class="btn-toggle-pass" id="btnTogglePass" aria-label="Tampilkan password" title="Tampilkan / Sembunyikan Password">
                <i class="fas fa-eye" id="iconTogglePass"></i>
              </button>
            </div>
          </div>

          <button type="submit" class="btn-submit-crimson" id="btnSubmitLogin">
            <i class="fas fa-right-to-bracket me-2"></i>Masuk ke Panel
          </button>
        </form>

        <div class="login-footer">
          &copy; <?= date('Y') ?> <strong>818-Project.com</strong> &middot;
          <a href="https://818-project.com" target="_blank" rel="noopener">Portal Utama</a>
        </div>
      </div>
    </div>
  </div>

  <script>
    (function () {
      var passInput = document.getElementById('inpPassword');
      var toggleBtn = document.getElementById('btnTogglePass');
      var toggleIcon = document.getElementById('iconTogglePass');
      if (toggleBtn && passInput) {
        toggleBtn.addEventListener('click', function () {
          var isHidden = passInput.type === 'password';
          passInput.type = isHidden ? 'text' : 'password';
          toggleIcon.className = isHidden ? 'fas fa-eye-slash' : 'fas fa-eye';
        });
      }
      var form = document.getElementById('loginForm');
      var submitBtn = document.getElementById('btnSubmitLogin');
      if (form && submitBtn) {
        form.addEventListener('submit', function () {
          submitBtn.disabled = true;
          submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Memproses...';
        });
      }
    })();
  </script>
</body>
</html>
