<?php
session_start();
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$page_title = "Analytics";
$user_id = $_SESSION['user_id'];

$cycle_data = getCycleData($user_id);

if (!$cycle_data) {
    header("Location: cycle_setup.php");
    exit();
}

$period_history = getPeriodHistory($user_id);

include_once 'includes/header.php';
?>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Analytics</h1>
    </div>
    
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white">
            <ul class="nav nav-tabs card-header-tabs" id="analyticsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="cycles-tab" data-bs-toggle="tab" data-bs-target="#cycles" type="button" role="tab" aria-controls="cycles" aria-selected="true">Cycle History</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="periods-tab" data-bs-toggle="tab" data-bs-target="#periods" type="button" role="tab" aria-controls="periods" aria-selected="false">Period History</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="symptoms-tab" data-bs-toggle="tab" data-bs-target="#symptoms" type="button" role="tab" aria-controls="symptoms" aria-selected="false">Symptoms</button>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content" id="analyticsTabsContent">
                <!-- Cycle History Tab -->
                <div class="tab-pane fade show active" id="cycles" role="tabpanel" aria-labelledby="cycles-tab">
                    <div class="row">
                        <div class="col-lg-8">
                            <h5>Cycle Length History</h5>
                            <p class="text-muted">Track how your cycle length has changed over time</p>
                            <div class="chart-container" style="position: relative; height:400px;">
                                <canvas id="cycleHistoryChart"></canvas>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="card mt-4 mt-lg-0">
                                <div class="card-body">
                                    <h5 class="card-title">Cycle Statistics</h5>
                                    <div class="list-group list-group-flush">
                                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <span>Average cycle length:</span>
                                            <span class="fw-bold">28.3 days</span>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <span>Shortest cycle:</span>
                                            <span class="fw-bold">27 days</span>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <span>Longest cycle:</span>
                                            <span class="fw-bold">30 days</span>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <span>Typical range:</span>
                                            <span class="fw-bold">21-35 days</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Period History Tab -->
                <div class="tab-pane fade" id="periods" role="tabpanel" aria-labelledby="periods-tab">
                    <div class="row">
                        <div class="col-lg-8">
                            <h5>Period Length History</h5>
                            <p class="text-muted">Track how your period length has changed over time</p>
                            <div class="chart-container" style="position: relative; height:400px;">
                                <canvas id="periodHistoryChart"></canvas>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="card mt-4 mt-lg-0">
                                <div class="card-body">
                                    <h5 class="card-title">Period Statistics</h5>
                                    <div class="list-group list-group-flush">
                                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <span>Average period length:</span>
                                            <span class="fw-bold">5 days</span>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <span>Shortest period:</span>
                                            <span class="fw-bold">4 days</span>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <span>Longest period:</span>
                                            <span class="fw-bold">6 days</span>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <span>Typical range:</span>
                                            <span class="fw-bold">3-7 days</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Symptoms Tab -->
                <div class="tab-pane fade" id="symptoms" role="tabpanel" aria-labelledby="symptoms-tab">
                    <div class="row">
                        <div class="col-lg-8">
                            <h5>Symptom Frequency</h5>
                            <p class="text-muted">Track which symptoms you experience most frequently</p>
                            <div class="chart-container" style="position: relative; height:400px;">
                                <canvas id="symptomsChart"></canvas>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="card mt-4 mt-lg-0">
                                <div class="card-body">
                                    <h5 class="card-title">Symptom Statistics</h5>
                                    <div class="list-group list-group-flush">
                                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <span>Most common symptom:</span>
                                            <span class="fw-bold">Cramps (75%)</span>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <span>Second most common:</span>
                                            <span class="fw-bold">Bloating (60%)</span>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <span>Third most common:</span>
                                            <span class="fw-bold">Fatigue (50%)</span>
                                        </div>
                                    </div>
                                    <p class="text-muted mt-3 small">Log your symptoms regularly for more accurate analytics</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Sample data for charts
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
    
    // Cycle Length History Chart
    const cycleCtx = document.getElementById('cycleHistoryChart').getContext('2d');
    const cycleHistoryChart = new Chart(cycleCtx, {
        type: 'line',
        data: {
            labels: months,
            datasets: [{
                label: 'Cycle Length (days)',
                data: [28, 29, 27, 28, 30, 28],
                backgroundColor: 'rgba(13, 110, 253, 0.2)',
                borderColor: '#0d6efd',
                borderWidth: 2,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: false,
                    min: 20,
                    max: 40,
                    title: {
                        display: true,
                        text: 'Days'
                    }
                }
            }
        }
    });
    
    // Period Length History Chart
    const periodCtx = document.getElementById('periodHistoryChart').getContext('2d');
    const periodHistoryChart = new Chart(periodCtx, {
        type: 'bar',
        data: {
            labels: months,
            datasets: [{
                label: 'Period Length (days)',
                data: [5, 6, 5, 4, 5, 5],
                backgroundColor: '#dc3545',
                borderColor: '#dc3545',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 10,
                    title: {
                        display: true,
                        text: 'Days'
                    }
                }
            }
        }
    });
    
    // Symptoms Chart
    const symptomsCtx = document.getElementById('symptomsChart').getContext('2d');
    const symptomsChart = new Chart(symptomsCtx, {
        type: 'pie',
        data: {
            labels: ['Cramps', 'Headache', 'Bloating', 'Fatigue', 'Mood Swings'],
            datasets: [{
                data: [75, 45, 60, 50, 40],
                backgroundColor: [
                    '#dc3545',
                    '#0d6efd',
                    '#198754',
                    '#6f42c1',
                    '#ffc107'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'right'
                }
            }
        }
    });
});
</script>

<?php include_once 'includes/footer.php'; ?>
