<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');
$message = '';

// Check today's attendance status
$query = "SELECT * FROM attendance WHERE user_id=$user_id AND record_date='$today'";
$result = $conn->query($query);
$today_record = $result->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $now = date('Y-m-d H:i:s');
    
    if (isset($_POST['clock_in'])) {
        if (!$today_record) {
            $sql = "INSERT INTO attendance (user_id, record_date, time_in) VALUES ($user_id, '$today', '$now')";
            if ($conn->query($sql) === TRUE) {
                $message = "<div class='alert alert-success'>Successfully Clocked In at " . date('h:i A') . "</div>";
                // Refresh record
                $result = $conn->query($query);
                $today_record = $result->fetch_assoc();
            } else {
                $message = "<div class='alert alert-error'>Error: " . $conn->error . "</div>";
            }
        }
    } elseif (isset($_POST['clock_out'])) {
        if ($today_record && !$today_record['time_out']) {
            $sql = "UPDATE attendance SET time_out='$now' WHERE id=" . $today_record['id'];
            if ($conn->query($sql) === TRUE) {
                $message = "<div class='alert alert-success'>Successfully Clocked Out at " . date('h:i A') . "</div>";
                // Refresh record
                $result = $conn->query($query);
                $today_record = $result->fetch_assoc();
            } else {
                $message = "<div class='alert alert-error'>Error: " . $conn->error . "</div>";
            }
        }
    }
}

// Fetch user history
$history = $conn->query("SELECT * FROM attendance WHERE user_id=$user_id ORDER BY record_date DESC");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - Attendance System</title>
    <link rel="stylesheet" href="style.css">
    <script>
        function updateClock() {
            var now = new Date();
            var hours = now.getHours();
            var minutes = now.getMinutes();
            var seconds = now.getSeconds();
            var ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12;
            hours = hours ? hours : 12; 
            minutes = minutes < 10 ? '0'+minutes : minutes;
            seconds = seconds < 10 ? '0'+seconds : seconds;
            var strTime = hours + ':' + minutes + ':' + seconds + ' ' + ampm;
            
            var date = now.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
            
            document.getElementById('clock').innerHTML = strTime;
            document.getElementById('date').innerHTML = date;
        }
        setInterval(updateClock, 1000);
    </script>
</head>
<body onload="updateClock()">
    <nav class="dashboard-nav">
        <a href="user_dashboard.php" class="nav-brand">Employee Portal</a>
        <div class="nav-links">
            <span style="font-weight:600; margin-right: 1rem;">Hello, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            <a href="user_dashboard.php" class="active">My Attendance</a>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <div class="dashboard-container" style="max-width: 900px;">
        
        <?php echo $message; ?>

        <!-- Clock In/Out Section -->
        <div class="card" style="padding: 3rem; text-align: center;">
            <div id="clock" class="clock-display">00:00:00 --</div>
            <div id="date" class="date-display">Loading Date...</div>

            <form action="user_dashboard.php" method="POST" class="action-buttons">
                <?php if(!$today_record): ?>
                    <button type="submit" name="clock_in" class="btn btn-secondary">CLOCK IN</button>
                    <button type="button" class="btn btn-danger" style="opacity: 0.5; cursor: not-allowed;" disabled>CLOCK OUT</button>
                <?php elseif($today_record && !$today_record['time_out']): ?>
                    <button type="button" class="btn btn-secondary" style="opacity: 0.5; cursor: not-allowed;" disabled>CLOCK IN</button>
                    <button type="submit" name="clock_out" class="btn btn-danger">CLOCK OUT</button>
                <?php else: ?>
                    <div style="width: 100%; text-align: center; padding: 1.5rem; background: rgba(16, 185, 129, 0.1); color: var(--secondary); font-weight: 600; border-radius: 10px; font-size: 1.2rem;">
                        You have completed your shift for today. Good Job!
                    </div>
                <?php endif; ?>
            </form>
            
            <?php if($today_record): ?>
            <div style="margin-top: 1rem; color: var(--text-muted);">
                <b>Status:</b> 
                <?php if($today_record['time_in']) echo "Clocked In @ " . date('h:i A', strtotime($today_record['time_in'])); ?>
                <?php if($today_record['time_out']) echo " | Clocked Out @ " . date('h:i A', strtotime($today_record['time_out'])); ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- History -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">My Attendance History</h3>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th>Duration / Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($history && $history->num_rows > 0): ?>
                            <?php while($row = $history->fetch_assoc()): 
                                $time_in = $row['time_in'] ? date('h:i A', strtotime($row['time_in'])) : '-';
                                $time_out = $row['time_out'] ? date('h:i A', strtotime($row['time_out'])) : '-';
                                
                                $duration = '-';
                                if($row['time_in'] && $row['time_out']) {
                                    $in = new DateTime($row['time_in']);
                                    $out = new DateTime($row['time_out']);
                                    $diff = $in->diff($out);
                                    $duration = $diff->format('%h hrs %i mins');
                                }    
                            ?>
                            <tr>
                                <td><b><?php echo date('M d, Y', strtotime($row['record_date'])); ?></b></td>
                                <td><span class="status-badge status-in"><?php echo $time_in; ?></span></td>
                                <td><span class="status-badge status-out"><?php echo $time_out; ?></span></td>
                                <td>
                                    <?php if($duration != '-'): ?>
                                        <span style="font-weight: 500;"><?php echo $duration; ?></span>
                                    <?php elseif($row['time_in']): ?>
                                        <span style="color:var(--secondary); font-weight:500;">Currently Working</span>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted);">Absent</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center; padding: 2rem;">No attendance records found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
