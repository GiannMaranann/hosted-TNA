<?php
session_start();
require_once 'config.php';

// Helper function to sanitize input
function sanitize($data) {
    return htmlspecialchars(trim($data));
}

// Handle Registration
if (isset($_POST['register'])) {
    $name = sanitize($_POST['name'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $passwordRaw = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $role = sanitize($_POST['role'] ?? 'user');

    // Validate required fields
    if (!$name || !$email || !$passwordRaw || !$confirmPassword) {
        $_SESSION['register_error'] = 'Please fill in all required fields.';
        $_SESSION['active_form'] = 'register';
        header("Location: index.php");
        exit();
    }

    // Password match check
    if ($passwordRaw !== $confirmPassword) {
        $_SESSION['register_error'] = 'Passwords do not match.';
        $_SESSION['active_form'] = 'register';
        header("Location: index.php");
        exit();
    }

    // Password length check
    if (strlen($passwordRaw) < 6) {
        $_SESSION['register_error'] = 'Password must be at least 6 characters.';
        $_SESSION['active_form'] = 'register';
        header("Location: index.php");
        exit();
    }

    // Check if email exists
    try {
        $stmt = $con->prepare("SELECT id FROM users WHERE email = ?");
        if (!$stmt) {
            throw new Exception("Database error");
        }
        
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $_SESSION['register_error'] = 'Email already registered!';
            $_SESSION['active_form'] = 'register';
            header("Location: index.php");
            exit();
        }
        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['register_error'] = 'Database error';
        $_SESSION['active_form'] = 'register';
        header("Location: index.php");
        exit();
    }

    // Hash password
    $password = password_hash($passwordRaw, PASSWORD_DEFAULT);
    $status = 'pending';
    
    // Set department
    $department = '';
    $departmentMap = [
        'admin' => 'Main Admin',
        'admin_ca' => 'College of Agriculture',
        'admin_cas' => 'College of Arts and Sciences',
        'admin_cbaa' => 'College of Business, Administration and Accountancy',
        'admin_ccs' => 'College of Computer Studies',
        'admin_ccje' => 'College of Criminal Justice Education',
        'admin_coe' => 'College of Engineering',
        'admin_cit' => 'College of Industrial Technology',
        'admin_cfnd' => 'College of Food, Nutrition and Dietetics',
        'admin_cof' => 'College of Fisheries',
        'admin_chmt' => 'College of International Hospitality and Tourism Management',
        'admin_cte' => 'College of Teacher Education',
        'admin_conah' => 'College of Nursing and Allied Health',
        'admin_col' => 'College of Law'
    ];

    $department = $departmentMap[$role] ?? '';

    // Insert user
    try {
        $stmt = $con->prepare("INSERT INTO users (name, email, password, role, status, department) VALUES (?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            throw new Exception("Database error");
        }
        
        $stmt->bind_param("ssssss", $name, $email, $password, $role, $status, $department);
        
        if ($stmt->execute()) {
            $_SESSION['register_success'] = 'Registration successful! Awaiting approval.';
            $_SESSION['active_form'] = 'login';
        } else {
            throw new Exception("Registration failed");
        }
        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['register_error'] = 'Registration failed. Please try again.';
        $_SESSION['active_form'] = 'register';
    }

    header("Location: index.php");
    exit();
}

// Handle Login
if (isset($_POST['login'])) {
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $_SESSION['login_error'] = 'Please enter email and password.';
        $_SESSION['active_form'] = 'login';
        header("Location: index.php");
        exit();
    }

    try {
        $stmt = $con->prepare("SELECT id, name, email, password, role, status, department FROM users WHERE email = ?");
        if (!$stmt) {
            throw new Exception("Database error");
        }
        
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password'])) {
                if ($user['status'] === 'accepted') {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['name'] = $user['name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['department'] = $user['department'];
                    
                    $redirectPages = [
                        'admin' => 'admin_page.php',
                        'user' => 'user_page.php',
                        'admin_ca' => 'CA.php',
                        'admin_cas' => 'CAS.php',
                        'admin_cbaa' => 'CBAA.php',
                        'admin_ccs' => 'CCS.php',
                        'admin_ccje' => 'CCJE.php',
                        'admin_coe' => 'COE.php',
                        'admin_cit' => 'CIT.php',
                        'admin_cfnd' => 'CFND.php',
                        'admin_cof' => 'COF.php',
                        'admin_chmt' => 'CHMT.php',
                        'admin_cte' => 'CTE.php',
                        'admin_conah' => 'CONAH.php',
                        'admin_col' => 'COL.php'
                    ];
                    
                    $redirect = $redirectPages[$user['role']] ?? 'index.php';
                    header("Location: $redirect");
                    exit();
                } elseif ($user['status'] === 'pending') {
                    $_SESSION['login_error'] = "Account pending approval.";
                } elseif ($user['status'] === 'declined') {
                    $_SESSION['login_error'] = "Account declined. Contact admin.";
                } else {
                    $_SESSION['login_error'] = "Invalid account status.";
                }
            } else {
                $_SESSION['login_error'] = "Incorrect email or password.";
            }
        } else {
            $_SESSION['login_error'] = "Incorrect email or password.";
        }
        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['login_error'] = "Login failed. Try again.";
    }

    $_SESSION['active_form'] = 'login';
    header("Location: index.php");
    exit();
}

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    session_start();
    $_SESSION['logout_success'] = "You have been logged out.";
    header("Location: index.php");
    exit();
}
?>