<?php
require_once '../config/config.php';

if (isLoggedIn()) {
    redirect('/index.php');
}

$success = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email']);
    $user_type = sanitizeInput($_POST['user_type']);

    if (empty($email)) {
        $errors[] = "Email is required";
    }

    if (empty($errors)) {
        if ($user_type === 'alumni') {
            $stmt = $pdo->prepare("SELECT id FROM alumni WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
        } else {
            $stmt = $pdo->prepare("SELECT id FROM admin WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
        }

        if ($user) {
            $success = "Password reset instructions have been sent to your email.";
            // In a real application, you would send an email with reset link
        } else {
            $errors[] = "Email not found in our system";
        }
    }
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/navigation.php'; ?>

<div class="main-content">
    <div class="container">
        <div class="auth-container">
            <div class="auth-card">
                <h2>Reset Password</h2>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="user_type">Account Type *</label>
                        <select id="user_type" name="user_type" class="form-control" required>
                            <option value="alumni">Alumni</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" class="form-control" required>
                    </div>

                    <button type="submit" class="btn" style="width: 100%;">Send Reset Instructions</button>
                </form>

                <div class="auth-links">
                    <p><a href="login.php">Back to Login</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>