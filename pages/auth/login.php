<?php
include_once '../../config/config.php';
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PMCTEMO</title>
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap 5 JS Bundle (includes Popper) -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    /*login form css*/
    #pmctemoCarausel,
    #carauselii {

      height: 70px;
      border: 13px solid #007bff;
      border-radius: 10px;
      overflow: hidden;
      margin-left: 1px;
    }

    .slide-img {
      height: 100vh;
      object-fit: cover;
      object-position: center;
    }

    .carousel-item {
      height: 100vh;

    }

    @media (max-width: 768px) {
      .slide-img {
        height: 300px;
      }

      .carousel-item {
        height: 300px;
      }
    }

    .carousel-caption {
      background-color: rgba(0, 0, 0, 0.5);
      border-radius: 10px;
      padding: 10px;
    }

    .login-form-container {
      padding: 40px;
    }

    /*end of login form css*/
  </style>
</head>

<body>
  <section class="vh-100">
    <div class="container-fluid h-100">
      <div class="row h-100">

        <!-- Slideshow -->
        <div class="col-md-6 d-felx align-terms-center justify-content-center px-0">
          <div id="pmctemoCarousel" class="carousel slide h-100" data-bs-ride="carousel">
            <div class="carousel-inner h-100 d-flex align-items-center" id="carauselii">

              <div class="carousel-item active">
                <img src="../../assets/imgs/1.jpg" class="d-block w-100 slide-img" alt="Slide 1">
                <div class="carousel-caption d-none d-md-block">
                  <h5 class="fw-bold text-light">PMCTeMo - Empowering Tech in Healthcare</h5>
                </div>
              </div>

              <div class="carousel-item">
                <img src="../../assets/imgs/2.jpg" class="d-block w-100 slide-img" alt="Slide 2">
                <div class="carousel-caption d-none d-md-block">
                  <h5 class="fw-bold text-light">Real-time Monitoring of All Devices</h5>
                </div>
              </div>

              <div class="carousel-item">
                <img src="../../assets/imgs/3.jpg" class="d-block w-100 slide-img" alt="Slide 3">
                <div class="carousel-caption d-none d-md-block">
                  <h5 class="fw-bold text-light">AI Suggestions for Fast Troubleshooting</h5>
                </div>
              </div>

              <div class="carousel-item">
                <img src="../../assets/imgs/4.jpg" class="d-block w-100 slide-img" alt="Slide 4">
                <div class="carousel-caption d-none d-md-block">
                  <h5 class="fw-bold text-light">Your Hospital’s Tech Doctor</h5>
                </div>
              </div>

              <div class="carousel-item">
                <img src="../../assets/imgs/5.jpg" class="d-block w-100 slide-img" alt="Slide 5">
                <div class="carousel-caption d-none d-md-block">
                  <h5 class="fw-bold text-light">Diagnose, Fix, and Report – Effortlessly</h5>
                </div>
              </div>

            </div>

            <button class="carousel-control-prev" type="button" data-bs-target="#pmctemoCarousel" data-bs-slide="prev">
              <span class="carousel-control-prev-icon" aria-hidden="true"></span>
              <span class="visually-hidden">Previous</span>
            </button>

            <button class="carousel-control-next" type="button" data-bs-target="#pmctemoCarousel" data-bs-slide="next">
              <span class="carousel-control-next-icon" aria-hidden="true"></span>
              <span class="visually-hidden">Next</span>
            </button>
          </div>
        </div>
        <!-- Login Form -->
        <div class="col-md-6 d-flex align-items-center justify-content-center bg-light">
          <div class="login-form-container">
            <div style="margin-left: 50px; margin-top: -350px; padding-bottom: 150px;"><img src="../../assets/imgs/logo.png" alt="" style="width: 120px; height: 120px;"></div>
            <h3 class="mb-2 text-centercol-md-6 text-primary fw-bold" style="margin-left: 50px; margin-top: -150px; padding-bottom: 50px;">PMCAMS</h3>
            <form action="../../processors/login.php" method="POST">
              <div class="form-outline mb-1">
                <label class="form-label">User Name</label>
                <div class="d-flex gap-1">
                  <input type="text" class="form-control text-center" name="username" required>
                </div>
              </div>
              <div class="form-outline mb-3">
                <label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control form-control-lg" required placeholder="Enter password">
              </div>
              <div class="d-flex justify-content-between align-items-center mb-4">

              </div>

              <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-lg">Login</button>
              </div>



            </form>
          </div>
        </div>
      </div>
    </div>
  </section>

  <footer>
    <?php include('../../includes/footer.php'); ?>
  </footer>

  <!-- Bootstrap 5 JS Bundle -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>