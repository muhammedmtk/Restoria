<?php
session_start();
include('inc/connection.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>About Us - Restoria</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://fonts.googleapis.com/css2?family=Forum&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="footerHeader.css">
  <link rel="stylesheet" href="style.css">
</head>
<body>

      <!-- #PRELOADER-->
    <div class="preload" data-preaload>
        <div class="circle"></div>
        <p class="text">Restoria</p>
    </div>
  
  <!-- ======= Header Section ======= -->
    <header class="header" data-header>
    <div class="container">

      <a href="#" class="logo">
        <img src="media/logo.png" width="160" height="50" alt="Restoria - Home">
      </a>

      <nav class="navbar" data-navbar>

        <button class="close-btn" aria-label="close menu" data-nav-toggler>
          <ion-icon name="close-outline" aria-hidden="true"></ion-icon>
        </button>

        <a href="#" class="logo">
          <img src="media/logo.png" width="160" height="50" alt="Restoria - Home">
        </a>

        <ul class="navbar-list">

          <li class="navbar-item">
            <a href="/Finalproject/restaurantproject/finalproject/homePage/index.php" class="navbar-link hover-underline active">
              <div class="separator"></div>

              <span class="span">Home</span>
            </a>
          </li>

          <li class="navbar-item">
            <a href="/Finalproject/restaurantproject/menu/index.php" class="navbar-link hover-underline">
              <div class="separator"></div>

              <span class="span">Menus</span>
            </a>
          </li>

          <li class="navbar-item">
            <a href="/Finalproject/restaurantproject/finalproject/about/about.php" class="navbar-link hover-underline">
              <div class="separator"></div>

              <span class="span">About Us</span>
            </a>
          </li>

          <li class="navbar-item">
            <a href="/Finalproject/restaurantproject/finalproject/ourchefs/our chefs.php" class="navbar-link hover-underline">
              <div class="separator"></div>

              <span class="span">Our Chefs</span>
            </a>
          </li>

          <li class="navbar-item">
            <a href="/Finalproject/restaurantproject/finalproject/contact/contact.php" class="navbar-link hover-underline">
              <div class="separator"></div>

              <span class="span">Contact</span>
            </a>
          </li>
        </ul>

      <div class="text-center">
          <p class="headline-1 navbar-title">Visit Us</p>

          <address class="body-4">
            Restoria Restaurant Heliopolis, <br>
            Egypt.
          </address>

          <p class="body-4 navbar-text">Open : 8.00 am to 4.00 am</p>

          <a href="mailto:booking@grilli.com" class="body-4 sidebar-link">booking@grilli.com</a>

          <div class="separator"></div>

          <p class="contact-label">Booking Request</p>

          <a href="tel:02 2642 7561" class="body-1 contact-number hover-underline">
            02 2642 7561
          </a>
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

  <!-- ======= About Us Section ======= -->
  <section class="about-hero">
    <div class="hero-overlay"></div>
    <div class="hero-background"></div>

    <div class="hero-content">
      <div class="content-wrapper">
        <h1 class="hero-title">About Us</h1>
        <p class="hero-subtitle">
          A taste of perfection in every dish –
          <span class="highlight">fine dining with a modern twist.</span>
        </p>
      </div>
    </div>

    <!-- <div class="decorative-line decorative-line-1"></div>
    <div class="decorative-line decorative-line-2"></div>
    <div class="decorative-dot decorative-dot-1"></div>
    <div class="decorative-dot decorative-dot-2"></div> -->
  </section>
  <br><br><br>

  <!-- ======= Our Story Section ======= -->
  <section class="hero-section">
    <div class="hero-container">

      <!-- Left Content -->
      <div class="hero-content">
        <div class="story-badge">
          <span class="story-line"></span>
          <span class="story-text">OUR STORY</span>
        </div>

        <h1 class="hero-headline">
          Every Flavour Tells a <span class="highlight">Story</span>
        </h1>

        <p class="hero-description">
          Lorem Ipsum is simply dummy text of the printing and typesetting industry. Lorem Ipsum has been the industry’s standard dummy text ever since an unknown printer took a galley of type and scrambled it to make a type specimen book.
        </p>

        <div class="features-grid">
          <div class="feature-item">
            <div class="feature-icon">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
              </svg>
            </div>
            <div class="feature-content">
              <h3>Hygienic Food</h3>
              <p>Lorem Ipsum is simply dummy text of the printing and type setting dummy text.</p>
            </div>
          </div>

          <div class="feature-item">
            <div class="feature-icon">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 1.343-3 3v6m6-6c0-1.657-1.343-3-3-3m0-4v.01M6.938 6.938l.01.01M4 12h.01M6.938 17.062l.01-.01M12 20v.01M17.062 17.062l-.01-.01M20 12h-.01M17.062 6.938l-.01.01" />
              </svg>
            </div>
            <div class="feature-content">
              <h3>Fresh Ambience</h3>
              <p>Lorem Ipsum is simply dummy text of the printing and type setting dummy text.</p>
            </div>
          </div>
        </div>

        <div class="booking-section">
          <button class="book-table-btn">Book a Table</button>
        </div>
      </div>

      <!-- Right Image -->
      <div class="hero-image-section">
        <div class="main-image">
          <img src="https://images.pexels.com/photos/70497/pexels-photo-70497.jpeg" alt="Restaurant">
        </div>
      </div>
    </div>
  </section>

  <!-- ======= Why Choose Us Section ======= -->
  <section class="why-choose-us">
    <div class="container">

      <!-- Section Header -->
      <div class="section-header">
        <div class="section-badge">
          <span class="star">✦</span>
          <span class="badge-text">WHY CHOOSE US</span>
          <span class="star">✦</span>
        </div>
        <h2 class="section-title">Why Dine With Us</h2>
      </div>

      <!-- Features Grid -->
      <div class="features-grid">
        <!-- Feature Cards -->
        <div class="feature-card">
          <div class="image-wrapper">
            <img src="https://images.pexels.com/photos/784633/pexels-photo-784633.jpeg?auto=compress&cs=tinysrgb&w=400&h=400&fit=crop" alt="Skilled Chef" class="feature-image">
            <div class="image-overlay"></div>
          </div>
          <h3 class="feature-title">SKILLED CHEF</h3>
          <div class="stats-list">
            <div class="stat-item">
              <span class="stat-number">60+</span>
              <span class="stat-label">MONTHLY VISITORS</span>
            </div>
            <div class="stat-description">
              Lorem Ipsum is simply dummy text of the printing and typesetting industry lorem Ipsum has been.
            </div>
          </div>
        </div>

        <div class="feature-card">
          <div class="image-wrapper">
            <img src="https://images.pexels.com/photos/1640777/pexels-photo-1640777.jpeg?auto=compress&cs=tinysrgb&w=400&h=400&fit=crop" alt="Hygienic Food" class="feature-image">
            <div class="image-overlay"></div>
          </div>
          <h3 class="feature-title">HYGIENIC FOOD</h3>
          <div class="stats-list">
            <div class="stat-item">
              <span class="stat-number">22+</span>
              <span class="stat-label">POSITIVE REVIEWS</span>
            </div>
            <div class="stat-description">
              Simply dummy text of the printing and typesetting industry lorem Ipsum has been.
            </div>
          </div>
        </div>

        <div class="feature-card">
          <div class="image-wrapper">
            <img src="https://images.pexels.com/photos/1267320/pexels-photo-1267320.jpeg?auto=compress&cs=tinysrgb&w=400&h=400&fit=crop" alt="Fresh Ambience" class="feature-image">
            <div class="image-overlay"></div>
          </div>
          <h3 class="feature-title">FRESH AMBIENCE</h3>
          <div class="stats-list">
            <div class="stat-item">
              <span class="stat-number">135+</span>
              <span class="stat-label">SECRET RECIPE</span>
            </div>
            <div class="stat-description">
              Simply dummy text of the printing and typesetting lorem Ipsum has been industry.
            </div>
          </div>
        </div>

        <div class="feature-card">
          <div class="image-wrapper">
            <img src="https://images.pexels.com/photos/1099680/pexels-photo-1099680.jpeg?auto=compress&cs=tinysrgb&w=400&h=400&fit=crop" alt="Secret Recipe" class="feature-image">
            <div class="image-overlay"></div>
          </div>
          <h3 class="feature-title">SECRET RECIPE</h3>
          <div class="stats-list">
            <div class="stat-item">
              <span class="stat-number">10+</span>
              <span class="stat-label">AWARD & HONORS</span>
            </div>
            <div class="stat-description">
              Ipsum is simply dummy text of the printing and typesetting industry lorem Ipsum.
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>
<!-- ======= Our Services Section ======= -->
<section class="our-services">
  <div class="container">
    <header class="head">
      <div class="service-label">+ OUR SERVICES +</div>
      <h1 class="main-title">Perfect Spaces for<br>Every Occasion</h1>
    </header>

    <div class="services-grid">
      <div class="service-card">
        <div class="service-icon">
          <!-- SVG 1 -->
          <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
            <path d="M12 24h6v16h-6V24zM30 24h6v16h-6V24z" fill="hsl(38, 61%, 73%)"/>
            <path d="M15 8c0-2.21 1.79-4 4-4s4 1.79 4 4v16h-8V8zM25 8c0-2.21 1.79-4 4-4s4 1.79 4 4v16h-8V8z" fill="hsl(38, 61%, 73%)"/>
            <circle cx="21" cy="6" r="2" fill="hsl(38, 61%, 73%)"/>
            <circle cx="33" cy="6" r="2" fill="hsl(38, 61%, 73%)"/>
          </svg>
        </div>
        <h3 class="service-title">PARTY & CELEBRATIONS</h3>
        <p class="service-description">Lorem Ipsum is simply dummy text of the printing and typesetting industry.</p>
      </div>

      <div class="central-image">
        <img src="https://images.pexels.com/photos/3171815/pexels-photo-3171815.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop" alt="People cheering wine glasses">
      </div>

      <div class="service-card">
        <div class="service-icon">
          <!-- SVG 2 -->
          <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
            <path d="M6 12h36v24H6V12z" stroke="hsl(38, 61%, 73%)" stroke-width="2"/>
            <path d="M6 12l18 12 18-12" stroke="hsl(38, 61%, 73%)" stroke-width="2"/>
            <path d="M12 36h24v6H12v-6z" fill="hsl(38, 61%, 73%)"/>
          </svg>
        </div>
        <h3 class="service-title">BANQUET HALL</h3>
        <p class="service-description">Printing and typeset industry lorem Ipsum has been lorem Ipsum is simply dummy.</p>
      </div>

      <div class="service-card">
        <div class="service-icon">
          <!-- SVG 3 -->
          <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
            <rect x="8" y="16" width="32" height="20" rx="2" stroke="hsl(38, 61%, 73%)" stroke-width="2"/>
            <circle cx="16" cy="22" r="2" fill="hsl(38, 61%, 73%)"/>
            <circle cx="24" cy="22" r="2" fill="hsl(38, 61%, 73%)"/>
            <circle cx="32" cy="22" r="2" fill="hsl(38, 61%, 73%)"/>
          </svg>
        </div>
        <h3 class="service-title">LUXURY FINE DINING</h3>
        <p class="service-description">Simply dummy text of the printing and typesetting industry lorem Ipsum is.</p>
      </div>

      <div class="service-card">
        <div class="service-icon">
          <!-- SVG 4 -->
          <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
            <path d="M6 20h36v12H6V20z" stroke="hsl(38, 61%, 73%)" stroke-width="2"/>
            <rect x="18" y="22" width="12" height="8" rx="1" fill="hsl(38, 61%, 73%)"/>
          </svg>
        </div>
        <h3 class="service-title">OUTDOOR CATERING</h3>
        <p class="service-description">Lorem Ipsum is simply dummy text of the printing and typesetting industry.</p>
      </div>
    </div>
  </div>
</section>

<!-- ======= Gallery Section ======= -->
<section class="gallery-section">
  <div class="gallery-container">
    <div class="gallery-header">
<div class="service-label">+ GALLERY +</div>
      <h2 class="gallery-title">Restoria Gallery</h2>
    </div>

    <div class="gallery-slider">
      <button class="slider-arrow slider-arrow-left" id="prevBtn">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
          <path d="M15 18L9 12L15 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
      </button>

      <div class="gallery-track" id="galleryTrack">
        <div class="gallery-slide">
          <img src="https://images.pexels.com/photos/262978/pexels-photo-262978.jpeg?auto=compress&cs=tinysrgb&w=800&h=600&fit=crop" alt="Elegant restaurant interior">
        </div>
        <div class="gallery-slide">
          <img src="https://images.pexels.com/photos/905847/pexels-photo-905847.jpeg?auto=compress&cs=tinysrgb&w=800&h=600&fit=crop" alt="Pizza in oven">
        </div>
        <div class="gallery-slide">
          <img src="https://images.pexels.com/photos/1640777/pexels-photo-1640777.jpeg?auto=compress&cs=tinysrgb&w=800&h=600&fit=crop" alt="Fine dining experience">
        </div>
        <div class="gallery-slide">
          <img src="https://images.pexels.com/photos/1267320/pexels-photo-1267320.jpeg?auto=compress&cs=tinysrgb&w=800&h=600&fit=crop" alt="Luxury banquet setup">
        </div>
        <div class="gallery-slide">
          <img src="https://images.pexels.com/photos/941861/pexels-photo-941861.jpeg?auto=compress&cs=tinysrgb&w=800&h=600&fit=crop" alt="Outdoor catering event">
        </div>
        <div class="gallery-slide">
          <img src="https://images.pexels.com/photos/1581384/pexels-photo-1581384.jpeg?auto=compress&cs=tinysrgb&w=800&h=600&fit=crop" alt="Wedding celebration">
        </div>
      </div>

      <button class="slider-arrow slider-arrow-right" id="nextBtn">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
          <path d="M9 18L15 12L9 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
      </button>
    </div>
  </div>
</section>

<!-- ======= Gallery Section ======= -->
<!-- #FOOTER-->
<footer class="footer section has-bg-image text-center"
  style="background-image: url('./media/footer-bg.jpg'); height: 35%;">
  <div class="container">

    <div class="footer-top grid-list">

      <div class="footer-brand has-before has-after">

        <a href="#" class="logo">
          <img src="media/logo.png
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


  <!--#BACK TO TOP-->
<!-- 
  <a href="#top" class="back-top-btn active" aria-label="back to top" data-back-top-btn>
    <ion-icon name="chevron-up" aria-hidden="true"></ion-icon>
  </a> -->


<script src="gallery.js"></script>


</body>
</html>
