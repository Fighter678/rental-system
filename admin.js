// ===============================
// ADMIN LOGIN HANDLER
// ===============================

document.addEventListener("DOMContentLoaded", function () {

    const loginForm = document.getElementById("adminLoginForm");
    
    if (loginForm) {
        loginForm.addEventListener("submit", async function (e) {
            e.preventDefault();
            
            const username = document.getElementById("username").value.trim();
            const password = document.getElementById("password").value.trim();
            const messageDiv = document.getElementById("message");
            
            // Validation
            if (username === "" || password === "") {
                messageDiv.innerHTML = '<div style="color: red; padding: 10px; background: #ffebee; border-radius: 4px;"><i class="fas fa-exclamation-circle"></i> Please fill in all fields.</div>';
                return;
            }

            if (username.length < 4) {
                messageDiv.innerHTML = '<div style="color: red; padding: 10px; background: #ffebee; border-radius: 4px;"><i class="fas fa-exclamation-circle"></i> Username must be at least 4 characters.</div>';
                return;
            }

            if (password.length < 6) {
                messageDiv.innerHTML = '<div style="color: red; padding: 10px; background: #ffebee; border-radius: 4px;"><i class="fas fa-exclamation-circle"></i> Password must be at least 6 characters.</div>';
                return;
            }
            
            try {
                const result = await api.adminLogin(username, password);
                
                console.log('Admin login response:', result);
                
                if (result && result.success) {
                    api.setSession(result.data.session_token, result.data.user_type, result.data.admin.id);
                    messageDiv.innerHTML = '<div style="color: green; padding: 10px; background: #e8f5e9; border-radius: 4px;"><i class="fas fa-check-circle"></i> Login successful! Redirecting...</div>';
                    setTimeout(() => {
                        window.location.href = 'dashboard.html';
                    }, 1500);
                } else {
                    const errorMsg = (result && result.message) ? result.message : 'Login failed. Please try again.';
                    messageDiv.innerHTML = '<div style="color: red; padding: 10px; background: #ffebee; border-radius: 4px;"><i class="fas fa-exclamation-circle"></i> ' + errorMsg + '</div>';
                    console.error('Admin login failed:', result);
                }
            } catch (error) {
                messageDiv.innerHTML = '<div style="color: red; padding: 10px; background: #ffebee; border-radius: 4px;"><i class="fas fa-exclamation-circle"></i> Network error: ' + error.message + '</div>';
                console.error('Admin login error:', error);
            }
        });
    }
});

