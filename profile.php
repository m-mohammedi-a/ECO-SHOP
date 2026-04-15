<?php
// profile.php
require_once 'includes/config.php'; // إعدادات المشروع
require_once 'includes/Security.php'; // دوال الأمان
Security::requireLogin(); // يتطلب تسجيل دخول
$csrf_token = Security::generateCSRFToken(); // إنشاء توكن CSRF للنماذج
// #region تعليقات_عربية: صفحة الملف الشخصي (جلب الملف عبر api/user.php وتحديث الموقع وكلمة المرور)
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile | E-CO Shop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <nav>
        <div class="nav-container">
            <a href="index.php" class="logo">E-CO Shop</a>
            <div class="nav-links">
                <a href="products.php">Products</a>
                <a href="cart.php">Cart</a>
                <a href="orders.php">Orders</a>
                <?php
                $user_initials = 'U';
                if (!empty($_SESSION['user_name'])) {
                    $parts = preg_split('/\s+/', trim($_SESSION['user_name']));
                    $initials = '';
                    foreach ($parts as $p) {
                        if ($p) $initials .= mb_strtoupper(mb_substr($p, 0, 1));
                    }
                    if ($initials !== '') $user_initials = mb_substr($initials, 0, 2);
                }
                ?>
                <a href="profile.php" class="avatar" title="<?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Account'); ?>">
                    <?php if (!empty($_SESSION['user_avatar'])): ?>
                        <img src="<?php echo htmlspecialchars($_SESSION['user_avatar']); ?>" alt="Avatar" class="nav-avatar-img">
                    <?php else: ?>
                        <span class="avatar-initials"><?php echo htmlspecialchars($user_initials); ?></span>
                    <?php endif; ?>
                </a>
                <button onclick="logout()" class="btn btn-secondary" style="padding: 0.4rem 1rem;">Logout</button>
            </div>
        </div>
    </nav>

    <main style="display: flex; gap: 2rem; flex-wrap: wrap; justify-content: center;">
        <div class="card" style="flex: 1; min-width: 300px; max-width: 400px;">
            <h3 class="mb-2 gradient-text">My Profile</h3>
            <div id="profileInfo">
                <p>Loading...</p>
            </div>

            <hr style="border: 0; height: 1px; background: var(--border); margin: 2rem 0;">

            <h3 class="mb-1">Change Password</h3>
            <div id="pwdAlert" class="alert"></div>
            <form id="pwdForm">
                <input type="hidden" name="action" value="change_password">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Update Password</button>
            </form>
        </div>
    </main>

    <script>
        async function logout() {
            const formData = new FormData();
            formData.append('action', 'logout');
            try {
                const res = await fetch('api/auth.php', {
                    method: 'POST',
                    body: formData
                });
                if (res.ok) window.location.href = 'index.php';
            } catch (e) {
                console.error(e);
            }
        }

        async function loadProfile() {
            try {
                const res = await fetch('api/user.php?action=get_profile', {
                    credentials: 'same-origin'
                });
                const text = await res.text();
                let json;
                try {
                    json = JSON.parse(text);
                } catch (err) {
                    // If response is not valid JSON, show raw response to help debugging
                    const safe = text.replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    document.getElementById('profileInfo').innerHTML = `<pre class="text-danger" style="white-space:pre-wrap;">${safe}</pre>`;
                    return;
                }

                if (!json.success) {
                    document.getElementById('profileInfo').innerHTML = `<p class="text-danger">${json.message || 'Failed to load profile.'}</p>`;
                    return;
                }

                if (json.success) {
                    const u = json.data;
                    document.getElementById('profileInfo').innerHTML = `
                    <div style="margin-bottom: 1rem;">
                        <strong>Name:</strong> <span style="float: right;">${u.name}</span>
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <strong>Email:</strong> <span style="float: right;">${u.email}</span>
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <strong>Account Role:</strong> <span style="float: right; text-transform: capitalize; color: var(--secondary);">${u.role}</span>
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <strong>Member Since:</strong> <span style="float: right;">${new Date(u.created_at).toLocaleDateString()}</span>
                    </div>

                    <div style="margin-bottom: 1rem; display:flex; align-items:flex-start; gap:1rem;">
                        <div class="profile-avatar">
                            <div class="avatar-preview" id="avatarPreviewWrapper">
                                ${u.avatar ? `<img id="avatarPreview" src="${u.avatar}" alt="Avatar">` : `<div id="avatarFallback">${u.name ? u.name.charAt(0).toUpperCase() : 'U'}</div>`}
                            </div>
                        </div>
                        <div style="flex:1;">
                            <strong>Default Seller Location:</strong>
                            <span style="float: right;">${u.seller_location ? u.seller_location : '<em>Not set</em>'}</span>

                            <form id="avatarForm" style="margin-top:0.75rem; display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap;" enctype="multipart/form-data">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                <label class="file-picker-btn" for="avatarInput">Choose image</label>
                                <input type="file" name="avatar" id="avatarInput" accept="image/png, image/jpeg, image/webp, image/gif" style="display:none;">
                                <button type="submit" id="uploadBtn" class="btn btn-primary" disabled>Upload</button>
                                <div id="uploadInfo" style="width:100%; margin-top:0.5rem; display:none;">
                                    <div class="upload-progress" id="uploadProgress"><div class="upload-progress-bar" id="uploadProgressBar" style="width:0%"></div></div>
                                    <div id="uploadMsg" style="font-size:0.85rem; color:var(--text-secondary); margin-top:0.4rem;"></div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <form id="locForm" style="margin-bottom: 1rem;">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <div class="form-group">
                            <label>Set / Update Default Seller Location</label>
                            <input type="text" name="seller_location" id="seller_location_input" class="form-control" value="${u.seller_location ? u.seller_location : ''}" placeholder="e.g., Downtown Market, Shop #5">
                        </div>
                        <button type="submit" class="btn btn-primary" style="width: 100%">Save Location</button>
                    </form>

                    <hr style="border: 0; height: 1px; background: var(--border); margin: 2rem 0;">
                    <div style="text-align: center;">
                        <h4 style="margin-bottom: 1rem;">My Login QR Code</h4>
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=eco_qr_${u.two_factor_secret}" alt="Login QR Code" style="border: 4px solid white; border-radius: 8px;">
                        <p style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 0.5rem;">Save this image to login quickly from other devices without typing your password.</p>
                    </div>
                    <div style="margin-top: 1rem; text-align: center; display:flex; gap:0.5rem; justify-content:center; flex-wrap:wrap;">
                        <a href="seller_sales.php" class="btn btn-primary" style="display:inline-block; margin-top:1rem;">My Sales</a>
                        <a href="my_products.php" class="btn btn-secondary" style="display:inline-block; margin-top:1rem;">My Products</a>
                        <a href="add_product.php" class="btn btn-primary" style="display:inline-block; margin-top:1rem;">Add Product</a>
                    </div>
                `;
                    // update navbar avatar now (from loaded profile)
                    try {
                        updateNavbarAvatar(u.avatar, u.name);
                    } catch (e) {
                        /* ignore if not present */
                    }
                    // --- Attach avatar input & upload handlers (after DOM insertion) ---
                    (function() {
                        // helper: update navbar avatar immediately
                        function updateNavbarAvatar(avatarUrl, name) {
                            const nodes = document.querySelectorAll('.nav-links .avatar');
                            let initials = 'U';
                            if (name) {
                                const parts = name.trim().split(/\s+/);
                                let s = '';
                                for (let p of parts)
                                    if (p) s += p.charAt(0).toUpperCase();
                                initials = s ? s.slice(0, 2) : 'U';
                            }
                            nodes.forEach(node => {
                                if (avatarUrl) {
                                    node.innerHTML = `<img src="${avatarUrl}" alt="Avatar" class="nav-avatar-img">`;
                                } else {
                                    node.innerHTML = `<span class="avatar-initials">${initials}</span>`;
                                }
                            });
                        }
                        const avatarInput = document.getElementById('avatarInput');
                        const uploadBtn = document.getElementById('uploadBtn');
                        const uploadInfo = document.getElementById('uploadInfo');
                        const uploadMsg = document.getElementById('uploadMsg');
                        const progressBar = document.getElementById('uploadProgressBar');

                        if (!avatarInput) return;

                        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                        const maxSize = 2 * 1024 * 1024; // 2MB

                        avatarInput.addEventListener('change', () => {
                            const file = avatarInput.files[0];
                            if (!file) {
                                uploadBtn.disabled = true;
                                return;
                            }
                            if (file.size > maxSize) {
                                uploadInfo.style.display = 'block';
                                uploadMsg.textContent = 'File too large (max 2MB)';
                                uploadBtn.disabled = true;
                                return;
                            }
                            if (!allowedTypes.includes(file.type)) {
                                uploadInfo.style.display = 'block';
                                uploadMsg.textContent = 'Invalid file type';
                                uploadBtn.disabled = true;
                                return;
                            }

                            // preview
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                const preview = document.getElementById('avatarPreview');
                                const fallback = document.getElementById('avatarFallback');
                                if (preview) {
                                    preview.src = e.target.result;
                                    preview.style.display = 'block';
                                } else {
                                    const wrap = document.getElementById('avatarPreviewWrapper');
                                    if (wrap) wrap.innerHTML = `<img id="avatarPreview" src="${e.target.result}" alt="Avatar">`;
                                }
                                if (fallback) fallback.style.display = 'none';
                            };
                            reader.readAsDataURL(file);

                            uploadInfo.style.display = 'none';
                            uploadMsg.textContent = '';
                            uploadBtn.disabled = false;
                        });

                        // upload via XHR to show progress
                        const form = document.getElementById('avatarForm');
                        form.addEventListener('submit', function(ev) {
                            ev.preventDefault();
                            const file = avatarInput.files[0];
                            if (!file) return;

                            uploadInfo.style.display = 'block';
                            uploadMsg.textContent = 'Starting upload...';
                            progressBar.style.width = '0%';
                            uploadBtn.disabled = true;

                            const fd = new FormData();
                            fd.append('action', 'upload_avatar');
                            fd.append('csrf_token', '<?php echo $csrf_token; ?>');
                            fd.append('avatar', file);

                            const xhr = new XMLHttpRequest();
                            xhr.open('POST', 'api/user.php', true);
                            xhr.upload.onprogress = function(e) {
                                if (e.lengthComputable) {
                                    const pct = Math.round((e.loaded / e.total) * 100);
                                    progressBar.style.width = pct + '%';
                                    uploadMsg.textContent = pct + '%';
                                }
                            };
                            xhr.onload = function() {
                                try {
                                    const res = JSON.parse(xhr.responseText);
                                    if (res.success) {
                                        uploadMsg.textContent = res.message || 'Uploaded';
                                        // update navbar immediately
                                        try {
                                            updateNavbarAvatar(res.avatar, null);
                                        } catch (e) {}
                                        // refresh profile to get new avatar path
                                        setTimeout(() => {
                                            loadProfile();
                                        }, 700);
                                    } else {
                                        uploadMsg.textContent = res.message || 'Upload failed';
                                        uploadBtn.disabled = false;
                                    }
                                } catch (err) {
                                    uploadMsg.textContent = 'Server error';
                                    uploadBtn.disabled = false;
                                }
                            };
                            xhr.onerror = function() {
                                uploadMsg.textContent = 'Network error';
                                uploadBtn.disabled = false;
                            };
                            xhr.send(fd);
                        });
                    })();
                }
            } catch (e) {
                document.getElementById('profileInfo').innerHTML = '<p class="text-danger">Failed to load profile.</p>';
            }
        }

        // helper: update navbar avatar immediately (global so other handlers can call it)
        function updateNavbarAvatar(avatarUrl, name) {
            const nodes = document.querySelectorAll('.nav-links .avatar');
            let initials = 'U';
            if (name) {
                const parts = name.trim().split(/\s+/);
                let s = '';
                for (let p of parts)
                    if (p) s += p.charAt(0).toUpperCase();
                initials = s ? s.slice(0, 2) : 'U';
            }
            nodes.forEach(node => {
                if (avatarUrl) {
                    node.innerHTML = `<img src="${avatarUrl}" alt="Avatar" class="nav-avatar-img">`;
                } else {
                    node.innerHTML = `<span class="avatar-initials">${initials}</span>`;
                }
            });
        }

        document.getElementById('pwdForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const alertBox = document.getElementById('pwdAlert');
            const formData = new FormData(e.target);

            try {
                const res = await fetch('api/user.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await res.json();
                if (result.success) {
                    alertBox.className = 'alert success';
                    alertBox.textContent = result.message;
                    e.target.reset();
                } else {
                    alertBox.className = 'alert error';
                    alertBox.textContent = result.message;
                }
            } catch (e) {
                alertBox.className = 'alert error';
                alertBox.textContent = 'Server error occurred.';
            }
        });

        // Handle default seller location form submission
        document.addEventListener('submit', async (e) => {
            if (e.target && e.target.id === 'locForm') {
                e.preventDefault();
                const formData = new FormData(e.target);
                formData.append('action', 'update_profile');

                try {
                    const res = await fetch('api/user.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await res.json();
                    if (result.success) {
                        alert(result.message);
                        loadProfile();
                    } else {
                        alert(result.message);
                    }
                } catch (err) {
                    alert('Server error while updating profile.');
                }
            }
        });

        document.addEventListener('DOMContentLoaded', loadProfile);
    </script>
</body>

</html>