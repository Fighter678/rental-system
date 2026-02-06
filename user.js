// =============================
// USER LOGIN HANDLER
// =============================
document.addEventListener("DOMContentLoaded", function () {
    const loginForm = document.getElementById("loginForm");
    
    if (loginForm) {
        loginForm.addEventListener("submit", async function (e) {
            e.preventDefault();
            
            const email = document.getElementById("email").value;
            const password = document.getElementById("password").value;
            const messageDiv = document.getElementById("message");
            
            try {
                const result = await api.login(email, password);
                
                console.log('Login response:', result);
                
                if (result && result.success) {
                    // Store session information
                    api.setSession(result.data.session_token, result.data.user_type, result.data.user.id);
                    
                    // Also store user's full name for display
                    if (result.data.user && result.data.user.full_name) {
                        localStorage.setItem('user_full_name', result.data.user.full_name);
                    }
                    
                    messageDiv.innerHTML = '<div style="color: green; padding: 10px; background: #e8f5e9; border-radius: 4px;"><i class="fas fa-check-circle"></i> Login successful! Redirecting...</div>';
                    setTimeout(() => {
                        window.location.href = 'user_dashboard.html';
                    }, 1500);
                } else {
                    const errorMsg = (result && result.message) ? result.message : 'Login failed. Please try again.';
                    messageDiv.innerHTML = '<div style="color: red; padding: 10px; background: #ffebee; border-radius: 4px;"><i class="fas fa-exclamation-circle"></i> ' + errorMsg + '</div>';
                    console.error('Login failed:', result);
                }
            } catch (error) {
                messageDiv.innerHTML = '<div style="color: red; padding: 10px; background: #ffebee; border-radius: 4px;"><i class="fas fa-exclamation-circle"></i> Network error: ' + error.message + '</div>';
                console.error('Login error:', error);
            }
        });
    }
});

// =============================
// USER SIGNUP HANDLER
// =============================
document.addEventListener("DOMContentLoaded", function () {
    const signupForm = document.getElementById("signupForm");
    
    if (signupForm) {
        signupForm.addEventListener("submit", async function (e) {
            e.preventDefault();
            
            const fullname = document.getElementById("fullname").value;
            const email = document.getElementById("email").value;
            const phone = document.getElementById("phone").value;
            const username = document.getElementById("username").value;
            const password = document.getElementById("password").value;
            const confirmPassword = document.getElementById("confirmPassword").value;
            const messageDiv = document.getElementById("message");
            
            if (password !== confirmPassword) {
                messageDiv.innerHTML = '<div style="color: red; padding: 10px; background: #ffebee; border-radius: 4px;"><i class="fas fa-exclamation-circle"></i> Passwords do not match!</div>';
                return;
            }
            
            try {
                const result = await api.register({
                    fullname,
                    email,
                    phone,
                    username,
                    password
                });
                
                console.log('Signup response:', result);
                
                if (result && result.success) {
                    messageDiv.innerHTML = '<div style="color: green; padding: 10px; background: #e8f5e9; border-radius: 4px;"><i class="fas fa-check-circle"></i> Registration successful! Redirecting to login...</div>';
                    setTimeout(() => {
                        window.location.href = 'user_login.html';
                    }, 1500);
                } else {
                    // Handle validation errors
                    if (result && result.errors) {
                        let errors = '';
                        for (let field in result.errors) {
                            errors += '<i class="fas fa-times-circle"></i> ' + result.errors[field] + '<br>';
                        }
                        messageDiv.innerHTML = '<div style="color: red; padding: 10px; background: #ffebee; border-radius: 4px;">' + errors + '</div>';
                    } else if (result && result.message) {
                        messageDiv.innerHTML = '<div style="color: red; padding: 10px; background: #ffebee; border-radius: 4px;"><i class="fas fa-exclamation-circle"></i> ' + result.message + '</div>';
                    } else {
                        messageDiv.innerHTML = '<div style="color: red; padding: 10px; background: #ffebee; border-radius: 4px;"><i class="fas fa-exclamation-circle"></i> Signup failed. Please try again.</div>';
                    }
                    console.error('Signup failed:', result);
                }
            } catch (error) {
                messageDiv.innerHTML = '<div style="color: red; padding: 10px; background: #ffebee; border-radius: 4px;"><i class="fas fa-exclamation-circle"></i> Network error: ' + error.message + '</div>';
                console.error('Signup error:', error);
            }
        });
    }
});

// =============================
// PASSWORD STRENGTH CHECKER
// =============================
document.addEventListener("DOMContentLoaded", function () {
    const passwordInput = document.getElementById("password");
    const strengthDisplay = document.getElementById("passwordStrength");

    if (passwordInput && strengthDisplay) {
        passwordInput.addEventListener("keyup", function () {
            const password = passwordInput.value;
            let strength = 0;

            if (password.length >= 6) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[@$!%*?&]/)) strength++;

            if (password.length === 0) {
                strengthDisplay.innerHTML = "";
            } else if (strength <= 1) {
                strengthDisplay.innerHTML = "Weak Password";
                strengthDisplay.style.color = "red";
            } else if (strength === 2 || strength === 3) {
                strengthDisplay.innerHTML = "Medium Password";
                strengthDisplay.style.color = "orange";
            } else {
                strengthDisplay.innerHTML = "Strong Password";
                strengthDisplay.style.color = "green";
            }
        });
    }
});

// =============================
// CONFIRM PASSWORD MATCH
// =============================
document.addEventListener("DOMContentLoaded", function () {
    const passwordInput = document.getElementById("password");
    const confirmPasswordInput = document.getElementById("confirmPassword");
    const matchDisplay = document.getElementById("passwordMatch");

    if (confirmPasswordInput && passwordInput && matchDisplay) {
        confirmPasswordInput.addEventListener("keyup", function () {
            if (confirmPasswordInput.value === passwordInput.value) {
                matchDisplay.innerHTML = "Passwords Match";
                matchDisplay.style.color = "green";
            } else {
                matchDisplay.innerHTML = "Passwords Do Not Match";
                matchDisplay.style.color = "red";
            }

            if (confirmPasswordInput.value === "") {
                matchDisplay.innerHTML = "";
            }
        });
    }
});

// =============================
// PASSWORD SHOW / HIDE TOGGLE
// =============================
document.addEventListener("DOMContentLoaded", function () {

    const toggleButtons = document.querySelectorAll(".toggle-password");

    toggleButtons.forEach(button => {
        button.addEventListener("click", function () {
            const targetId = this.getAttribute("data-target");
            const input = document.getElementById(targetId);

            if (input.type === "password") {
                input.type = "text";
                this.innerHTML = '<i class="fas fa-eye-slash"></i>';
            } else {
                input.type = "password";
                this.innerHTML = '<i class="fas fa-eye"></i>';
            }
        });
    });

});

// =============================
// AVATAR MODAL OPEN / CLOSE
// =============================
document.addEventListener("DOMContentLoaded", function () {
    const modal = document.getElementById("avatarModal");
    const openBtn = document.getElementById("changeAvatarBtn");
    const closeBtn = document.getElementById("closeModalBtn");
    const uploadOption = document.getElementById("uploadOption");
    const fileInput = document.getElementById("avatarUpload");
    const profileImage = document.getElementById("profileImage");

    if (openBtn && modal) {
        openBtn.addEventListener("click", function () {
            modal.style.display = "flex";
        });
    }

    if (closeBtn && modal) {
        closeBtn.addEventListener("click", function () {
            modal.style.display = "none";
        });
    }

    window.addEventListener("click", function (e) {
        if (e.target === modal) {
            modal.style.display = "none";
        }
    });

    // =============================
    // AVATAR IMAGE PREVIEW
    // =============================
    if (uploadOption && fileInput) {
        uploadOption.addEventListener("click", function () {
            fileInput.click();
        });
    }

    if (fileInput && profileImage) {
        fileInput.addEventListener("change", function () {
            const file = this.files[0];

            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    profileImage.src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    }
});

// =============================
// PROFILE PAGE - LOAD & UPDATE
// =============================
document.addEventListener("DOMContentLoaded", function () {
    const profileForm = document.getElementById("profileUpdateForm");
    
    if (profileForm) {
        // Load current profile data
        const userId = localStorage.getItem('user_id');
        const sessionToken = localStorage.getItem('session_token');
        const userType = localStorage.getItem('user_type');
        
        if (userId && sessionToken && userType === 'tenant') {
            // Load profile data into form and display
            loadProfileData(userId);
        }
        
        // Handle form submission
        profileForm.addEventListener("submit", async function (e) {
            e.preventDefault();
            
            const fullName = document.getElementById("fullName").value.trim();
            const email = document.getElementById("email").value.trim();
            const phone = document.getElementById("phone").value.trim();
            const currentPassword = document.getElementById("currentPassword").value;
            const newPassword = document.getElementById("newPassword").value;
            const confirmPassword = document.getElementById("confirmPassword").value;
            
            // Validate required fields
            if (!fullName || !email || !phone) {
                showProfileMessage('Please fill in all required fields', 'error');
                return;
            }
            
            // Validate email format
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                showProfileMessage('Please enter a valid email address', 'error');
                return;
            }
            
            // If new password is provided, validate it
            if (newPassword || confirmPassword) {
                if (!currentPassword) {
                    showProfileMessage('Current password is required to change password', 'error');
                    return;
                }
                if (newPassword !== confirmPassword) {
                    showProfileMessage('New passwords do not match', 'error');
                    return;
                }
                if (newPassword.length < 6) {
                    showProfileMessage('New password must be at least 6 characters', 'error');
                    return;
                }
            }
            
            try {
                const updateData = {
                    fullname: fullName,
                    email: email,
                    phone: phone
                };
                
                const userId = localStorage.getItem('user_id');
                const response = await api.updateProfile(userId, updateData);
                
                if (response && response.success) {
                    // Update the displayed profile data immediately
                    document.getElementById("userName").textContent = fullName;
                    document.getElementById("userEmail").textContent = email;
                    document.getElementById("userPhone").textContent = phone;
                    
                    // Also update localStorage for dashboard display
                    localStorage.setItem('user_full_name', fullName);
                    
                    showProfileMessage('Profile updated successfully!', 'success');
                    
                    // If password change is needed, handle it
                    if (newPassword && currentPassword) {
                        try {
                            const passwordResponse = await api.changePassword(userId, {
                                current_password: currentPassword,
                                new_password: newPassword,
                                confirm_password: confirmPassword
                            });
                            
                            if (passwordResponse && passwordResponse.success) {
                                // Clear password fields
                                document.getElementById("currentPassword").value = '';
                                document.getElementById("newPassword").value = '';
                                document.getElementById("confirmPassword").value = '';
                                document.getElementById("passwordStrength").innerHTML = '';
                                document.getElementById("passwordMatch").innerHTML = '';
                                
                                showProfileMessage('Profile and password updated successfully!', 'success');
                            } else {
                                const errorMsg = passwordResponse && passwordResponse.message ? passwordResponse.message : 'Password change failed';
                                showProfileMessage(errorMsg, 'error');
                            }
                        } catch (error) {
                            console.error('Password change error:', error);
                            showProfileMessage('Error updating password: ' + error.message, 'error');
                        }
                    } else {
                        // Clear password fields even if password not changed
                        document.getElementById("currentPassword").value = '';
                        document.getElementById("newPassword").value = '';
                        document.getElementById("confirmPassword").value = '';
                        document.getElementById("passwordStrength").innerHTML = '';
                        document.getElementById("passwordMatch").innerHTML = '';
                    }
                } else {
                    const errorMsg = response && response.message ? response.message : 'Profile update failed';
                    showProfileMessage(errorMsg, 'error');
                }
            } catch (error) {
                console.error('Profile update error:', error);
                showProfileMessage('Network error: ' + error.message, 'error');
            }
        });
        
        // Cancel button
        const cancelBtn = document.getElementById("cancelBtn");
        if (cancelBtn) {
            cancelBtn.addEventListener("click", function () {
                // Reload profile data (discard changes)
                const userId = localStorage.getItem('user_id');
                if (userId) {
                    loadProfileData(userId);
                }
            });
        }
    }
});

// Helper function to load profile data
async function loadProfileData(userId) {
    try {
        const response = await api.getProfile(userId);
        
        if (response && response.success && response.data.user) {
            const user = response.data.user;
            
            // Populate form fields
            document.getElementById("fullName").value = user.full_name || '';
            document.getElementById("email").value = user.email || '';
            document.getElementById("phone").value = user.phone || '';
            
            // Update displayed profile
            document.getElementById("userName").textContent = user.full_name || '[Tenant Name]';
            document.getElementById("userEmail").textContent = user.email || '[Tenant Email]';
            document.getElementById("userPhone").textContent = user.phone || '[Tenant Phone]';
            document.getElementById("userAddress").textContent = user.house_number || '[House Number]';
            document.getElementById("memberSince").textContent = formatDate(user.created_at) || '[Join Date]';
            
            if (user.tenant_status) {
                document.getElementById("tenantStatus").innerHTML = '<span>Tenant Status: ' + user.tenant_status + '</span>';
            }
        }
    } catch (error) {
        console.error('Error loading profile:', error);
    }
}

// Helper function to show messages
function showProfileMessage(message, type) {
    // Create or get message container
    let messageContainer = document.getElementById("profileMessageContainer");
    
    if (!messageContainer) {
        messageContainer = document.createElement("div");
        messageContainer.id = "profileMessageContainer";
        messageContainer.style.cssText = `
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 1000;
            max-width: 400px;
        `;
        document.body.appendChild(messageContainer);
    }
    
    const alertDiv = document.createElement("div");
    alertDiv.style.cssText = `
        padding: 15px 20px;
        margin-bottom: 10px;
        border-radius: 4px;
        font-weight: 500;
        animation: slideIn 0.3s ease-in-out;
    `;
    
    if (type === 'success') {
        alertDiv.style.cssText += `
            background-color: #e8f5e9;
            border-left: 4px solid #4caf50;
            color: #2e7d32;
        `;
        alertDiv.innerHTML = '<i class="fas fa-check-circle"></i> ' + message;
    } else if (type === 'error') {
        alertDiv.style.cssText += `
            background-color: #ffebee;
            border-left: 4px solid #f44336;
            color: #c62828;
        `;
        alertDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + message;
    }
    
    messageContainer.appendChild(alertDiv);
    
    // Auto-remove message after 5 seconds
    setTimeout(() => {
        alertDiv.style.animation = 'slideOut 0.3s ease-in-out';
        setTimeout(() => alertDiv.remove(), 300);
    }, 5000);
}

// Helper function to format date
function formatDate(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
}

