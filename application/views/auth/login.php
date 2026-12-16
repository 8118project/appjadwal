<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — Sistem Undian Pencak Silat</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
  <style>
    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #181b22 0%, #2d1218 55%, #7f1722 100%);
      padding: 20px;
    }
    .login-card {
      width: 100%;
      max-width: 400px;
      border-radius: 14px;
      border: 1px solid rgba(255,255,255,0.12);
      box-shadow: 0 24px 60px rgba(0,0,0,0.4);
      overflow: hidden;
    }
    .login-head {
      background: linear-gradient(135deg, #a51f2d, #7f1722);
      color: #fff;
      padding: 26px 24px;
      text-align: center;
    }
  </style>
</head>
<body>
  <div class="card login-card">
    <div class="login-head">
      <div class="mb-2"><i class="fas fa-fist-raised fa-2x"></i></div>
      <h5 class="fw-bold mb-1">SISTEM UNDIAN PENCAK SILAT</h5>
      <div class="small opacity-75">Panel Administrasi Turnamen</div>
    </div>
    <div class="card-body p-4">
      <?php if (!empty($error)): ?>
        <div class="alert alert-danger py-2 small"><i class="fas fa-exclamation-circle me-1"></i><?= e($error) ?></div>
      <?php endif; ?>
      <form method="post" action="<?= site_url('login') ?>">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Username</label>
          <div class="input-group">
            <span class="input-group-text bg-light"><i class="fas fa-user text-muted"></i></span>
            <input type="text" name="username" class="form-control" placeholder="superinung" required autofocus>
          </div>
        </div>
        <div class="mb-4">
          <label class="form-label small fw-semibold">Password</label>
          <div class="input-group">
            <span class="input-group-text bg-light"><i class="fas fa-lock text-muted"></i></span>
            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2">
          <i class="fas fa-sign-in-alt me-1"></i> Masuk
        </button>
      </form>
    </div>
  </div>
</body>
</html>
