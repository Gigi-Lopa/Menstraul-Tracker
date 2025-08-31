<?php
session_start();
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$page_title = "Cycle Setup";
$errors = [];
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $last_period = $_POST['last_period'];
    $cycle_length = $_POST['cycle_length'];
    $period_length = $_POST['period_length'];
    
    if (empty($last_period)) {
        $errors[] = "Last period date is required";
    }
    
    if (empty($cycle_length)) {
        $errors[] = "Cycle length is required";
    }
    
    if (empty($period_length)) {
        $errors[] = "Period length is required";
    }
    
    if (empty($errors)) {
        $user_id = $_SESSION['user_id'];
        
        $stmt = $conn->prepare("SELECT id FROM cycle_settings WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE cycle_settings SET last_period = ?, cycle_length = ?, period_length = ? WHERE user_id = ?");
            $stmt->bind_param("siii", $last_period, $cycle_length, $period_length, $user_id);
        } else {
            $stmt = $conn->prepare("INSERT INTO cycle_settings (user_id, last_period, cycle_length, period_length) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isii", $user_id, $last_period, $cycle_length, $period_length);
        }
        
        if ($stmt->execute()) {
            $success_message = "Cycle settings saved successfully!";
            
            header("refresh:2;url=dashboard.php");
        } else {
            $errors[] = "Failed to save cycle settings. Please try again.";
        }
    }
}

include_once 'includes/header.php';
?>

<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-body p-4">
                    <h2 class="text-center mb-4">Set Up Your Cycle</h2>
                    <p class="text-center text-muted mb-4">Help us understand your cycle to provide accurate predictions</p>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($success_message)): ?>
                        <div class="alert alert-success">
                            <?php echo $success_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST">
                        <div class="mb-3">
                            <label for="last_period" class="form-label">First Day of Last Period</label>
                            <input type="date" class="form-control" id="last_period" name="last_period" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="cycle_length" class="form-label">Average Cycle Length (days)</label>
                            <select class="form-select" id="cycle_length" name="cycle_length" required>
                                <option value="" selected disabled>Select cycle length</option>
                                <?php for ($i = 21; $i <= 35; $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?> days</option>
                                <?php endfor; ?>
                            </select>
                            <div class="form-text">The average cycle length is 28 days, but can range from 21 to 35 days</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="period_length" class="form-label">Average Period Length (days)</label>
                            <select class="form-select" id="period_length" name="period_length" required>
                                <option value="" selected disabled>Select period length</option>
                                <?php for ($i = 2; $i <= 10; $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?> days</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Save and Continue</button>
                        </div>
                    </form>
                    
                    <div class="text-center mt-3">
                        <p class="text-muted">You can always update this information later in your profile settings</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include_once 'includes/footer.php'; ?>
