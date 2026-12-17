<?php
require_once __DIR__ . '/../backend/authentication/only-admin.php';


?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SAFE HUB | Centralized Safety Management System</title>
    <link rel="icon" type="image/x-icon" href="../assets/img/IMS.ico">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/system-selector.css">
</head>


<body>
    <div class="page-container">
        <header class=" topbar d-flex justify-content-between align-items-center py-lg-3 py-xxl-4 ">
            <!-- BRAND -->
            <a href="#" class="brand">

                <div class="brand-icon">
                    <i class="bi bi-shield-fill-check"></i>
                </div>

                <div>
                    <div class="brand-name">
                       KP SAFE<span style="color: #297aef;">HUB</span> 
                    </div>
                    <div class="brand-subtitle">
                        Centralized Safety Management System
                    </div>
                </div>
            </a>

            <!-- ACTIONS -->
            <div class="top-actions">

                <!-- THEME -->
                <button
                    type="button"
                    class="theme-toggle"
                    id="themeToggle"
                    title="Toggle theme">
                    <i class="bi bi-sun-fill" id="themeIcon"></i>
                </button>

                <!-- PROFILE -->
                <div class="dropdown">

                    <button class=" profile-btn dropdown-toggle " type="button" data-bs-toggle="dropdown" aria-expanded="false">

                        <div class="profile-avatar">
                            <?php
                            $employeeName = trim($_SESSION['EmployeeName'] ?? '');
                            $nameParts = preg_split('/\s+/', $employeeName);

                            if (count($nameParts) >= 2) {
                                $initials = strtoupper(
                                    substr($nameParts[0], 0, 1) .
                                        substr($nameParts[count($nameParts) - 1], 0, 1)
                                );
                            } elseif (count($nameParts) === 1 && $nameParts[0] !== '') {
                                $initials = strtoupper(substr($nameParts[0], 0, 1));
                            } else {
                                $initials = 'U';
                            }

                            echo htmlspecialchars($initials);
                            ?>
                        </div>

                        <span class="profile-name">
                            <?php echo htmlspecialchars($_SESSION['EmployeeName'] ?? 'User'); ?>
                        </span>

                    </button>


                    <ul class=" dropdown-menu dropdown-menu-end shadow ">
                        <li>
                            <a class=" dropdown-item logout-item " href="../backend/authentication/Logout.php"> <i class=" bi bi-box-arrow-right me-2 ">
                                </i> Logout </a>
                        </li>

                    </ul>

                </div>

            </div>

        </header>

        <section class="welcome-section">

            <div class="greeting" id="greeting">
                Good morning,
            </div>

            <h1 class="welcome-title">
                Welcome back,
                <span><?php echo $_SESSION['EmployeeName']; ?>!</span>
            </h1>

            <div class="subtitle">
                Select a system to continue
            </div>

        </section>

        <!-- SYSTEMS -->
        <div class="row g-4 pb-3 pb-xxl-5">

            <!-- FIRE EQUIPMENT -->
            <div class="col-lg-4 col-md-6">
                <a href="../dashboard.php" class="text-decoration-none">
                    <div class="system-card fire-card">

                        <div class="kpfems-logo-container justify-content-sm-start justify-content-xxl-end">
                            <img
                                src="../assets/img/KPFEMS.png"
                                alt="KPFEMS Logo"
                                class="kpfems-logo">
                        </div>

                        <h2 class="system-title">
                            Digital Safety Equipment Inspection and Inventory<br>
                            Management System
                        </h2>

                        <p class="system-description">
                            Safety equipment, inspections,
                            QR code management, and inspection approvals
                        </p>

                        <div class="system-arrow">
                            <i class="bi bi-arrow-right"></i>
                        </div>

                    </div>
                </a>
            </div>


            <!-- ACCIDENT MANAGEMENT -->
            <div class="col-lg-4 col-md-6">
                <a href="#" class="text-decoration-none" role="button" aria-haspopup="dialog" data-unavailable-system="incident">
                    <div class="system-card accident-card ">


                        <div class=" system-icon accident-icon ">
                            <i class=" bi bi-exclamation-triangle-fill "></i>
                        </div>


                        <h2 class="system-title">
                            Incident
                            <br>
                            Management System
                        </h2>


                        <p class="system-description">
                            Incident reports,
                            investigation,
                            incident records
                        </p>

                        <div class="system-arrow">
                            <i class="bi bi-arrow-right"></i>
                        </div>
                    </div>
                </a>
            </div>


            <!-- SAFETY MANAGEMENT -->

            <div class="col-lg-4 col-md-6">
                <a href="#" class="text-decoration-none" role="button" aria-haspopup="dialog" data-unavailable-system="safety">
                    <div class="  system-card safety-card ">
                        <div class="system-icon safety-icon ">
                            <i class=" bi bi-shield-check "></i>
                        </div>


                        <h2 class="system-title">
                            Safety
                            <br>
                            Management
                        </h2>

                        <p class="system-description">

                            Safety inspections,
                            compliance,
                            reports

                        </p>

                        <div class="system-arrow">
                            <i class="bi bi-arrow-right"></i>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <script src=" https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js "></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


    <script>
        // Unavailable modules share one notification style and keep their own content.
        const unavailableSystems = {
            incident: {
                title: "Incident Management System",
                message: "This system is not yet available. Please check back later for updates. Thank you for your understanding."
            },
            safety: {
                title: "Safety Management System",
                message: "The Safety Management System is not yet available. We are working to make this module available soon. Thank you for your understanding."
            }
        };

        document.querySelectorAll("[data-unavailable-system]").forEach(function(card) {
            card.addEventListener("click", function(event) {
                event.preventDefault();
                const system = unavailableSystems[card.dataset.unavailableSystem];

                Swal.fire({
                    titleText: system.title,
                    html: '<h3 class="fs-5 fw-semibold text-primary mb-3">Coming Soon!</h3>' +
                        '<p class="mb-0">' + system.message + '</p>',
                    icon: "info",
                    iconColor: "#0d6efd",
                    confirmButtonText: "Understood",
                    confirmButtonColor: "#0d6efd",
                    width: "32rem",
                    customClass: {
                        popup: "rounded-4",
                        confirmButton: "rounded-3"
                    }
                });
            });

            // Enter activates the link natively; Space follows button keyboard behavior.
            card.addEventListener("keydown", function(event) {
                if (event.key === " ") {
                    event.preventDefault();
                    card.click();
                }
            });
        });

        function updateGreeting() {

            const hour = new Date().getHours();
            let greeting =
                "Good evening,";
            if (hour >= 5 && hour < 12) {
                greeting = "Good morning,";

            } else if (hour >= 12 && hour < 18) {
                greeting = "Good afternoon,";
            }

            document.getElementById("greeting").textContent = greeting;
        }
        updateGreeting();



        /*  DARK / LIGHT MODE  DEFAULT = DARK  */
        const body = document.body;
        const themeToggle = document.getElementById("themeToggle");
        const themeIcon = document.getElementById("themeIcon");
        themeToggle.addEventListener("click", function() {

            body.classList.toggle("dark-mode");
            const isDarkMode = body.classList.contains("dark-mode");

            if (isDarkMode) {

                /* DARK MODE */
                themeIcon.classList.remove("bi-moon-fill");
                themeIcon.classList.add("bi-sun-fill");

            } else {
                /* LIGHT MODE */
                themeIcon.classList.remove("bi-sun-fill");
                themeIcon.classList.add("bi-moon-fill");
            }

        });
    </script>

    <style>
        .kpfems-logo-container {
            display: flex;
            justify-content: flex-end;
            width: 100%;
            margin-bottom: 1rem;
            overflow: visible;
        }

        .kpfems-logo {
            height: 80px;
            width: auto;
            max-width: 100%;
            object-fit: contain;
            transform: translateX(-130px);
        }

        /* Tablet */
        @media (max-width: 991.98px) {
            .kpfems-logo {
                height: 70px;
                transform: translateX(-60px);
            }
        }

        /* Mobile */
        @media (max-width: 575.98px) {
            .kpfems-logo {
                height: 60px;
                transform: translateX(0);
            }
        }

        /* Compact desktops: retain the original sizing from Bootstrap's xxl breakpoint. */
        @media (min-width: 992px) and (max-width: 1399.98px) {
            .page-container {
                padding-bottom: 24px;
            }

            .welcome-section {
                margin-top: 24px;
                margin-bottom: 24px;
            }

            .welcome-title {
                font-size: 48px;
            }

        }

        @media (max-width: 1399.98px) {
            .kpfems-logo {
                transform: none;
            }

            /* Keep wrapped descriptions clear of the absolutely positioned arrows. */
            .system-card {
                padding-bottom: 90px;
            }

            .welcome-title {
                overflow-wrap: anywhere;
            }
        }
    </style>

<?php include_once(__DIR__ . '/../notification/session_timeout.php');  ?>


</body>

</html>