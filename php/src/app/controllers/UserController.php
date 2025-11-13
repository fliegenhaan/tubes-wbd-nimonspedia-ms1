<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Session.php';
require_once __DIR__ . '/../core/View.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../../config/constants.php';

class UserController {
    private $conn;
    private $userModel;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->userModel = new User($this->conn);
    }

    /**
     * Show login page
     * GET /login
     */
    public function showLogin() {
        echo View::render('login', ['pageTitle' => 'Login']);
    }

    /**
     * Show register page
     * GET /register
     */
    public function showRegister() {
        echo View::render('register', ['pageTitle' => 'Register']);
    }

    /**
     * Register a new user
     * POST /api/auth/register
     */
    public function register() {
        $payload = $this->getJsonInput();

        // Validate required fields
        $validationErrors = $this->validateRegistration($payload);
        if (!empty($validationErrors)) {
            Response::json(['error' => 'Validation failed', 'details' => $validationErrors], 422);
        }

        try {
            // Check if email already exists
            $existingUser = $this->userModel->findByEmail($payload['email']);
            if ($existingUser) {
                Response::json(['error' => 'Email already registered'], 409);
            }

            // Hash password
            $hashedPassword = password_hash($payload['password'], PASSWORD_HASH_ALGO, ['cost' => PASSWORD_HASH_COST]);

            // Create user (no automatic store creation)
            $user = $this->userModel->create([
                'email' => trim($payload['email']),
                'password' => $hashedPassword,
                'role' => $payload['role'] ?? 'BUYER',
                'username' => trim($payload['username']),
                'name' => trim($payload['name']),
                'address' => $payload['address'] ?? null,
                'balance' => $payload['role'] === 'SELLER' ? 0 : rand(500000, 900000) // Saldo awal untuk pembeli
            ]);

            // Set user session
            Session::setUser($user);

            Response::json([
                'message' => 'User registered successfully',
                'user' => [
                    'user_id' => $user['user_id'],
                    'email' => $user['email'],
                    'username' => $user['username'],
                    'name' => $user['name'],
                    'role' => $user['user_role'],
                    'balance' => $user['balance']
                ]
            ], 201);

        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    /**
     * Login user
     * POST /api/auth/login
     */
    public function login() {
        $payload = $this->getJsonInput();
        $identifier = isset($payload['identifier']) ? trim($payload['identifier']) : (isset($payload['email']) ? trim($payload['email']) : '');
        $password = $payload['password'] ?? '';

        // Validate required fields
        if ($identifier === '' || $password === '') {
            Response::json(['error' => 'Email/username dan password wajib diisi'], 400);
        }

        try {
            $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
            $user = $isEmail
                ? $this->userModel->findByEmail($identifier)
                : $this->userModel->findByUsername($identifier);

            if (!$user) {
                Response::json(['error' => 'Email/username atau password salah'], 401);
            }

            // Verify password against hashed column from database
            if (!password_verify($password, $user['user_password'])) {
                Response::json(['error' => 'Email/username atau password salah'], 401);
                return;
            }

            // Set user session
            Session::setUser($user);

            Response::json([
                'message' => 'Login successful',
                'user' => [
                    'user_id' => $user['user_id'],
                    'email' => $user['email'],
                    'username' => $user['username'],
                    'name' => $user['name'],
                    'role' => $user['user_role'],
                    'balance' => $user['balance']
                ]
            ]);

        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    /**
     * Get current user profile
     * GET /api/auth/me
     */
    public function me() {
        // Get user from Auth middleware
        $userId = $_REQUEST['auth_user_id'] ?? null;
        
        if (!$userId) {
            Response::json(['error' => 'Unauthorized'], 401);
        }

        try {
            $user = $this->userModel->findById($userId);
            
            if (!$user) {
                Response::json(['error' => 'User not found'], 404);
            }

            Response::json([
                'data' => [
                    'user_id' => $user['user_id'],
                    'email' => $user['email'],
                    'username' => $user['username'],
                    'name' => $user['name'],
                    'role' => $user['user_role'],
                    'user_address' => $user['user_address'],
                    'balance' => $user['balance']
                ]
            ]);

        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    /**
     * Logout user (destroy session)
     * POST /api/auth/logout
     */
    public function logout() {
        // Destroy the entire session
        Session::destroy();

        Response::json(['message' => 'Logout successful']);
    }

    /**
     * Update user profile
     * PUT /api/auth/profile
     */
    public function updateProfile() {
        $userId = $_REQUEST['auth_user_id'] ?? null;
        
        if (!$userId) {
            Response::json(['error' => 'Unauthorized'], 401);
        }

        $payload = $this->getJsonInput();

        if (empty($payload)) {
            Response::json(['error' => 'No update data provided'], 400);
        }

        try {
            $updatableFields = ['username', 'name', 'user_address'];
            $data = [];
            $errors = [];

            foreach ($updatableFields as $field) {
                if (array_key_exists($field, $payload)) {
                    $value = $payload[$field];
                    if (is_string($value)) {
                        $value = trim($value);
                    }

                    if (in_array($field, ['username', 'name'], true) && $value === '') {
                        $errors[$field] = ucfirst($field) . ' tidak boleh kosong';
                        continue;
                    }

                    if ($field === 'user_address' && $value === '') {
                        $value = null;
                    }

                    $data[$field] = $value;
                }
            }

            if (!empty($errors)) {
                Response::json(['error' => 'Validation failed', 'details' => $errors], 422);
            }

            if (empty($data)) {
                Response::json(['error' => 'No valid fields provided for update'], 400);
            }

            $user = $this->userModel->update($userId, $data);
            
            if (!$user) {
                Response::json(['error' => 'User not found'], 404);
            }

            if (isset($data['username'])) {
                Session::set('username', $user['username']);
            }
            if (isset($data['name'])) {
                Session::set('name', $user['name']);
            }

            Response::json([
                'message' => 'Profile updated successfully',
                'data' => [
                    'user_id' => $user['user_id'],
                    'email' => $user['email'],
                    'username' => $user['username'],
                    'name' => $user['name'],
                    'role' => $user['user_role'],
                    'user_address' => $user['user_address'],
                    'balance' => $user['balance']
                ]
            ]);

        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    /**
     * Change user password
     * PUT /api/auth/password
     */
    public function changePassword() {
        $userId = $_REQUEST['auth_user_id'] ?? null;
        
        if (!$userId) {
            Response::json(['error' => 'Unauthorized'], 401);
        }

        $payload = $this->getJsonInput();

        // Validate required fields
        $validationErrors = $this->validatePasswordChange($payload);
        if (!empty($validationErrors)) {
            Response::json(['error' => 'Validation failed', 'details' => $validationErrors], 422);
        }

        try {
            // Get current user data including hashed password
            $user = $this->userModel->findByIdWithPassword($userId);
            
            if (!$user) {
                Response::json(['error' => 'User not found'], 404);
            }

            // Verify current password
            if (!password_verify($payload['currentPassword'], $user['user_password'])) {
                Response::json(['error' => 'Password lama salah'], 401);
            }

            // Hash new password
            $hashedPassword = password_hash($payload['newPassword'], PASSWORD_HASH_ALGO, ['cost' => PASSWORD_HASH_COST]);

            // Update password in database
            $updated = $this->userModel->update($userId, ['user_password' => $hashedPassword]);
            
            if (!$updated) {
                Response::json(['error' => 'Failed to update password'], 500);
                return;
            }

            // Force user to re-authenticate after password change
            Session::destroy();

            Response::json([
                'message' => 'Password berhasil diubah. Silakan login kembali.',
                'requires_relogin' => true
            ]);

        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    private function validatePasswordChange(array $payload) {
        $errors = [];

        if (empty($payload['currentPassword'])) {
            $errors['currentPassword'] = 'Password lama diperlukan';
        }

        if (empty($payload['newPassword'])) {
            $errors['newPassword'] = 'New password is required';
        } elseif (strlen($payload['newPassword']) < 6) {
            $errors['newPassword'] = 'New password must be at least 6 characters';
        }

        if (empty($payload['confirmPassword'])) {
            $errors['confirmPassword'] = 'Password confirmation is required';
        } elseif ($payload['newPassword'] !== $payload['confirmPassword']) {
            $errors['confirmPassword'] = 'Passwords do not match';
        }

        // Check if new password is same as current
        if (!empty($payload['currentPassword']) && !empty($payload['newPassword']) 
            && $payload['currentPassword'] === $payload['newPassword']) {
            $errors['newPassword'] = 'Password baru tidak boleh sama dengan yang lama';
        }

        return $errors;
    }

    private function validateRegistration(array $payload) {
        $errors = [];

        if (empty($payload['email'])) {
            $errors['email'] = 'Email is required';
        } elseif (!filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email format';
        }

        if (empty($payload['password'])) {
            $errors['password'] = 'Password is required';
        } else {
            $passwordErrors = $this->validatePasswordStrength($payload['password']);
            if (!empty($passwordErrors)) {
                $errors['password'] = implode(', ', $passwordErrors);
            }
        }

        if (empty($payload['username'])) {
            $errors['username'] = 'Username is required';
        }

        if (empty($payload['name'])) {
            $errors['name'] = 'Name is required';
        }

        if (isset($payload['role']) && !in_array($payload['role'], ['BUYER', 'SELLER'])) {
            $errors['role'] = 'Role must be either BUYER or SELLER';
        }

        return $errors;
    }

    /**
     * Validate password strength
     * Password must be at least 8 characters and contain:
     * - At least one uppercase letter
     * - At least one lowercase letter
     * - At least one number
     * - At least one special character
     */
    private function validatePasswordStrength($password) {
        $errors = [];

        // Check minimum length
        if (strlen($password) < 8) {
            $errors[] = 'Password minimal 8 karakter';
        }

        // Check for uppercase letter
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password harus mengandung minimal 1 huruf besar';
        }

        // Check for lowercase letter
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password harus mengandung minimal 1 huruf kecil';
        }

        // Check for number
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password harus mengandung minimal 1 angka';
        }

        // Check for special character
        if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'"\\|,.<>\/?]/', $password)) {
            $errors[] = 'Password harus mengandung minimal 1 simbol (!@#$%^&*...)';
        }

        return $errors;
    }

    private function getJsonInput() {
        $rawInput = file_get_contents('php://input');
        $decoded = json_decode($rawInput, true);

        if ($rawInput !== '' && $decoded === null && json_last_error() !== JSON_ERROR_NONE) {
            Response::json(['error' => 'Invalid JSON payload'], 400);
        }

        return is_array($decoded) ? $decoded : [];
    }

    private function handleDatabaseException(PDOException $e) {
        $sqlState = $e->getCode();
        if ($sqlState === '23505') {
            Response::json(['error' => 'Terdapat duplikat key', 'details' => $e->getMessage()], 409);
        }

        Response::json(['error' => 'Database error', 'details' => $e->getMessage()], 500);
    }
}

?>
