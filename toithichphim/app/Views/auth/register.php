<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng ký tài khoản</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="index.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            margin: 0;
            background: linear-gradient(135deg, #090d16 0%, #141b2d 45%, #21152a 100%);
            color: #fff;
            font-family: 'Montserrat', 'Inter', sans-serif;
        }

        .register-shell {
            min-height: calc(100vh - 180px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 16px;
        }

        .register-card {
            width: 100%;
            max-width: 480px;
            background: rgba(12, 16, 27, 0.92);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.35);
            padding: 28px;
        }

        .register-card h1 {
            margin: 0 0 10px;
            font-size: 28px;
            text-align: center;
        }

        .register-card p {
            margin: 0 0 24px;
            text-align: center;
            color: #b8bfd0;
            line-height: 1.6;
        }

        .register-form {
            display: grid;
            gap: 14px;
        }

        .register-form label {
            display: grid;
            gap: 8px;
            font-size: 14px;
            color: #d5d9e5;
        }

        .register-form input {
            border: 1px solid #323b52;
            background: #151b2c;
            color: #fff;
            border-radius: 10px;
            padding: 12px 14px;
            outline: none;
        }

        .register-form input:focus {
            border-color: #ff5e95;
            box-shadow: 0 0 0 3px rgba(255, 94, 149, 0.16);
        }

        .register-message {
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 16px;
        }

        .register-message.error {
            background: rgba(255, 87, 87, 0.16);
            color: #ffbbbb;
        }

        .register-message.success {
            background: rgba(46, 204, 113, 0.16);
            color: #bdf3ce;
        }

        .register-submit {
            border: none;
            border-radius: 10px;
            padding: 13px 16px;
            background: linear-gradient(90deg, #ff5e95, #ff8a5b);
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }

        .register-links {
            margin-top: 16px;
            text-align: center;
            color: #cfd4e2;
            font-size: 14px;
        }

        .register-links a {
            color: #ff83ad;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="register-shell">
    <section class="register-card">
        <h1>Tạo tài khoản mới</h1>
        <p>Đăng ký bằng email và mật khẩu. Mật khẩu sẽ được mã hóa trước khi lưu vào cơ sở dữ liệu.</p>

        <?php if (!empty($registerError)): ?>
            <div class="register-message error"><?= htmlspecialchars($registerError) ?></div>
        <?php elseif (!empty($registerSuccess)): ?>
            <div class="register-message success"><?= htmlspecialchars($registerSuccess) ?></div>
        <?php endif; ?>

        <form action="register.php" method="POST" class="register-form">
            <label>
                Họ và tên
                <input type="text" name="full_name" value="<?= htmlspecialchars($oldInput['full_name'] ?? '') ?>" required>
            </label>

            <label>
                Email
                <input type="email" name="email" value="<?= htmlspecialchars($oldInput['email'] ?? '') ?>" required>
            </label>

            <label>
                Mật khẩu
                <input type="password" name="password" minlength="6" required>
            </label>

            <label>
                Xác nhận mật khẩu
                <input type="password" name="confirm_password" minlength="6" required>
            </label>

            <button type="submit" class="register-submit">Đăng ký tài khoản</button>
        </form>

        <div class="register-links">
            Đã có tài khoản? <a href="login.php">Đăng nhập tại đây</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
</body>
</html>
