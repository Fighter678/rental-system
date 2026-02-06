<?php
/**
 * Authentication Class
 */

class Auth {
    private $db;

    public function __construct($database) {
        $this->db = $database;
    }

    /**
     * Register new user
     */
    public function registerUser($data) {
        // Validate required fields
        $required = ['fullname', 'email', 'phone', 'username', 'password'];
        $errors = [];

        foreach ($required as $field) {
            if (empty($data[$field])) {
                $errors[$field] = ucfirst($field) . ' is required';
            }
        }

        // Validate email
        if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email format';
        }

        // Check if email exists
        if (!empty($data['email'])) {
            $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $data['email']);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors['email'] = 'Email already registered';
            }
        }

        // Check if username exists
        if (!empty($data['username'])) {
            $stmt = $this->db->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->bind_param("s", $data['username']);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors['username'] = 'Username already taken';
            }
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Hash password
        $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT);

        // Insert user
        $stmt = $this->db->prepare("INSERT INTO users (fullname, email, phone, username, password) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $data['fullname'], $data['email'], $data['phone'], $data['username'], $hashedPassword);

        if ($stmt->execute()) {
            return [
                'success' => true,
                'message' => 'User registered successfully',
                'user_id' => $this->db->insert_id
            ];
        } else {
            return ['success' => false, 'message' => 'Registration failed'];
        }
    }

    /**
     * Login user
     */
    public function loginUser($email, $password) {
        if (empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Email and password required'];
        }

        $stmt = $this->db->prepare("SELECT id, email, password, fullname FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return ['success' => false, 'message' => 'Invalid credentials'];
        }

        $user = $result->fetch_assoc();

        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Invalid credentials'];
        }

        // Create session token
        $sessionToken = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $stmt = $this->db->prepare("INSERT INTO sessions (user_id, session_token, user_type, expires_at) VALUES (?, ?, ?, ?)");
        $userType = 'user';
        $stmt->bind_param("isss", $user['id'], $sessionToken, $userType, $expiresAt);
        $stmt->execute();

        return [
            'success' => true,
            'message' => 'Login successful',
            'user' => [
                'id' => $user['id'],
                'email' => $user['email'],
                'fullname' => $user['fullname']
            ],
            'session_token' => $sessionToken
        ];
    }

    /**
     * Admin login
     */
    public function loginAdmin($username, $password) {
        if (empty($username) || empty($password)) {
            return ['success' => false, 'message' => 'Username and password required'];
        }

        $stmt = $this->db->prepare("SELECT id, username, password, email FROM admins WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return ['success' => false, 'message' => 'Invalid credentials'];
        }

        $admin = $result->fetch_assoc();

        if (!password_verify($password, $admin['password'])) {
            return ['success' => false, 'message' => 'Invalid credentials'];
        }

        // Create session token
        $sessionToken = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $stmt = $this->db->prepare("INSERT INTO sessions (user_id, session_token, user_type, expires_at) VALUES (?, ?, ?, ?)");
        $userType = 'admin';
        $stmt->bind_param("isss", $admin['id'], $sessionToken, $userType, $expiresAt);
        $stmt->execute();

        return [
            'success' => true,
            'message' => 'Admin login successful',
            'admin' => [
                'id' => $admin['id'],
                'username' => $admin['username'],
                'email' => $admin['email']
            ],
            'session_token' => $sessionToken
        ];
    }

    /**
     * Verify session token
     */
    public function verifySession($sessionToken) {
        $stmt = $this->db->prepare("SELECT id, user_id, user_type FROM sessions WHERE session_token = ? AND expires_at > NOW()");
        $stmt->bind_param("s", $sessionToken);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return null;
        }

        return $result->fetch_assoc();
    }

    /**
     * Logout user
     */
    public function logout($sessionToken) {
        $stmt = $this->db->prepare("DELETE FROM sessions WHERE session_token = ?");
        $stmt->bind_param("s", $sessionToken);
        return $stmt->execute();
    }

    /**
     * Reset password request
     */
    public function resetPasswordRequest($email) {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows === 0) {
            return ['success' => false, 'message' => 'Email not found'];
        }

        // In production, send reset link via email
        $resetToken = bin2hex(random_bytes(32));
        
        return [
            'success' => true,
            'message' => 'Reset link sent to email',
            'reset_token' => $resetToken // In production, don't return token here
        ];
    }
}
?>
