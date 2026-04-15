<?php
// admin/users.php
// #region تعليقات_عربية: صفحة إدارة المستخدمين (حذف ومشاهدة المستخدمين)
require_once '../includes/config.php'; // إعدادات الجلسة
require_once '../includes/Security.php'; // دوال الأمان
require_once '../includes/Database.php'; // كلاس DB

Security::requireAdmin(); // تأكد صلاحيات الأدمن
$db = Database::getInstance()->getConnection(); // اتصال DB
$csrf_token = Security::generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id = $_POST['id']; // معرف المستخدم للحذف
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?"); // تحضير استعلام الحذف
        $stmt->execute([$id]); // تنفيذ الحذف
        header("Location: users.php"); // إعادة تحميل الصفحة
        exit;
    }
}

$users = $db->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll(); // جلب قائمة المستخدمين
// #endregion تعليقات_عربية
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | E-CO Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: var(--surface);
            border-right: 1px solid var(--border);
            padding: 2rem;
        }

        .sidebar a {
            display: block;
            color: var(--text-primary);
            text-decoration: none;
            padding: 0.8rem;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            transition: background 0.3s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
        }

        .content {
            flex: 1;
            padding: 2rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        th,
        td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }

        th {
            background: rgba(0, 0, 0, 0.2);
        }
    </style>
</head>

<body style="display: block;">
    <div class="admin-layout">
        <aside class="sidebar">
            <h2 class="gradient-text mb-2">E-CO Admin</h2>
            <a href="index.php">Dashboard</a>
            <a href="products.php">Products</a>
            <a href="categories.php">Categories</a>
            <a href="orders.php">Orders</a>
            <a href="users.php" class="active">Users</a>
            <hr style="border-color: var(--border); margin: 0.5rem 0;">
            <a href="../index.php">Back to Store</a>
        </aside>
        <main class="content">
            <h1 class="mb-2">Manage Users</h1>

            <div class="card" style="padding: 0; overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Avatar</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Joined Data</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?php echo $u['id']; ?></td>
                                <td style="width:64px; text-align:center;">
                                    <?php if (!empty($u['avatar'])): ?>
                                        <img src="<?php echo htmlspecialchars('../' . $u['avatar']); ?>" alt="Avatar" class="user-avatar-sm">
                                    <?php else: ?>
                                        <?php
                                        $initials = 'U';
                                        if (!empty($u['name'])) {
                                            $parts = preg_split('/\s+/', trim($u['name']));
                                            $s = '';
                                            foreach ($parts as $p) if ($p) $s .= mb_strtoupper(mb_substr($p, 0, 1));
                                            if ($s !== '') $initials = mb_substr($s, 0, 2);
                                        }
                                        ?>
                                        <div class="user-avatar-sm placeholder"><?php echo htmlspecialchars($initials); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($u['name']); ?></td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td><span style="color: <?php echo $u['role'] === 'admin' ? 'var(--secondary)' : 'var(--text-primary)'; ?>;"><?php echo ucfirst($u['role']); ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                                <td>
                                    <button class="btn btn-secondary qr-btn" data-userid="<?php echo $u['id']; ?>" style="padding: 0.3rem 0.6rem; margin-right:0.4rem;">QR</button>
                                    <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                        <form method="POST" style="display: inline-block;" onsubmit="return confirm('Delete this user? All their orders will be lost.');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                            <button type="submit" class="btn btn-danger" style="padding: 0.3rem 0.6rem;">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    <!-- QR Modal -->
    <div id="qrModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; z-index:9999;">
        <div style="background:var(--surface); padding:1.25rem; border-radius:8px; min-width:260px; max-width:90%; text-align:center;">
            <h3 style="margin-top:0;">User Login QR Code</h3>
            <div id="qrContent" style="margin:0.75rem 0;"></div>
            <div id="qrNote" style="font-size:0.9rem; color:var(--text-secondary); margin-bottom:0.5rem;"></div>
            <div style="display:flex; gap:0.5rem; justify-content:center;">
                <button id="qrClose" class="btn btn-secondary">Close</button>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const modal = document.getElementById('qrModal');
            const qrContent = document.getElementById('qrContent');
            const qrNote = document.getElementById('qrNote');
            const closeBtn = document.getElementById('qrClose');

            function showModal(html) {
                qrContent.innerHTML = html;
                qrNote.textContent = '';
                modal.style.display = 'flex';
            }

            function hideModal() {
                modal.style.display = 'none';
                qrContent.innerHTML = '';
            }

            document.querySelectorAll('.qr-btn').forEach(btn => {
                btn.addEventListener('click', async function() {
                    const id = this.dataset.userid;
                    // request server to return/generate secret
                    try {
                        const fd = new FormData();
                        fd.append('id', id);
                        fd.append('csrf_token', '<?php echo $csrf_token; ?>');
                        const res = await fetch('generate_qr.php', {
                            method: 'POST',
                            body: fd
                        });
                        const json = await res.json();
                        if (!json.success) {
                            showModal('<p style="color:var(--danger);">' + (json.message || 'Error') + '</p>');
                            return;
                        }
                        const secret = encodeURIComponent(json.secret);
                        const qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=eco_qr_${secret}`;
                        showModal(`<img src="${qrUrl}" alt="QR Code" style="border-radius:8px; border:4px solid white; max-width:100%;">`);
                        qrNote.textContent = 'Scan this QR to identify the user for quick login (secret hidden).';
                    } catch (err) {
                        showModal('<p style="color:var(--danger);">Network or server error</p>');
                    }
                });
            });

            closeBtn.addEventListener('click', hideModal);
            // close on background click
            modal.addEventListener('click', function(e) {
                if (e.target === modal) hideModal();
            });
        })();
    </script>
</body>

</html>