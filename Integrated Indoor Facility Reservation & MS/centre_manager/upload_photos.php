<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
requireRole(['CentreManager']);

$user_id = getUserId();
$database = new Database();
$db = $database->getConnection();

// Get centre manager's centre
$centre_query = "SELECT * FROM indoor_centres WHERE manager_id = :manager_id";
$centre_stmt = $db->prepare($centre_query);
$centre_stmt->bindParam(':manager_id', $user_id);
$centre_stmt->execute();
$my_centre = $centre_stmt->fetch(PDO::FETCH_ASSOC);

if (!$my_centre) {
    header('Location: dashboard.php');
    exit();
}

$centre_id = $my_centre['centre_id'];
$message = '';
$message_type = '';

// Handle photo upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['photos'])) {
    $upload_dir = '../assets/images/centres/';
    
    // Create directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $uploaded_photos = [];
    $files = $_FILES['photos'];
    
    for ($i = 0; $i < count($files['name']); $i++) {
        if ($files['error'][$i] == 0) {
            $file_name = $files['name'][$i];
            $file_tmp = $files['tmp_name'][$i];
            $file_size = $files['size'][$i];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            // Validate file type
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array($file_ext, $allowed_types)) {
                // Validate file size (max 5MB)
                if ($file_size <= 5000000) {
                    $new_filename = 'centre_' . $centre_id . '_' . time() . '_' . $i . '.' . $file_ext;
                    $target_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($file_tmp, $target_path)) {
                        $uploaded_photos[] = 'assets/images/centres/' . $new_filename;
                    }
                }
            }
        }
    }
    
    if (!empty($uploaded_photos)) {
        // Update photos in database
        $current_photos = $my_centre['photos'] ? explode(',', $my_centre['photos']) : [];
        $all_photos = array_merge($current_photos, $uploaded_photos);
        $photos_string = implode(',', array_filter($all_photos));
        
        $update_query = "UPDATE indoor_centres SET photos = :photos WHERE centre_id = :centre_id";
        $stmt = $db->prepare($update_query);
        $stmt->bindParam(':photos', $photos_string);
        $stmt->bindParam(':centre_id', $centre_id);
        
        if ($stmt->execute()) {
            $message = count($uploaded_photos) . ' photo(s) uploaded successfully!';
            $message_type = 'success';
            // Refresh centre data
            $centre_stmt->execute();
            $my_centre = $centre_stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $message = 'Failed to update photos in database.';
            $message_type = 'danger';
        }
    } else {
        $message = 'No valid photos were uploaded. Please check file format and size.';
        $message_type = 'warning';
    }
}

// Handle photo deletion
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $photo_to_delete = $_GET['delete'];
    $current_photos = $my_centre['photos'] ? explode(',', $my_centre['photos']) : [];
    
    // Remove photo from array
    $updated_photos = array_filter($current_photos, function($photo) use ($photo_to_delete) {
        return trim($photo) !== trim($photo_to_delete);
    });
    
    $photos_string = implode(',', $updated_photos);
    
    $update_query = "UPDATE indoor_centres SET photos = :photos WHERE centre_id = :centre_id";
    $stmt = $db->prepare($update_query);
    $stmt->bindParam(':photos', $photos_string);
    $stmt->bindParam(':centre_id', $centre_id);
    
    if ($stmt->execute()) {
        // Delete actual file
        $file_path = '../' . $photo_to_delete;
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        $message = 'Photo deleted successfully!';
        $message_type = 'success';
        // Refresh centre data
        $centre_stmt->execute();
        $my_centre = $centre_stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $message = 'Failed to delete photo.';
        $message_type = 'danger';
    }
}

$current_photos = $my_centre['photos'] ? explode(',', $my_centre['photos']) : [];
$current_photos = array_filter($current_photos);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Photos - Indoor Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-home me-2"></i>Indoor Hub
            </a>
            
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-dashboard me-1"></i>Dashboard
                </a>
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user me-1"></i><?php echo htmlspecialchars(getUserName()); ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="fas fa-camera me-2"></i>Upload Centre Photos</h2>
                        <p class="text-muted mb-0">Centre: <strong><?php echo htmlspecialchars($my_centre['name']); ?></strong></p>
                    </div>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Upload Form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-upload me-2"></i>Upload New Photos</h5>
                    </div>
                    <div class="card-body">
                        <form action="" method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="photos" class="form-label">Select Photos</label>
                                <input type="file" class="form-control" id="photos" name="photos[]" multiple accept="image/*" required>
                                <div class="form-text">
                                    <i class="fas fa-info-circle me-1"></i>
                                    You can select multiple photos. Supported formats: JPG, JPEG, PNG, GIF. Max size: 5MB per photo.
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-upload me-2"></i>Upload Photos
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Current Photos -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-images me-2"></i>Current Photos (<?php echo count($current_photos); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($current_photos)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-images fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Photos Uploaded</h5>
                                <p class="text-muted">Upload photos of your centre to attract more customers.</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($current_photos as $photo): ?>
                                <?php $photo = trim($photo); ?>
                                <?php if ($photo): ?>
                                <div class="col-md-4 col-lg-3 mb-4">
                                    <div class="card">
                                        <img src="../<?php echo htmlspecialchars($photo); ?>" class="card-img-top" alt="Centre Photo" style="height: 200px; object-fit: cover;">
                                        <div class="card-body p-2">
                                            <div class="d-grid">
                                                <a href="?delete=<?php echo urlencode($photo); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this photo?')">
                                                    <i class="fas fa-trash me-1"></i>Delete
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
