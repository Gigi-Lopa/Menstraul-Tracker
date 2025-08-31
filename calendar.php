<?php
session_start();
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$page_title = "Calendar";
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

$period_history = getPeriodHistory($user_id);

include_once 'includes/header.php';
?>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Calendar</h1>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#logPeriodModal">
            <i class="bi bi-plus-lg me-1"></i> Log Period
        </button>
    </div>
    
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white">
            <ul class="nav nav-tabs card-header-tabs" id="calendarTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="month-tab" data-bs-toggle="tab" data-bs-target="#month" type="button" role="tab" aria-controls="month" aria-selected="true">Month</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="year-tab" data-bs-toggle="tab" data-bs-target="#year" type="button" role="tab" aria-controls="year" aria-selected="false">Year</button>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content" id="calendarTabsContent">
                <div class="tab-pane fade show active" id="month" role="tabpanel" aria-labelledby="month-tab">
                    <div class="row">
                        <div class="col-md-8">
                            <div id="calendar"></div>
                        </div>
                        <div class="col-md-4">
                            <div class="card mt-3 mt-md-0">
                                <div class="card-body">
                                    <h5 class="card-title" id="selectedDate">Today</h5>
                                    <div id="dateDetails">
                                        <p class="text-muted">Select a date to see details</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mt-4">
                                <h6>Legend</h6>
                                <div class="d-flex flex-wrap gap-3">
                                    <div class="d-flex align-items-center">
                                        <span class="d-inline-block rounded-circle bg-danger me-2" style="width: 12px; height: 12px;"></span>
                                        <span>Period</span>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <span class="d-inline-block rounded-circle bg-purple me-2" style="width: 12px; height: 12px;"></span>
                                        <span>Ovulation</span>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <span class="d-inline-block rounded-circle bg-primary me-2" style="width: 12px; height: 12px;"></span>
                                        <span>Fertile Window</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" id="year" role="tabpanel" aria-labelledby="year-tab">
                    <div class="text-center py-5">
                        <i class="bi bi-calendar-date display-1 text-muted"></i>
                        <h3 class="mt-3">Year View Coming Soon</h3>
                        <p class="text-muted">We're working on a yearly view to help you visualize your cycle patterns across the entire year</p>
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
</main>

<!-- FullCalendar JS -->
<link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.css' rel='stylesheet' />
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.js'></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Calendar initialization
    const calendarEl = document.getElementById('calendar');
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth'
        },
        events: [
            // Period events
            <?php
            // Last period
            $last_period_date = new DateTime($cycle_data['last_period']);
            for ($i = 0; $i < $cycle_data['period_length']; $i++) {
                $period_day = clone $last_period_date;
                $period_day->add(new DateInterval("P{$i}D"));
                echo "{
                    title: 'Period',
                    start: '" . $period_day->format('Y-m-d') . "',
                    backgroundColor: '#dc3545',
                    borderColor: '#dc3545',
                    classNames: ['period-event']
                },";
            }
            
            // Next period
            $next_period_date = new DateTime($cycle_phases['next_period']);
            for ($i = 0; $i < $cycle_data['period_length']; $i++) {
                $period_day = clone $next_period_date;
                $period_day->add(new DateInterval("P{$i}D"));
                echo "{
                    title: 'Period (Expected)',
                    start: '" . $period_day->format('Y-m-d') . "',
                    backgroundColor: '#dc3545',
                    borderColor: '#dc3545',
                    classNames: ['period-event']
                },";
            }
            ?>
            
            // Ovulation events
            {
                title: 'Ovulation',
                start: '<?php echo $cycle_phases['ovulation_date']; ?>',
                backgroundColor: '#6f42c1',
                borderColor: '#6f42c1',
                classNames: ['ovulation-event']
            },
            
            // Fertile window events
            <?php
            $fertile_start = new DateTime($cycle_phases['fertile_window_start']);
            $ovulation_date = new DateTime($cycle_phases['ovulation_date']);
            
            $current_date = clone $fertile_start;
            while ($current_date <= $ovulation_date) {
                if ($current_date->format('Y-m-d') != $ovulation_date->format('Y-m-d')) {
                    echo "{
                        title: 'Fertile Day',
                        start: '" . $current_date->format('Y-m-d') . "',
                        backgroundColor: '#0d6efd',
                        borderColor: '#0d6efd',
                        classNames: ['fertile-event']
                    },";
                }
                $current_date->add(new DateInterval('P1D'));
            }
            ?>
        ],
        eventClick: function(info) {
            showDateDetails(info.event.start);
        },
        dateClick: function(info) {
            showDateDetails(info.date);
        }
    });
    calendar.render();
    
    // Function to show date details
    function showDateDetails(date) {
        const formattedDate = date.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
        document.getElementById('selectedDate').textContent = formattedDate;
        
        // Check if date is period, ovulation, or fertile day
        const dateStr = date.toISOString().split('T')[0];
        let details = '';
        
        // Check if period day
        <?php
        $last_period_date = new DateTime($cycle_data['last_period']);
        echo "const lastPeriodStart = '" . $last_period_date->format('Y-m-d') . "';";
        echo "const periodLength = " . $cycle_data['period_length'] . ";";
        
        echo "const nextPeriodStart = '" . $next_period_date->format('Y-m-d') . "';";
        ?>
        
        const lastPeriodEnd = new Date(lastPeriodStart);
        lastPeriodEnd.setDate(lastPeriodEnd.getDate() + periodLength - 1);
        
        const nextPeriodEnd = new Date(nextPeriodStart);
        nextPeriodEnd.setDate(nextPeriodEnd.getDate() + periodLength - 1);
        
        const dateObj = new Date(dateStr);
        
        if ((dateObj >= new Date(lastPeriodStart) && dateObj <= lastPeriodEnd) ||
            (dateObj >= new Date(nextPeriodStart) && dateObj <= nextPeriodEnd)) {
            details += '<div class="alert alert-danger mb-2">Period Day</div>';
        }
        
        // Check if ovulation day
        if (dateStr === '<?php echo $cycle_phases['ovulation_date']; ?>') {
            details += '<div class="alert alert-purple mb-2">Ovulation Day</div>';
        }
        
        // Check if fertile day
        <?php
        echo "const fertileStart = '" . $fertile_start->format('Y-m-d') . "';";
        echo "const ovulationDate = '" . $ovulation_date->format('Y-m-d') . "';";
        ?>
        
        if (dateStr !== ovulationDate && dateObj >= new Date(fertileStart) && dateObj <= new Date(ovulationDate)) {
            details += '<div class="alert alert-primary mb-2">Fertile Day</div>';
        }
        
        if (details === '') {
            details = '<p class="text-muted">No cycle events on this day</p>';
        }
        
        document.getElementById('dateDetails').innerHTML = details;
    }
});
</script>

<style>
/* Custom color for purple (ovulation) */
.bg-purple {
    background-color: #6f42c1 !important;
}
.text-purple {
    color: #6f42c1 !important;
}
.alert-purple {
    color: #6f42c1;
    background-color: #e2d9f3;
    border-color: #d5c8ed;
}
</style>

<?php include_once 'includes/footer.php'; ?>
