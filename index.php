<?php
// header('Location: authentication/login.php');
// exit();
?>

<!DOCTYPE html>
<html lang="en">
<?php include 'partials/header.php'; ?>
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        min-height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        background: radial-gradient(circle at 50% 40%, #eaf3ff, #f7f9fc 55%, #fff);
    }

    .loader-container {
        text-align: center;
        animation: fadeIn .6s ease;
    }

    .logo-icon {
        width: 82px;
        height: 82px;
        margin: 0 auto 22px;
        border-radius: 25px;
        background: linear-gradient(145deg, #55a5ff, #1265e9);
        display: flex;
        justify-content: center;
        align-items: center;
        box-shadow: 0 12px 30px rgba(35, 119, 235, .22);
        animation: float 2s ease-in-out infinite;
    }

    .shield {
        width: 37px;
        height: 43px;
        background: white;
        clip-path: polygon(50% 0%, 95% 13%, 90% 58%, 75% 82%, 50% 100%, 25% 82%, 10% 58%, 5% 13%);
        position: relative;
    }

    .shield::after {
        content: "";
        position: absolute;
        width: 13px;
        height: 7px;
        border-left: 2.5px solid #287df2;
        border-bottom: 2.5px solid #287df2;
        transform: rotate(-45deg);
        top: 15px;
        left: 12px;
    }

    .brand {
        font-size: 33px;
        font-weight: 800;
        letter-spacing: -1.5px;
        color: #172033;
    }

    .brand span {
        color: #287df2;
    }

    .subtitle {
        margin-top: 7px;
        color: #8994a5;
        font-size: 12px;
        letter-spacing: 1.5px;
        text-transform: uppercase;
    }

    .loading-area {
        margin-top: 35px;
    }

    .loading-track {
        width: 145px;
        height: 4px;
        background: #dce9fa;
        border-radius: 20px;
        overflow: hidden;
        margin: 0 auto 15px;
    }

    .loading-progress {
        width: 40%;
        height: 100%;
        border-radius: 20px;
        background: linear-gradient(90deg, #68b5ff, #1769ed);
        animation: loading 1.6s ease-in-out infinite;
    }

    .loading-text {
        font-size: 12px;
        color: #8491a3;
    }

    @keyframes loading {
        0% {
            transform: translateX(-110%);
        }

        50% {
            transform: translateX(150%);
        }

        100% {
            transform: translateX(370%);
        }
    }

    @keyframes float {

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-7px);
        }
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(12px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @media (prefers-reduced-motion: reduce) {

        *,
        *::before,
        *::after {
            animation: none !important;
        }
    }
</style>


<body>

    <div class="loader-container">
        <div class="logo-icon">
            <div class="shield"></div>
        </div>

        <div class="brand">SAFE<span>HUB</span></div>
        <div class="subtitle">Safety Management System</div>

        <div class="loading-area">
            <div class="loading-track">
                <div class="loading-progress"></div>
            </div>
            <div class="loading-text">Preparing your workspace...</div>
        </div>
    </div>

    <script>
        setTimeout(function() {
            window.location.replace("authentication/login.php");
        }, 3000);
    </script>

</body>

</html>