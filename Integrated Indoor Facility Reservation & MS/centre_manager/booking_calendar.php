<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
requireRole(['CentreManager']);

$user_name = getUserName();
$user_id = getUserId();
$user_role = getUserRole();

$database = new Database();
$db = $database->getConnection();

// Get centre manager's centre
$centre_query = "SELECT * FROM indoor_centres WHERE manager_id = :manager_id";
$centre_stmt = $db->prepare($centre_query);
$centre_stmt->bindParam(':manager_id', $user_id);
$centre_stmt->execute();
$my_centre = $centre_stmt->fetch(PDO::FETCH_ASSOC);

if (!$my_centre) {
    die("You are not assigned to any centre. Please contact the administrator.");
}

$centre_id = $my_centre['centre_id'];
$centre = $my_centre;

// Get current month and year
$month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

// Calculate previous and next month
$prev_month = $month - 1;
$prev_year = $year;
if ($prev_month < 1) {
    $prev_month = 12;
    $prev_year--;
}

$next_month = $month + 1;
$next_year = $year;
if ($next_month > 12) {
    $next_month = 1;
    $next_year++;
}

// Get bookings for the current month
$start_date = date('Y-m-01', mktime(0, 0, 0, $month, 1, $year));
$end_date = date('Y-m-t', mktime(0, 0, 0, $month, 1, $year));

$stmt = $db->prepare("
    SELECT b.*, u.name as user_name, u.email as user_email,
           DATE(b.booking_datetime) as booking_date,
           TIME(b.booking_datetime) as booking_time,
           s.centre_id
    FROM bookings b 
    JOIN users u ON b.user_id = u.user_id 
    JOIN slots s ON b.slot_id = s.slot_id
    WHERE s.centre_id = ? AND DATE(b.booking_datetime) BETWEEN ? AND ?
    ORDER BY b.booking_datetime
");
$stmt->execute([$centre_id, $start_date, $end_date]);
$bookings = $stmt->fetchAll();

// Organize bookings by date
$calendar_bookings = [];
foreach ($bookings as $booking) {
    $date = $booking['booking_date'];
    if (!isset($calendar_bookings[$date])) {
        $calendar_bookings[$date] = [];
    }
    $calendar_bookings[$date][] = $booking;
}

// Get month name
$month_names = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];

// Calculate calendar data
$first_day = mktime(0, 0, 0, $month, 1, $year);
$title = $month_names[$month] . ' ' . $year;
$day_of_week = date('w', $first_day);
$days_in_month = date('t', $first_day);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Calendar - <?php echo htmlspecialchars($centre['name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .calendar-day {
            height: 120px;
            border: 1px solid #ddd;
            padding: 5px;
            position: relative;
            overflow-y: auto;
        }
        .calendar-day.today {
            background-color: #fff3cd;
        }
        .calendar-day.other-month {
            background-color: #f8f9fa;
            color: #6c757d;
        }
        .booking-item {
            font-size: 10px;
            margin-bottom: 2px;
            padding: 1px 3px;
            border-radius: 2px;
            cursor: pointer;
        }
        .booking-confirmed {
            background-color: #d4edda;
            color: #155724;
        }
        .booking-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        .booking-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        .booking-completed {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        .calendar-header {
            background-color: #0d6efd;
            color: white;
            padding: 10px;
            text-align: center;
            font-weight: bold;
        }
        .day-number {
            font-weight: bold;
            margin-bottom: 3px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 bg-dark text-white p-0">
                <div class="d-flex flex-column min-vh-100">
                    <div class="p-3">
                        <h5>Centre Manager</h5>
                        <small><?php echo htmlspecialchars($centre['name']); ?></small>
                    </div>
                    <nav class="nav flex-column p-3">
                        <a href="dashboard.php" class="nav-link text-white">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                        <a href="bookings.php" class="nav-link text-white">
                            <i class="fas fa-calendar me-2"></i>Bookings
                        </a>
                        <a href="booking_calendar.php" class="nav-link text-white active">
                            <i class="fas fa-calendar-alt me-2"></i>Calendar
                        </a>
                        <a href="trainers.php" class="nav-link text-white">
                            <i class="fas fa-users me-2"></i>Trainers
                        </a>
                        <a href="feedback.php" class="nav-link text-white">
                            <i class="fas fa-comments me-2"></i>Feedback
                        </a>
                        <a href="announcements.php" class="nav-link text-white">
                            <i class="fas fa-bullhorn me-2"></i>Announcements
                        </a>
                    </nav>
                    <div class="mt-auto p-3">
                        <a href="../logout.php" class="btn btn-outline-light btn-sm">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-10">
                <div class="container-fluid py-4">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2><i class="fas fa-calendar-alt me-2"></i>Booking Calendar</h2>
                        <div class="d-flex align-items-center gap-3">
                            <a href="?month=<?php echo $prev_month; ?>&year=<?php echo $prev_year; ?>" class="btn btn-outline-primary">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                            <h4 class="mb-0"><?php echo $title; ?></h4>
                            <a href="?month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>" class="btn btn-outline-primary">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Legend -->
                    <div class="row mb-3">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body py-2">
                                    <strong>Legend:</strong>
                                    <span class="booking-item booking-confirmed ms-3">Confirmed</span>
                                    <span class="booking-item booking-pending ms-2">Pending</span>
                                    <span class="booking-item booking-cancelled ms-2">Cancelled</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Calendar -->
                    <div class="card">
                        <div class="card-body p-0">
                            <table class="table table-bordered m-0">
                                <thead>
                                    <tr class="calendar-header">
                                        <th>Sunday</th>
                                        <th>Monday</th>
                                        <th>Tuesday</th>
                                        <th>Wednesday</th>
                                        <th>Thursday</th>
                                        <th>Friday</th>
                                        <th>Saturday</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $current_day = 1 - $day_of_week;
                                    $today = date('Y-m-d');
                                    
                                    for ($week = 0; $week < 6; $week++) {
                                        echo "<tr>";
                                        for ($day_of_week = 0; $day_of_week < 7; $day_of_week++) {
                                            $day = $current_day + ($week * 7) + $day_of_week;
                                            
                                            if ($day < 1 || $day > $days_in_month) {
                                                echo "<td class='calendar-day other-month'></td>";
                                            } else {
                                                $current_date = sprintf('%04d-%02d-%02d', $year, $month, $day);
                                                $is_today = ($current_date === $today) ? 'today' : '';
                                                
                                                echo "<td class='calendar-day $is_today'>";
                                                echo "<div class='day-number'>$day</div>";
                                                
                                                if (isset($calendar_bookings[$current_date])) {
                                                    foreach ($calendar_bookings[$current_date] as $booking) {
                                                        $status_class = 'booking-' . strtolower($booking['status']);
                                                        $time = date('H:i', strtotime($booking['booking_time']));
                                                        echo "<div class='booking-item $status_class' title='{$booking['user_name']} - {$booking['type']} - $time'>";
                                                        echo substr($booking['user_name'], 0, 10) . "... ($time)";
                                                        echo "</div>";
                                                    }
                                                }
                                                echo "</td>";
                                            }
                                        }
                                        echo "</tr>";
                                        
                                        // Break if we've covered all days of the month
                                        if ($day >= $days_in_month) break;
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Today's Bookings -->
                    <?php if (isset($calendar_bookings[$today])): ?>
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-calendar-day me-2"></i>Today's Bookings</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Time</th>
                                                    <th>Customer</th>
                                                    <th>Sport/Type</th>
                                                    <th>Status</th>
                                                    <th>Contact</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($calendar_bookings[$today] as $booking): ?>
                                                <tr>
                                                    <td><?php echo date('g:i A', strtotime($booking['booking_time'])); ?></td>
                                                    <td><?php echo htmlspecialchars($booking['user_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($booking['type']); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php 
                                                            echo $booking['status'] === 'Confirmed' ? 'success' : 
                                                                 ($booking['status'] === 'Pending' ? 'warning' : 'danger'); 
                                                        ?>">
                                                            <?php echo ucfirst($booking['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($booking['user_email']); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
