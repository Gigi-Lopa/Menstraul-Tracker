<?php
session_start();
$page_title = "Home";
include_once 'includes/header.php';
?>

<main class="container py-5">
    <section class="py-5 text-center">
        <div class="row py-lg-5">
            <div class="col-lg-6 col-md-8 mx-auto">
                <h1 class="fw-bold">Track Your Cycle, Understand Your Body</h1>
                <p class="lead text-muted">
                    CycleSync helps you track your menstrual cycle, predict your periods, and understand your fertility windows.
                </p>
                <div class="d-flex justify-content-center gap-2">
                    <a href="register.php" class="btn btn-primary my-2">Get Started</a>
                    <a href="about.php" class="btn btn-secondary my-2">Learn More</a>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5 bg-light rounded-3">
        <div class="container px-4">
            <h2 class="text-center mb-5">Key Features</h2>
            <div class="row g-4 row-cols-1 row-cols-md-3">
                <div class="col">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <i class="bi bi-calendar-date fs-1 text-primary mb-3"></i>
                            <h3 class="card-title">Period Tracking</h3>
                            <p class="card-text">Log your period days and symptoms to build a comprehensive history of your cycle.</p>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <i class="bi bi-graph-up fs-1 text-primary mb-3"></i>
                            <h3 class="card-title">Cycle Analytics</h3>
                            <p class="card-text">Visualize your cycle patterns and get insights about your menstrual health.</p>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <i class="bi bi-bell fs-1 text-primary mb-3"></i>
                            <h3 class="card-title">Smart Predictions</h3>
                            <p class="card-text">Get notifications for upcoming periods, ovulation, and fertility windows.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include_once 'includes/footer.php'; ?>
