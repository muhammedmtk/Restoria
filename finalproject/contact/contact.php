<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Restoria - Restaurant</title>
  <meta name="title" content="Restoria - Restaurant">
  <link rel="shortcut icon" href="/media/logo1.png" type="media/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;700&family=Forum&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="contact.css">
  <link rel="preload" as="image" href="images/hero-slider-1.jpg">
  <link rel="preload" as="image" href="images/hero-slider-2.jpg">
  <link rel="preload" as="image" href="images/hero-slider-3.jpg">
</head>
<body>
  <div class="preload" data-preaload>
    <div class="circle"></div>
    <p class="text">Restoria</p>
  </div>
<!-- Start Header -->
  <header class="header" data-header>
    <div class="container">
      <a href="#" class="logo">
        <img src="logo.png" width="160" height="50" alt="Restoria - Home">
      </a>

      <nav class="navbar" data-navbar>
        <button class="close-btn" aria-label="close menu" data-nav-toggler>
          <ion-icon name="close-outline" aria-hidden="true"></ion-icon>
        </button>

        <a href="#" class="logo">
          <img src="logo.png" width="160" height="50" alt="Restoria - Home">
        </a>

        <ul class="navbar-list">
          <li class="navbar-item"><a href="../homePage/index.php" class="navbar-link hover-underline active"><div class="separator"></div><span class="span">Home</span></a></li>
          <li class="navbar-item"><a href="/Finalproject/restaurantproject/menu/index.php" class="navbar-link hover-underline"><div class="separator"></div><span class="span">Menus</span></a></li>
          <li class="navbar-item"><a href="/Finalproject/restaurantproject/finalproject/about/about.php" class="navbar-link hover-underline"><div class="separator"></div><span class="span">About Us</span></a></li>
          <li class="navbar-item"><a href="/Finalproject/restaurantproject/finalproject/ourchefs/our chefs.php" class="navbar-link hover-underline"><div class="separator"></div><span class="span">Our Chefs</span></a></li>
          <li class="navbar-item"><a href="/Finalproject/restaurantproject/finalproject/contact/contact.php" class="navbar-link hover-underline"><div class="separator"></div><span class="span">Contact</span></a></li>
        </ul>

        <div class="text-center">
          <p class="headline-1 navbar-title">Visit Us</p>
          <address class="body-4">Restoria Restaurant Heliopolis, <br> Egypt.</address>
          <p class="body-4 navbar-text">Open : 8.00 am to 4.00 am</p>
          <a href="mailto:booking@grilli.com" class="body-4 sidebar-link">booking@grilli.com</a>
          <div class="separator"></div>
          <p class="contact-label">Booking Request</p>
          <a href="tel:02 2642 7561" class="body-1 contact-number hover-underline">02 2642 7561</a>
        </div>
      </nav>

      <a href="#" class="btn btn-secondary">
        <span class="text text-1">Book A Table</span>
        <span class="text text-2" aria-hidden="true">Book A Table</span>
      </a>

      <button class="nav-open-btn" aria-label="open menu" data-nav-toggler>
        <span class="line line-1"></span>
        <span class="line line-2"></span>
        <span class="line line-3"></span>
      </button>

      <div class="overlay" data-nav-toggler data-overlay></div>
    </div>
  </header>
<!-- End Header -->
<!-- Start Section1 -->
  <section class="section testi text-center has-bg-image" style="background-image: url('images/hero-slider-2.jpg');" aria-label="testimonials">
    <div class="container">
      <p class="headline-2 testi-text">Contact Us</p>
    </div>
  </section>

  <section class="contact-section">
    <div class="container">
      <div class="contact-info">
        <div class="image-wrapper">
          <img src="images/reservation-bg.jpg" alt="Restaurant" class="arched-image">
        </div>

        <div class="info-text">
          <h3 class="visit-title">✦ VISIT US ✦</h3>
          <p>Restoria Restaurant Heliopolis, Egypt.</p><br>
          <p><strong>Breakfast TIME</strong> - 8.00 pm – 12:30 pm</p>  
          <p><strong>LUNCH TIME</strong> - 1.00 pm – 6:30 pm</p>
          <p><strong>DINNER TIME</strong> - 08.00 pm – 4:00 pm</p><br>
          <p>Booking : 02 2642 7561</p>
          <p>Email: booking@gmail.com</p>
        </div>
      </div>

      <div class="contact-form">
        <p class="write-label">✦ WRITE TO US ✦</p>
        <h2>Message us</h2><br>
        <p class="subtext">Contact us - we aim to reply within 24 hours and are happy to help!</p>

        <form id="contactForm">
          <input type="text" id="name" name="name" placeholder="Your Name" required>
          <span id="nameError" class="error-message"></span>
          <input type="email" id="email" name="email" placeholder="Your Email" required>
          <span id="emailError" class="error-message"></span>
          <input type="text" id="phone" name="phone" placeholder="Phone Number" required>
          <span id="phoneError" class="error-message"></span>
          <textarea id="message" name="message" placeholder="Special Request" required></textarea>
          <span id="messageError" class="error-message"></span>
          <button type="submit">SEND YOUR MESSAGE</button>
        </form>
      </div>
    </div>
  </section>

  <!-- Start footer-->
<footer class="footer section has-bg-image text-center"
  style="background-image: url('images/footer-bg.jpg'); height: 35%;">
  <div class="container">

    <div class="footer-top grid-list">

      <div class="footer-brand has-before has-after">

        <a href="#" class="logo">
          <img src="logo.png
          " width="160" height="50" loading="lazy" alt="grilli home">
        </a>

        <address class="body-4">
          Restoria Restaurant Heliopolis, Egypt.
        </address>

        <a href="mailto:booking@grilli.com" class="body-4 contact-link">booking@grilli.com</a>

        <a href="tel:+88123123456" class="body-4 contact-link">Booking Request : 02 2642 7561</a>

        <p class="body-4">Daily : 8.00 am to 4.00 am</p>

        <div class="wrapper">
          <div class="separator"></div>
          <div class="separator"></div>
          <div class="separator"></div>
        </div>

        <p class="title-1">Get News & Offers</p>

        <p class="label-1">
          Subscribe us & Get <span class="span">25% Off.</span>
        </p>

        <form action="" class="input-wrapper">
          <div class="icon-wrapper">
            <ion-icon name="mail-outline" aria-hidden="true"></ion-icon>
            <input type="email" name="email_address" placeholder="Your email" autocomplete="off" class="input-field">
          </div>
          

          <button type="submit" class="btn btn-secondary">
            <span class="text text-1">Subscribe</span>
            <span class="text text-2" aria-hidden="true">Subscribe</span>
          </button>
        </form>
      </div>

      <ul class="footer-list">
        <li><a href="../homepage/index.php" class="label-2 footer-link hover-underline">Home</a></li>
        <li><a href="/Finalproject/restaurantproject/menu/index.php" class="label-2 footer-link hover-underline">Menus</a></li>
        <li><a href="/Finalproject/restaurantproject/finalproject/about/about.php" class="label-2 footer-link hover-underline">About Us</a></li>
        <li><a href="/Finalproject/restaurantproject/finalproject/ourchefs/our chefs.php" class="label-2 footer-link hover-underline">Our Chefs</a></li>
        <li><a href="/Finalproject/restaurantproject/finalproject/contact/contact.php" class="label-2 footer-link hover-underline">Contact</a></li>
      </ul>

      <ul class="footer-list">
        <li><a href="#" class="label-2 footer-link hover-underline">Facebook</a></li>
        <li><a href="#" class="label-2 footer-link hover-underline">Instagram</a></li>
        <li><a href="#" class="label-2 footer-link hover-underline">Twitter</a></li>
        <li><a href="#" class="label-2 footer-link hover-underline">Youtube</a></li>
        <li><a href="#" class="label-2 footer-link hover-underline">Google Map</a></li>
      </ul>

    </div>

    <div class="footer-bottom">
      <p class="copyright">
        &copy; 2025 Restoria. All Rights Reserved 
      </p>
    </div>

  </div>
</footer>
<!-- End Footer -->
<!-- Start button back top -->
  <a href="#top" class="back-top-btn active" aria-label="back to top" data-back-top-btn>
    <ion-icon name="chevron-up" aria-hidden="true"></ion-icon>
  </a>
<!-- End button back top -->

  <script src="contact.js"></script>
  <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
  <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
</body>
</html>