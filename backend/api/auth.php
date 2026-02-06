<?php
/**
 * Authentication API Endpoints
 */

require_once 'api_headers.php';
require_once '../config/config.php';

$database = new Database();
$auth = new Auth($database->getConnection());
$input = Utils::getJsonInput();

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {

    case 'register':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        $result = $auth->registerUser($input);
        
        if ($result['success']) {
            Response::success(
                ['user_id' => $result['user_id']],
                $result['message'],
                201
            );
        } else {
            if (isset($result['errors'])) {
                Response::validationError($result['errors']);
            } else {
                Response::error($result['message']);
            }
        }
        break;

    case 'login':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';

        $result = $auth->loginUser($email, $password);
        
        if ($result['success']) {
            $responseData = [
                'user' => $result['user'],
                'session_token' => $result['session_token'],
                'user_type' => 'user'
            ];
            Response::success($responseData, $result['message']);
        } else {
            Response::error($result['message'], 401);
        }
        break;

    case 'admin_login':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        $username = $input['username'] ?? '';
        $password = $input['password'] ?? '';

        $result = $auth->loginAdmin($username, $password);
        
        if ($result['success']) {
            $responseData = [
                'admin' => $result['admin'],
                'session_token' => $result['session_token'],
                'user_type' => 'admin'
            ];
            Response::success($responseData, $result['message']);
        } else {
            Response::error($result['message'], 401);
        }
        break;

    case 'logout':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        $sessionToken = $input['session_token'] ?? '';

        if (empty($sessionToken)) {
            Response::error('Session token required');
        }

        $result = $auth->logout($sessionToken);
        
        if ($result) {
            Response::success(null, 'Logged out successfully');
        } else {
            Response::error('Logout failed');
        }
        break;

    case 'verify_session':
        $sessionToken = $input['session_token'] ?? $_GET['token'] ?? '';

        if (empty($sessionToken)) {
            Response::error('Session token required');
        }

        $session = $auth->verifySession($sessionToken);
        
        if ($session) {
            Response::success($session, 'Session valid');
        } else {
            Response::error('Invalid or expired session', 401);
        }
        break;

    case 'reset_password':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        $email = $input['email'] ?? '';

        if (empty($email)) {
            Response::error('Email required');
        }

        $result = $auth->resetPasswordRequest($email);
        
        if ($result['success']) {
            Response::success(null, $result['message']);
        } else {
            Response::error($result['message']);
        }
        break;

    default:
        Response::error('Invalid action', 400);
}

$database->closeConnection();
?>
