/**
 * API Helper Class for Frontend
 * Handles all communication with the backend
 */

class APIClient {
    constructor() {
        // Dynamically determine the correct API base path
        // If we're at the root (e.g., http://localhost:8000/index.html)
        // then ./backend/api resolves correctly
        // If we're in a subdirectory, we adjust accordingly
        const currentPath = window.location.pathname;
        let basePath = './backend/api';
        
        // If the current path includes directories, adjust the path
        if (currentPath.includes('/rental-system-main/')) {
            basePath = './backend/api';
        }
        
        this.baseURL = basePath;
        console.log('API Client initialized with baseURL:', basePath, 'from path:', currentPath);
        
        this.sessionToken = localStorage.getItem('session_token');
        this.userType = localStorage.getItem('user_type');
    }

    /**
     * Generic API request method
     */
    async request(endpoint, method = 'GET', data = null) {
        const url = `${this.baseURL}/${endpoint}`;
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
            }
        };

        if (this.sessionToken) {
            options.headers['Authorization'] = `Bearer ${this.sessionToken}`;
        }

        if (data && (method === 'POST' || method === 'PUT')) {
            options.body = JSON.stringify(data);
        }

        try {
            console.log(`API Request: ${method} ${url}`, data);
            const response = await fetch(url, options);
            
            console.log(`API Response Status: ${response.status}, Content-Type: ${response.headers.get('content-type')}`);
            
            // Read response as text first (can only read body once)
            const responseText = await response.text();
            console.log(`Raw Response (first 200 chars): ${responseText.substring(0, 200)}`);
            
            // Try to parse as JSON
            let result;
            const contentType = response.headers.get('content-type');
            
            if (contentType && contentType.includes('application/json')) {
                try {
                    result = JSON.parse(responseText);
                    console.log('JSON parsed successfully');
                } catch (jsonError) {
                    console.error('JSON Parse Error:', jsonError.message);
                    console.error('Response text that failed to parse:', responseText.substring(0, 500));
                    return { success: false, message: 'Failed to parse server response: ' + jsonError.message };
                }
            } else {
                // If not JSON, return error
                console.error('API returned non-JSON response. Content-Type:', contentType);
                console.error('Response text:', responseText.substring(0, 500));
                return { success: false, message: 'Server returned invalid response format' };
            }
            
            console.log(`API Response:`, result);
            
            if (!response.ok && response.status === 401) {
                this.logout();
            }
             
            return result;
        } catch (error) {
            console.error('API Fetch Error:', error.message, error.stack);
            return { success: false, message: 'Network error: ' + error.message };
        }
    }

    // =====================
    // AUTHENTICATION METHODS
    // =====================

    async register(data) {
        return this.request('auth.php?action=register', 'POST', data);
    }

    async login(email, password) {
        return this.request('auth.php?action=login', 'POST', { email, password });
    }

    async adminLogin(username, password) {
        return this.request('auth.php?action=admin_login', 'POST', { username, password });
    }

    async logout() {
        const userType = localStorage.getItem('user_type');
        const result = await this.request('auth.php?action=logout', 'POST', {
            session_token: this.sessionToken
        });
        
        localStorage.removeItem('session_token');
        localStorage.removeItem('user_type');
        localStorage.removeItem('user_id');
        
        // Redirect based on user type
        if (userType === 'admin') {
            window.location.href = './index.html';
        } else {
            window.location.href = './user_login.html';
        }
        
        return result;
    }

    async resetPassword(email) {
        return this.request('auth.php?action=reset_password', 'POST', { email });
    }

    async verifySession(token) {
        return this.request(`auth.php?action=verify_session&token=${token}`);
    }

    // =====================
    // TENANT METHODS
    // =====================

    async addTenant(data) {
        return this.request('tenants.php?action=add_tenant', 'POST', data);
    }

    async getTenants() {
        return this.request('tenants.php?action=get_tenants');
    }

    async getProperties() {
        return this.request('properties.php?action=get_properties');
    }

    async getTenant(id) {
        return this.request(`tenants.php?action=get_tenant&id=${id}`);
    }

    async updateTenant(id, data) {
        return this.request(`tenants.php?action=update_tenant&id=${id}`, 'PUT', data);
    }

    async deleteTenant(id) {
        return this.request(`tenants.php?action=delete_tenant&id=${id}`, 'DELETE');
    }

    // =====================
    // PAYMENT METHODS
    // =====================

    async recordPayment(data) {
        return this.request('payments.php?action=record_payment', 'POST', data);
    }

    async getPayments(tenantId = null, status = null) {
        let url = 'payments.php?action=get_payments';
        if (tenantId) url += `&tenant_id=${tenantId}`;
        if (status) url += `&status=${status}`;
        return this.request(url);
    }

    async getPayment(id) {
        return this.request(`payments.php?action=get_payment&id=${id}`);
    }

    async getPaymentHistory(tenantId) {
        return this.request(`payments.php?action=get_payment_history&tenant_id=${tenantId}`);
    }

    async updatePaymentStatus(id, status) {
        return this.request(`payments.php?action=update_payment_status&id=${id}`, 'PUT', { status });
    }

    async getDashboardStats() {
        return this.request('payments.php?action=get_dashboard_stats');
    }

    // =====================
    // USER PROFILE METHODS
    // =====================

    async getProfile(id) {
        return this.request(`users.php?action=get_profile&id=${id}`);
    }

    async updateProfile(id, data) {
        return this.request(`users.php?action=update_profile&id=${id}`, 'PUT', data);
    }

    async changePassword(id, data) {
        return this.request(`users.php?action=change_password&id=${id}`, 'POST', data);
    }

    async getUserPayments(id) {
        return this.request(`users.php?action=get_user_payments&id=${id}`);
    }

    async getUserTenantInfo(id) {
        return this.request(`users.php?action=get_user_tenant_info&id=${id}`);
    }

    // =====================
    // ADMIN METHODS
    // =====================

    async getAdminDashboardStats() {
        return this.request('admin.php?action=get_dashboard_stats');
    }

    async getRecentPayments(limit = 10) {
        return this.request(`admin.php?action=get_recent_payments&limit=${limit}`);
    }

    async getPropertyStats() {
        return this.request('admin.php?action=get_property_stats');
    }

    async generateReport(type = 'monthly', month = null) {
        let url = `admin.php?action=generate_report&type=${type}`;
        if (month) url += `&month=${month}`;
        return this.request(url);
    }

    // =====================
    // UTILITY METHODS
    // =====================

    setSession(token, userType, userId) {
        this.sessionToken = token;
        this.userType = userType;
        localStorage.setItem('session_token', token);
        localStorage.setItem('user_type', userType);
        localStorage.setItem('user_id', userId);
    }

    isLoggedIn() {
        return !!this.sessionToken;
    }

    isAdmin() {
        return this.userType === 'admin';
    }

    getUserId() {
        return localStorage.getItem('user_id');
    }

    clearSession() {
        this.sessionToken = null;
        this.userType = null;
        localStorage.removeItem('session_token');
        localStorage.removeItem('user_type');
        localStorage.removeItem('user_id');
    }

    // =====================
    // REMINDER & NOTIFICATION METHODS
    // =====================

    async processReminders() {
        return this.request('reminders.php?action=process_reminders', 'POST', {
            session_token: this.sessionToken,
            user_type: this.userType
        });
    }

    async getPendingNotifications(userId) {
        return this.request('reminders.php?action=get_pending_notifications', 'POST', {
            session_token: this.sessionToken,
            user_type: this.userType,
            user_id: userId
        });
    }

    async markNotificationRead(notificationId) {
        return this.request('reminders.php?action=mark_notification_read', 'POST', {
            session_token: this.sessionToken,
            user_type: this.userType,
            notification_id: notificationId
        });
    }

    async markAllNotificationsRead(userId) {
        return this.request('reminders.php?action=mark_all_read', 'POST', {
            session_token: this.sessionToken,
            user_type: this.userType,
            user_id: userId
        });
    }

    async deleteNotification(notificationId) {
        return this.request('reminders.php?action=delete_notification', 'POST', {
            session_token: this.sessionToken,
            user_type: this.userType,
            notification_id: notificationId
        });
    }

    async getReminderHistory(tenantId) {
        return this.request('reminders.php?action=get_reminder_history', 'POST', {
            session_token: this.sessionToken,
            user_type: this.userType,
            tenant_id: tenantId
        });
    }

    async sendTestNotification(tenantId, method) {
        return this.request('reminders.php?action=send_test_notification', 'POST', {
            session_token: this.sessionToken,
            user_type: this.userType,
            tenant_id: tenantId,
            notification_method: method
        });
    }

    async getNotificationSettings(tenantId) {
        return this.request('reminders.php?action=get_notification_settings', 'POST', {
            session_token: this.sessionToken,
            user_type: this.userType,
            tenant_id: tenantId
        });
    }

    // =====================
    // REPORTS & ANALYTICS METHODS
    // =====================

    async getDashboardSummary() {
        // Refresh session token from localStorage in case it was set after this object was created
        const sessionToken = localStorage.getItem('session_token');
        const userType = localStorage.getItem('user_type');
        
        console.log('getDashboardSummary - Token:', sessionToken, 'Type:', userType);
        
        return this.request('reports.php?action=dashboard_summary', 'POST', {
            session_token: sessionToken || this.sessionToken,
            user_type: userType || this.userType
        });
    }

    async getMonthlyRevenue() {
        return this.request('reports.php?action=monthly_revenue', 'POST', {
            session_token: this.sessionToken,
            user_type: this.userType
        });
    }

    async getTenantPaymentStatus() {
        return this.request('reports.php?action=tenant_payment_status', 'POST', {
            session_token: this.sessionToken,
            user_type: this.userType
        });
    }

    async getOutstandingPayments() {
        return this.request('reports.php?action=outstanding_payments', 'POST', {
            session_token: this.sessionToken,
            user_type: this.userType
        });
    }

    async getTenantHistory(tenantId) {
        return this.request('reports.php?action=tenant_history', 'POST', {
            session_token: this.sessionToken,
            user_type: this.userType,
            tenant_id: tenantId
        });
    }

    async getPropertyStatistics() {
        return this.request('reports.php?action=property_statistics', 'POST', {
            session_token: this.sessionToken,
            user_type: this.userType
        });
    }

    async getCollectionRate() {
        return this.request('reports.php?action=collection_rate', 'POST', {
            session_token: this.sessionToken,
            user_type: this.userType
        });
    }

    async exportReport(reportType) {
        // This will trigger a download, so we use a different approach
        const data = {
            session_token: this.sessionToken,
            user_type: this.userType,
            report_type: reportType
        };
        
        const url = `${this.baseURL}/reports.php?action=export_report&${new URLSearchParams(data).toString()}`;
        window.location.href = url;
    }
}

// Initialize global API client
const api = new APIClient();

/**
 * Show success message
 */
function showSuccess(message) {
    alert(message);
}

/**
 * Show error message
 */
function showError(message) {
    alert('Error: ' + message);
}

/**
 * Format currency
 */
function formatCurrency(amount) {
    return '$' + parseFloat(amount).toFixed(2);
}

/**
 * Format date
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric' 
    });
}

/**
 * Check authentication and redirect if needed
 */
function checkAuth(requiredUserType = null) {
    if (!api.isLoggedIn()) {
        window.location.href = './user_login.html';
        return false;
    }

    if (requiredUserType && api.userType !== requiredUserType) {
        window.location.href = './index.html';
        return false;
    }

    return true;
}
