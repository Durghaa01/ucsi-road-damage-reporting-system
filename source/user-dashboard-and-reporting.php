<?php
session_start();
// Connect to database
require_once '../config/db_connect.php';
// Allow only logged-in users with user role to access this page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header('Location: ../login.php?error=unauthorized');
    exit();
}
?>

<?php
// Count all active campus reports for the dashboard road status meter
$campusActiveReports = 0;

$campusHealthQuery = "
    SELECT COUNT(*) AS active_count 
    FROM reports 
    WHERE status IN ('pending approval', 'assigned', 'in progress')
";

$campusHealthResult = mysqli_query($conn, $campusHealthQuery);

if ($campusHealthResult) {
    $campusHealthRow = mysqli_fetch_assoc($campusHealthResult);
    $campusActiveReports = (int)$campusHealthRow['active_count'];
}

$campusHealthStatus = "Stable";
$campusHealthColor = "#22c55e";
$campusHealthMessage = "No major road issues are currently highlighted.";

if ($campusActiveReports <= 2) {
    $campusHealthStatus = "Stable";
    $campusHealthColor = "#22c55e";
    $campusHealthMessage = "No major road issues are currently highlighted.";
} elseif ($campusActiveReports <= 5) {
    $campusHealthStatus = "Attention Needed";
    $campusHealthColor = "#f59e0b";
    $campusHealthMessage = "Several active road reports need attention.";
} else {
    $campusHealthStatus = "Critical";
    $campusHealthColor = "#ef4444";
    $campusHealthMessage = "Multiple active road reports require urgent review.";
}
?>

<?php
// Get current user's report counts and report list for My Reports tab
$user_id = $_SESSION['user_id'] ?? ($_SESSION['id'] ?? 0);

$statusCounts = [
    'pending' => 0,
    'assigned' => 0,
    'progress' => 0,
    'resolved' => 0,
    'invalid' => 0
];

$statusQuery = "
    SELECT status, COUNT(*) AS count 
    FROM reports 
    WHERE user_id = $user_id 
    GROUP BY status
";

$statusResult = mysqli_query($conn, $statusQuery);

if ($statusResult) {
    while ($row = mysqli_fetch_assoc($statusResult)) {
        $status = strtolower($row['status']);

        if ($status === 'pending approval') {
            $statusCounts['pending'] = $row['count'];
        } elseif ($status === 'assigned') {
            $statusCounts['assigned'] = $row['count'];
        } elseif ($status === 'in progress') {
            $statusCounts['progress'] = $row['count'];
        } elseif ($status === 'resolved') {
            $statusCounts['resolved'] = $row['count'];
        } elseif ($status === 'invalid') {
            $statusCounts['invalid'] = $row['count'];
        }
    }
}

$userReportsQuery = "
    SELECT r.*, c.name AS category_name
    FROM reports r
    LEFT JOIN categories c ON r.category_id = c.id
    WHERE r.user_id = $user_id
    ORDER BY r.created_at DESC
";

$userReportsResult = mysqli_query($conn, $userReportsQuery);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - UCSI Road Detection System</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/student.css?v=<?php echo filemtime('../assets/css/student.css'); ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>


    <div class="portal-layout">

    <aside class="portal-sidebar">
        <div class="sidebar-brand">
            <h2>UCSI <span>Road Damage Reporting System</span></h2>
        </div>

        <nav class="sidebar-menu">
    <button type="button" class="sidebar-link active" data-tab="dashboardTab">
        <i class="fa-solid fa-bolt"></i>
        Dashboard
    </button>

    <button type="button" class="sidebar-link" data-tab="newReportTab">
        <i class="fa-solid fa-file-lines"></i>
        New Report Submission
    </button>

    <button type="button" class="sidebar-link" data-tab="myReportsTab">
        <i class="fa-solid fa-folder-open"></i>
        My Reports
    </button>
</nav>

        <a href="#" class="sidebar-logout" id="openLogoutModal">
    <i class="fa-solid fa-arrow-right-from-bracket"></i>
    Log Out
</a>
    </aside>


    <main class="portal-content">
        <!-- Dashboard Tab -->
        <section id="dashboardTab" class="tab-panel active">
            
        <div class="welcome-card dashboard-health-card">
    <div class="health-header">
        <div>

            <h2>Welcome</h2>
            <p class="eyebrow-text">To UCSI Road Damage Reporting System</p>
            <p>
                This portal allows UCSI students and staff to report road works, road damage,
                and road safety issues within UCSI KL Campus. Each report helps the campus team
                identify unsafe road conditions faster through photo evidence, description, and
                accurate map location.
            </p>
        </div>

       <div class="health-meter">
    <div class="health-circle" style="--health-color: <?php echo $campusHealthColor; ?>;">
        <span><?php echo $campusHealthStatus; ?></span>
    </div>

    <h3>Current UCSI Road Status</h3>
    <p>
        <?php echo $campusHealthMessage; ?>
    </p>
</div>
    </div>
    <div class="dashboard-section-title">
    <h3>Smart Report Essentials</h3>
    <p>Accurate location, clear evidence, and complete details help turn each report into useful campus action.</p>
</div>
    <div class="system-check-grid">
        <div class="system-check-card">
            <i class="fa-solid fa-map-location-dot"></i>
            <h3>Campus Boundary</h3>
            <p>Reports are accepted only within the UCSI KL Campus area.</p>
        </div>

        <div class="system-check-card">
            <i class="fa-solid fa-camera"></i>
            <h3>Photo Evidence</h3>
            <p>Users must upload a clear photo to support the report.</p>
        </div>

        <div class="system-check-card">
            <i class="fa-solid fa-location-crosshairs"></i>
            <h3>Location Pinpoint</h3>
            <p>The issue location must be selected accurately on the map.</p>
        </div>

        <div class="system-check-card">
            <i class="fa-solid fa-clipboard-check"></i>
            <h3>Report Review</h3>
            <p>Submitted reports can be reviewed and tracked through the system.</p>
        </div>
    </div>
</div>

            
        </section>

        <!-- New Report Submission Tab -->
        <section id="newReportTab" class="tab-panel">
            <section class="report-section">
                <div class="section-heading">
                    <h2>SUBMIT ROAD ISSUE REPORT</h2>
                    <p>
                        Select issue category, provide issue details, upload photo evidences, and mark the location for the report submission.
                    </p>
                </div>

                <form class="report-form" id="reportForm" novalidate>
                    <div class="form-group">
                        <label for="category"><b>Issue Category</b></label>
                        <select id="category" name="category" required>
                            <option value="">Select</option>
                            <option value="pothole">Pothole</option>
                            <option value="damaged_surface">Road Crack / Damaged Road Surface</option>
                            <option value="road_works">Road Works / Construction</option>
                            <option value="road_closure">Temporary Road Closure</option>
                            <option value="traffic_sign">Damaged Traffic Sign</option>
                            <option value="pedestrian_crossing">Damaged Pedestrian Crossing</option>
                            <option value="unsafe_condition">Unsafe Road Condition</option>
                            <option value="flooded_road">Flooded Road</option>
                            <option value="fallen_tree">Fallen Tree / Road Blockage</option>
                            <option value="obstacle">Obstacle on Road</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="description"><b>Issue Description</b></label>
                        <textarea 
                        id="description" 
                        name="description" 
                        rows="4"
                        maxlength="300"
                        placeholder="Describe the road issue, location details, severity, or possible safety risk..."
                        required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="photo"><b>Upload Photo Evidence</b></label>
                       <input 
                        type="file" 
                        id="photo" 
                        name="photo[]" 
                        accept="image/*" 
                        multiple 
                        required
                    >

                    <small>
                        Select up to 6 photos. Maximum 10MB per photo.
                    </small>

                    <div class="selected-photo-info" id="selectedPhotoInfo">
                        No photos selected.
                    </div>
                    </div>

                    <div class="form-group">
                        <label><b>Mark Issue Location</b></label>

                        <div class="map-container">
                            <div id="map"></div>
                        </div><br>

                        <p class="instruction">
                            <strong>Instructions:</strong><br>
                            To zoom in/out, use the +/- buttons or scroll wheel.<br>
                            You can switch between Street Map and Satellite View using the layer control on the top right of the map.
                        </p>
                    </div>

                    <input type="hidden" id="latitude" name="latitude">
                    <input type="hidden" id="longitude" name="longitude">

                    <div class="location-info">
                        <p><strong>Selected Latitude:</strong> <span id="latitudeDisplay">Not selected</span></p>
                        <p><strong>Selected Longitude:</strong> <span id="longitudeDisplay">Not selected</span></p>
                    </div>

                    <button type="submit" class="submit-btn">Submit Report</button>
                </form>
            </section>
        </section>

        <!-- My Reports Tab -->
        <section id="myReportsTab" class="tab-panel">
    <section class="reports-section">

        <div class="section-heading reports-main-heading">
            <h2>MY REPORTS</h2>
        <p>Track the status of your submitted road works and damage reports.</p>
    </div>

    <div class="status-grid">
        <div class="status-card pending">
            <span class="status-number"><?php echo $statusCounts['pending']; ?></span>
            <p>Pending Approval</p>
        </div>

        <div class="status-card assigned">
            <span class="status-number"><?php echo $statusCounts['assigned']; ?></span>
            <p>Assigned</p>
        </div>

        <div class="status-card progress">
            <span class="status-number"><?php echo $statusCounts['progress']; ?></span>
            <p>In Progress</p>
        </div>

        <div class="status-card resolved">
            <span class="status-number"><?php echo $statusCounts['resolved']; ?></span>
            <p>Resolved</p>
        </div>

        <div class="status-card invalid">
            <span class="status-number"><?php echo $statusCounts['invalid']; ?></span>
            <p>Invalid</p>
        </div>
    </div>

    <div class="reports-list-card">
        <div class="reports-list-heading">
            <h3>Reports List</h3>
            <p>View the details and latest status of each submitted report.</p>
        </div>

        <div class="reports-table-wrapper">
            <table class="reports-table">
                <thead>
                    <tr>
                        <th>Report ID</th>
                        <th>Category</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Date Submitted</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
    <?php if ($userReportsResult && mysqli_num_rows($userReportsResult) > 0): ?>
        <?php while ($report = mysqli_fetch_assoc($userReportsResult)): ?>
            <tr>
                <td>#RPT-<?php echo htmlspecialchars($report['id']); ?></td>
                <td><?php echo htmlspecialchars($report['category_name'] ?? 'Unknown'); ?></td>
                <td>
                    <?php echo htmlspecialchars($report['lat']); ?>,
                    <?php echo htmlspecialchars($report['lng']); ?>
                </td>
                <td><?php echo htmlspecialchars(ucwords($report['status'])); ?></td>
                <td><?php echo htmlspecialchars($report['created_at']); ?></td>
                <td>
                    <button type="button" class="view-report-btn">
                        View
                    </button>
                </td>
            </tr>
        <?php endwhile; ?>
    <?php else: ?>
        <tr>
            <td colspan="6" class="empty-state">
                No reports submitted yet. Submit a new report using the New Report Submission tab.
            </td>
        </tr>
    <?php endif; ?>
</tbody>
            </table>
        </div>
    </div>

    </section>
</section>
    </main>
</div>
<!-- Logout confirmation modal -->
<div class="logout-modal-overlay" id="logoutModal">
    <div class="logout-modal-box">
        <div class="logout-modal-icon">
    !
</div>

        <h2>Are you sure you want to log out?</h2>

        <div class="logout-modal-actions">
            <a href="../api/auth_logout.php" class="confirm-logout-btn">
                Log Out
            </a>

            <button type="button" class="cancel-logout-btn" id="closeLogoutModal">
                No
            </button>
        </div>
    </div>
</div>
<!-- Form alert modal for upload and validation messages -->
<div class="upload-alert-overlay" id="uploadAlertModal">
    <div class="upload-alert-box">
        <div class="upload-alert-icon">
            !
        </div>

        <h2>Upload Error</h2>

        <p id="uploadAlertMessage">
            Please check your uploaded photos.
        </p>

        <button type="button" class="upload-alert-btn" id="closeUploadAlert">
            OK
        </button>
    </div>
</div>

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin="">
</script>


<script src="../assets/js/map.js?v=<?php echo filemtime('../assets/js/map.js'); ?>"></script>
<!-- Report form validation and photo upload handling -->
<script>
    const dashboardReportForm =
        document.getElementById("reportForm");

    const photoInput =
        document.getElementById("photo");

    const selectedPhotoInfo =
        document.getElementById("selectedPhotoInfo");

    const maxPhotos = 6;
    const maxPhotoSize = 10 * 1024 * 1024;
    const uploadAlertModal =
    document.getElementById("uploadAlertModal");

const uploadAlertMessage =
    document.getElementById("uploadAlertMessage");

const closeUploadAlert =
    document.getElementById("closeUploadAlert");

function showUploadAlert(message) {
    uploadAlertMessage.textContent = message;
    uploadAlertModal.classList.add("active");
    document.body.classList.add("modal-open");
}

closeUploadAlert.addEventListener("click", function () {
    uploadAlertModal.classList.remove("active");
    document.body.classList.remove("modal-open");
});

uploadAlertModal.addEventListener("click", function (event) {
    if (event.target === uploadAlertModal) {
        uploadAlertModal.classList.remove("active");
        document.body.classList.remove("modal-open");
    }
});

    let selectedPhotoFiles = [];

    function updatePhotoInputFiles() {
        const dataTransfer = new DataTransfer();

        selectedPhotoFiles.forEach(function (file) {
            dataTransfer.items.add(file);
        });

        photoInput.files = dataTransfer.files;
    }

    function displaySelectedPhotos() {
        if (selectedPhotoFiles.length === 0) {
            selectedPhotoInfo.textContent = "No photos selected.";
            return;
        }

        let photoList =
            `<strong>${selectedPhotoFiles.length} photo(s) selected:</strong><ul>`;

        selectedPhotoFiles.forEach(function (file, index) {
            photoList += `
                <li>
                    ${file.name}
                    <button type="button" class="remove-photo-btn" data-index="${index}">
                        Remove
                    </button>
                </li>
            `;
        });

        photoList += "</ul>";
        selectedPhotoInfo.innerHTML = photoList;

        document.querySelectorAll(".remove-photo-btn").forEach(function (button) {
            button.addEventListener("click", function () {
                const index = parseInt(button.getAttribute("data-index"));
                selectedPhotoFiles.splice(index, 1);
                updatePhotoInputFiles();
                displaySelectedPhotos();
            });
        });
    }

    photoInput.addEventListener("change", function () {
        const newPhotos = Array.from(photoInput.files);

        for (let i = 0; i < newPhotos.length; i++) {
            if (!newPhotos[i].type.startsWith("image/")) {
                showUploadAlert("Only image files are allowed.");
                photoInput.value = "";
                return;
            }

            if (newPhotos[i].size > maxPhotoSize) {
               showUploadAlert("Each photo must be 10MB or below.");
                photoInput.value = "";
                return;
            }
        }

        if (selectedPhotoFiles.length + newPhotos.length > maxPhotos) {
            showUploadAlert("You can upload a maximum of 6 photos only.");
            photoInput.value = "";
            return;
        }

        selectedPhotoFiles = selectedPhotoFiles.concat(newPhotos);

        updatePhotoInputFiles();
        displaySelectedPhotos();
    });

    dashboardReportForm.addEventListener(
        "submit",
        function (event) {
            event.preventDefault();

            const category =
    document.getElementById("category").value;

const description =
    document.getElementById("description").value.trim();

const latitude =
    document.getElementById("latitude").value;

const longitude =
    document.getElementById("longitude").value;

            if (!category) {
    showUploadAlert("Please select an issue category.");
    return;
}

if (!description) {
    showUploadAlert("Please enter the issue description.");
    return;
}

if (selectedPhotoFiles.length === 0) {
    showUploadAlert("Please upload at least one photo.");
    return;
}

if (!latitude || !longitude) {
    showUploadAlert("Please select a valid location inside the campus reporting area.");
    return;
}

            const formData = new FormData(dashboardReportForm);
const submitBtn = dashboardReportForm.querySelector(".submit-btn");

submitBtn.disabled = true;
submitBtn.textContent = "Submitting...";

fetch("../api/submit_report.php", {
    method: "POST",
    body: formData
})
.then(function (response) {
    return response.json();
})
.then(function (data) {
    if (data.success) {
        showUploadAlert(data.message);

        dashboardReportForm.reset();

        selectedPhotoFiles = [];
        updatePhotoInputFiles();
        displaySelectedPhotos();

        document.getElementById("latitudeDisplay").textContent = "Not selected";
        document.getElementById("longitudeDisplay").textContent = "Not selected";
    } else {
        showUploadAlert("Error: " + data.message);
    }
})
.catch(function (error) {
    showUploadAlert("Network error. Please check your connection and try again.");
    console.error("Submit error:", error);
})
.finally(function () {
    submitBtn.disabled = false;
    submitBtn.textContent = "Submit Report";
});
        }
    );
</script>
<!-- Sidebar tab switching and map resize handling -->
<script>
    const sidebarLinks = document.querySelectorAll(".sidebar-link");
    const tabPanels = document.querySelectorAll(".tab-panel");

    sidebarLinks.forEach(function (link) {
        link.addEventListener("click", function () {
            const selectedTab = link.getAttribute("data-tab");

            sidebarLinks.forEach(function (item) {
                item.classList.remove("active");
            });

            tabPanels.forEach(function (panel) {
                panel.classList.remove("active");
            });

            link.classList.add("active");
            document.getElementById(selectedTab).classList.add("active");

            if (selectedTab === "newReportTab" && typeof map !== "undefined") {
                setTimeout(function () {
                    map.invalidateSize();
                }, 100);
            }
        });
    });
</script>
<!-- Logout modal open and close handling -->
<script>
    const openLogoutModal = document.getElementById("openLogoutModal");
    const closeLogoutModal = document.getElementById("closeLogoutModal");
    const logoutModal = document.getElementById("logoutModal");

    openLogoutModal.addEventListener("click", function (event) {
        event.preventDefault();
        logoutModal.classList.add("active");
        document.body.classList.add("modal-open");
    });

    closeLogoutModal.addEventListener("click", function () {
        logoutModal.classList.remove("active");
        document.body.classList.remove("modal-open");
    });

    logoutModal.addEventListener("click", function (event) {
        if (event.target === logoutModal) {
            logoutModal.classList.remove("active");
            document.body.classList.remove("modal-open");
        }
    });
</script>
</body>
</html>
