<?php
/**
 * API Response Handler Class
 */

class Response {
    
    /**
     * Send success response
     */
    public static function success($data = null, $message = 'Success', $statusCode = 200) {
        http_response_code($statusCode);
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);
        exit;
    }

    /**
     * Send error response
     */
    public static function error($message = 'Error', $statusCode = 400, $data = null) {
        http_response_code($statusCode);
        echo json_encode([
            'success' => false,
            'message' => $message,
            'data' => $data
        ]);
        exit;
    }

    /**
     * Send validation error
     */
    public static function validationError($errors, $message = 'Validation failed') {
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ]);
        exit;
    }

    /**
     * Send unauthorized error
     */
    public static function unauthorized($message = 'Unauthorized access') {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => $message
        ]);
        exit;
    }

    /**
     * Send forbidden error
     */
    public static function forbidden($message = 'Access forbidden') {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => $message
        ]);
        exit;
    }

    /**
     * Send not found error
     */
    public static function notFound($message = 'Resource not found') {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => $message
        ]);
        exit;
    }
}
?>
