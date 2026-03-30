<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register_user'])) {
    $username = $conn->real_escape_string($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $role = $conn->real_escape_string($_POST['role']);

    $check = $conn->query("SELECT id FROM users WHERE username='$username'");
    if ($check->num_rows > 0) {
        $message = "<div class='alert alert-error'>Username already exists!</div>";
    } else {
        $sql = "INSERT INTO users (username, password, full_name, role) VALUES ('$username', '$password', '$full_name', '$role')";
        if ($conn->query($sql) === TRUE) {
            $message = "<div class='alert alert-success'>User registered successfully!</div>";
        } else {
            $message = "<div class='alert alert-error'>Error: " . $conn->error . "</div>";
        }
    }
}

// Fetch total users
$res = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role='user'");
$total_users = $res->fetch_assoc()['total'];

// Fetch today's attendance
$today = date('Y-m-d');
$res = $conn->query("SELECT COUNT(*) AS present FROM attendance WHERE record_date='$today' AND time_in IS NOT NULL");
$present_today = $res->fetch_assoc()['present'];

// Fetch users
$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");

// Fetch analytics (attendance logs)
$attendance_logs = $conn->query("
    SELECT a.*, u.full_name, u.username 
    FROM attendance a 
    JOIN users u ON a.user_id = u.id 
    ORDER BY a.record_date DESC, a.time_in DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Attendance System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="dashboard-nav">
        <a href="admin_dashboard.php" class="nav-brand">Admin Portal</a>
        <div class="nav-links">
            <span style="font-weight:600; margin-right: 1rem;">Hello, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            <a href="admin_dashboard.php" class="active">Dashboard</a>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <div class="dashboard-container">
        
        <?php echo $message; ?>

        <div class="grid-2" style="margin-bottom: 2rem;">
            <div class="stat-card">
                <div class="stat-value"><?php echo $total_users; ?></div>
                <div class="stat-label">Total Registered Users</div>
            </div>
            <div class="stat-card secondary">
                <div class="stat-value"><?php echo $present_today; ?></div>
                <div class="stat-label">Present Today</div>
            </div>
        </div>

        <div class="grid-2">
            <!-- Register User Form -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Register New User</h3>
                </div>
                <form action="admin_dashboard.php" method="POST">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" required>
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role" required>
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <button type="submit" name="register_user" class="btn">Register</button>
                </form>
            </div>

            <!-- List Users -->
            <div class="card" style="overflow-y: auto; max-height: 500px;">
                <div class="card-header">
                    <h3 class="card-title">User Directory</h3>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Role</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($user = $users->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><span class="status-badge status-role"><?php echo ucfirst($user['role']); ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Attendance Analytics -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Attendance Analytics & Logs</h3>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Employee</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th>Status / Duration</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($attendance_logs && $attendance_logs->num_rows > 0): ?>
                            <?php while($log = $attendance_logs->fetch_assoc()): 
                                $time_in = $log['time_in'] ? date('h:i A', strtotime($log['time_in'])) : '-';
                                $time_out = $log['time_out'] ? date('h:i A', strtotime($log['time_out'])) : '-';
                                
                                $duration = '-';
                                if($log['time_in'] && $log['time_out']) {
                                    $in = new DateTime($log['time_in']);
                                    $out = new DateTime($log['time_out']);
                                    $diff = $in->diff($out);
                                    $duration = $diff->format('%h hrs %i mins');
                                }
                            ?>
                            <tr>
                                <td><b><?php echo date('M d, Y', strtotime($log['record_date'])); ?></b></td>
                                <td>
                                    <?php echo htmlspecialchars($log['full_name']); ?><br>
                                    <small style="color:var(--text-muted);">@<?php echo htmlspecialchars($log['username']); ?></small>
                                </td>
                                <td><span class="status-badge status-in"><?php echo $time_in; ?></span></td>
                                <td><span class="status-badge status-out"><?php echo $time_out; ?></span></td>
                                <td>
                                    <?php if($duration != '-'): ?>
                                        <span style="font-weight: 500;"><?php echo $duration; ?></span>
                                    <?php elseif($log['time_in']): ?>
                                        <span style="color:var(--secondary); font-weight:500;">Currently Working</span>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted);">Absent</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center; padding: 2rem;">No attendance records found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</body>
</html>
