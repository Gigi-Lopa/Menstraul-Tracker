<?php
session_start();
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$page_title = "Dashboard";
$user_id = $_SESSION['user_id'];

$cycle_data = getCycleData($user_id);

if (!$cycle_data) {
    header("Location: cycle_setup.php");
    exit();
}

$cycle_phases = calculateCyclePhases(
    $cycle_data['last_period'],
    $cycle_data['cycle_length'],
    $cycle_data['period_length']
);

include_once 'includes/header.php';
?>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Dashboard</h1>
        <div>
            <button type="button" class="btn btn-outline-secondary me-2" data-bs-toggle="modal" data-bs-target="#notificationsModal">
                <i class="bi bi-bell me-1"></i> Notifications
            </button>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#logPeriodModal">
                <i class="bi bi-plus-lg me-1"></i> Log Period
            </button>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Cycle Day Card -->
        <div class="col-md-6 col-lg-3">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h5 class="card-title text-muted mb-0">Cycle Day</h5>
                        <i class="bi bi-calendar-date text-muted"></i>
                    </div>
                    <h2 class="display-5 fw-bold mb-0">Day <?php echo $cycle_phases['current_cycle_day']; ?></h2>
                    <p class="text-muted">of <?php echo $cycle_data['cycle_length']; ?> day cycle</p>
                </div>
            </div>
        </div>
        
        <!-- Current Phase Card -->
        <div class="col-md-6 col-lg-3">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h5 class="card-title text-muted mb-0">Current Phase</h5>
                        <span class="badge rounded-pill <?php 
                            echo $cycle_phases['is_period'] ? 'bg-danger' : 
                                ($cycle_phases['is_ovulation'] ? 'bg-purple' : 
                                    ($cycle_phases['is_fertile'] ? 'bg-primary' : 'bg-success')); 
                        ?>">&nbsp;</span>
                    </div>
                    <h2 class="display-6 fw-bold mb-0">
                        <?php 
                            echo $cycle_phases['is_period'] ? 'Period' : 
                                ($cycle_phases['is_ovulation'] ? 'Ovulation' : 
                                    ($cycle_phases['is_fertile'] ? 'Fertile Window' : 'Luteal Phase')); 
                        ?>
                    </h2>
                    <p class="text-muted">
                        <?php 
                            if ($cycle_phases['is_period']) {
                                echo ($cycle_data['period_length'] - $cycle_phases['current_cycle_day'] + 1) . ' days remaining';
                            } elseif ($cycle_phases['is_fertile']) {
                                echo 'Higher chance of pregnancy';
                            } else {
                                echo 'Lower chance of pregnancy';
                            }
                        ?>
                    </p>
                </div>
            </div>
        </div>
        
        <!-- Next Period Card -->
        <div class="col-md-6 col-lg-3">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h5 class="card-title text-muted mb-0">Next Period</h5>
                        <i class="bi bi-bell text-muted"></i>
                    </div>
                    <h2 class="display-5 fw-bold mb-0"><?php echo $cycle_phases['days_until_next_period']; ?> Days</h2>
                    <p class="text-muted">Expected on <?php echo date('M j, Y', strtotime($cycle_phases['next_period'])); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Fertility Card -->
        <div class="col-md-6 col-lg-3">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h5 class="card-title text-muted mb-0">Fertility</h5>
                        <span class="badge rounded-pill <?php echo $cycle_phases['is_fertile'] ? 'bg-primary' : 'bg-success'; ?>">&nbsp;</span>
                    </div>
                    <h2 class="display-6 fw-bold mb-0"><?php echo $cycle_phases['is_fertile'] ? 'Fertile' : 'Not Fertile'; ?></h2>
                    <p class="text-muted"><?php echo $cycle_phases['is_fertile'] ? 'Higher chance of pregnancy' : 'Lower chance of pregnancy'; ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row g-4 mt-2">
        <!-- Cycle Visualization -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Cycle Visualization</h5>
                </div>
                <div class="card-body">
                    <canvas id="cycleChart" height="250"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Cycle Phases -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Cycle Phases</h5>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <div class="d-flex justify-content-between text-muted small mb-1">
                            <span>Day 1</span>
                            <span>Day <?php echo $cycle_data['cycle_length']; ?></span>
                        </div>
                        <div class="progress mb-1" style="height: 8px;">
                            <div class="progress-bar bg-danger" role="progressbar" style="width: <?php echo ($cycle_data['period_length'] / $cycle_data['cycle_length']) * 100; ?>%" aria-valuenow="<?php echo $cycle_data['period_length']; ?>" aria-valuemin="0" aria-valuemax="<?php echo $cycle_data['cycle_length']; ?>"></div>
                            <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo ((14 - $cycle_data['period_length']) / $cycle_data['cycle_length']) * 100; ?>%" aria-valuenow="<?php echo 14 - $cycle_data['period_length']; ?>" aria-valuemin="0" aria-valuemax="<?php echo $cycle_data['cycle_length']; ?>"></div>
                            <div class="progress-bar bg-purple" role="progressbar" style="width: <?php echo (1 / $cycle_data['cycle_length']) * 100; ?>%" aria-valuenow="1" aria-valuemin="0" aria-valuemax="<?php echo $cycle_data['cycle_length']; ?>"></div>
                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo (($cycle_data['cycle_length'] - 15) / $cycle_data['cycle_length']) * 100; ?>%" aria-valuenow="<?php echo $cycle_data['cycle_length'] - 15; ?>" aria-valuemin="0" aria-valuemax="<?php echo $cycle_data['cycle_length']; ?>"></div>
                        </div>
                        <div class="d-flex justify-content-between text-muted small">
                            <span>Current Day: <?php echo $cycle_phases['current_cycle_day']; ?></span>
                            <span><?php echo round(($cycle_phases['current_cycle_day'] / $cycle_data['cycle_length']) * 100); ?>% of cycle</span>
                        </div>
                    </div>
                    
                    <div class="row text-center g-2 mb-4">
                        <div class="col-3">
                            <div class="p-2">
                                <span class="d-block rounded-circle bg-danger mx-auto mb-1" style="width: 12px; height: 12px;"></span>
                                <span class="d-block small fw-bold">Period</span>
                                <span class="d-block small text-muted">Days 1-<?php echo $cycle_data['period_length']; ?></span>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="p-2">
                                <span class="d-block rounded-circle bg-success mx-auto mb-1" style="width: 12px; height: 12px;"></span>
                                <span class="d-block small fw-bold">Follicular</span>
                                <span class="d-block small text-muted">Days <?php echo $cycle_data['period_length'] + 1; ?>-14</span>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="p-2">
                                <span class="d-block rounded-circle bg-purple mx-auto mb-1" style="width: 12px; height: 12px;"></span>
                                <span class="d-block small fw-bold">Ovulation</span>
                                <span class="d-block small text-muted">~Day 14</span>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="p-2">
                                <span class="d-block rounded-circle bg-primary mx-auto mb-1" style="width: 12px; height: 12px;"></span>
                                <span class="d-block small fw-bold">Luteal</span>
                                <span class="d-block small text-muted">Days 15-<?php echo $cycle_data['cycle_length']; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="list-group list-group-flush">
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="fw-medium">Current Phase:</span>
                            <span>
                                <?php 
                                    echo $cycle_phases['is_period'] ? 'Period' : 
                                        ($cycle_phases['is_ovulation'] ? 'Ovulation' : 
                                            ($cycle_phases['is_fertile'] ? 'Fertile Window' : 'Luteal Phase')); 
                                ?>
                            </span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="fw-medium">Fertility Status:</span>
                            <span><?php echo $cycle_phases['is_fertile'] ? 'Higher chance of pregnancy' : 'Lower chance of pregnancy'; ?></span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="fw-medium">Next Period:</span>
                            <span><?php echo date('M j, Y', strtotime($cycle_phases['next_period'])); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Log Period Modal -->
    <div class="modal fade" id="logPeriodModal" tabindex="-1" aria-labelledby="logPeriodModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="logPeriodModalLabel">Log Period</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="log_period.php" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" required>
                        </div>
                        <div class="mb-3">
                            <label for="flow" class="form-label">Flow Intensity</label>
                            <select class="form-select" id="flow" name="flow" required>
                                <option value="" selected disabled>Select flow intensity</option>
                                <option value="light">Light</option>
                                <option value="medium">Medium</option>
                                <option value="heavy">Heavy</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="symptoms" class="form-label">Symptoms</label>
                            <textarea class="form-control" id="symptoms" name="symptoms" rows="3" placeholder="Describe any symptoms you're experiencing..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Notifications Modal -->
    <div class="modal fade" id="notificationsModal" tabindex="-1" aria-labelledby="notificationsModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="notificationsModalLabel">Notifications</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="list-group list-group-flush">
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Period Coming Soon</h6>
                                <small class="text-muted">2 days ago</small>
                            </div>
                            <p class="mb-1">Your next period is expected to start in <?php echo $cycle_phases['days_until_next_period']; ?> days.</p>
                        </div>
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">Ovulation Day</h6>
                                <small class="text-muted">5 days ago</small>
                            </div>
                            <p class="mb-1">Today is your estimated ovulation day.</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Cycle Chart
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('cycleChart').getContext('2d');
    
    // Generate data for the chart
    const generateChartData = () => {
        const data = [];
        const cycleLength = <?php echo $cycle_data['cycle_length']; ?>;
        const periodLength = <?php echo $cycle_data['period_length']; ?>;
        const currentDay = <?php echo $cycle_phases['current_cycle_day']; ?>;
        
        for (let day = 1; day <= cycleLength; day++) {
            let hormoneLevel = 0;
            let phase = "";
            let color = "";
            
            // Period phase
            if (day <= periodLength) {
                hormoneLevel = 10 + day * 5;
                phase = "Period";
                color = "#dc3545"; // danger
            }
            // Follicular phase
            else if (day <= cycleLength / 2) {
                hormoneLevel = 30 + (day - periodLength) * 10;
                phase = "Follicular";
                color = "#198754"; // success
            }
            // Ovulation
            else if (day === Math.floor(cycleLength / 2)) {
                hormoneLevel = 100;
                phase = "Ovulation";
                color = "#6f42c1"; // purple
            }
            // Luteal phase
            else {
                hormoneLevel = 100 - (day - Math.floor(cycleLength / 2)) * 5;
                phase = "Luteal";
                color = "#0d6efd"; // primary
            }
            
            data.push({
                day,
                hormoneLevel,
                phase,
                color,
                isCurrent: day === currentDay
            });
        }
        
        return data;
    };
    
    const chartData = generateChartData();
    
    // Prepare data for Chart.js
    const labels = chartData.map(item => `Day ${item.day}`);
    const hormoneLevels = chartData.map(item => item.hormoneLevel);
    const backgroundColors = chartData.map(item => item.color);
    const borderColors = chartData.map(item => item.color);
    
    // Create chart
    const cycleChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Hormone Levels',
                data: hormoneLevels,
                backgroundColor: 'rgba(13, 110, 253, 0.2)',
                borderColor: '#0d6efd',
                borderWidth: 2,
                tension: 0.4,
                fill: true,
                pointBackgroundColor: chartData.map(item => item.isCurrent ? '#dc3545' : item.color),
                pointBorderColor: chartData.map(item => item.isCurrent ? '#dc3545' : item.color),
                pointRadius: chartData.map(item => item.isCurrent ? 6 : 3),
                pointHoverRadius: chartData.map(item => item.isCurrent ? 8 : 5)
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        title: function(tooltipItems) {
                            const index = tooltipItems[0].dataIndex;
                            return `Day ${chartData[index].day}`;
                        },
                        label: function(context) {
                            const index = context.dataIndex;
                            return `${chartData[index].phase} Phase`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'Hormone Level'
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Cycle Day'
                    }
                }
            }
        }
    });
});
</script>

<?php include_once 'includes/footer.php'; ?>
