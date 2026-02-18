'use strict';


  function toggleProfile() {
    const box = document.getElementById('profileBox');
    if (box.style.display === 'none' || box.style.display === '') {
      box.style.display = 'block';
    } else {
      box.style.display = 'none';
    }
  }
/**
 * PRELOAD
 * 
 * loading will be end after document is loaded
 */

const preloader = document.querySelector("[data-preaload]");

window.addEventListener("load", function () {
  preloader.classList.add("loaded");
  document.body.classList.add("loaded");
});



/**
 * add event listener on multiple elements
 */

const addEventOnElements = function (elements, eventType, callback) {
  for (let i = 0, len = elements.length; i < len; i++) {
    elements[i].addEventListener(eventType, callback);
  }
}



/**
 * NAVBAR
 */

const navbar = document.querySelector("[data-navbar]");
const navTogglers = document.querySelectorAll("[data-nav-toggler]");
const overlay = document.querySelector("[data-overlay]");

const toggleNavbar = function () {
  navbar.classList.toggle("active");
  overlay.classList.toggle("active");
  document.body.classList.toggle("nav-active");
}

addEventOnElements(navTogglers, "click", toggleNavbar);



/**
 * HEADER & BACK TOP BTN
 */

const header = document.querySelector("[data-header]");
const backTopBtn = document.querySelector("[data-back-top-btn]");

let lastScrollPos = 0;

const hideHeader = function () {
  const isScrollBottom = lastScrollPos < window.scrollY;
  if (isScrollBottom) {
    header.classList.add("hide");
  } else {
    header.classList.remove("hide");
  }

  lastScrollPos = window.scrollY;
}

window.addEventListener("scroll", function () {
  if (window.scrollY >= 50) {
    header.classList.add("active");
    backTopBtn.classList.add("active");
    hideHeader();
  } else {
    header.classList.remove("active");
    backTopBtn.classList.remove("active");
  }
});
/**
 * HERO SLIDER
 */
const heroSlider = document.querySelector("[data-hero-slider]");
const heroSliderItems = document.querySelectorAll("[data-hero-slider-item]");
const heroSliderPrevBtn = document.querySelector("[data-prev-btn]");
const heroSliderNextBtn = document.querySelector("[data-next-btn]");

let currentSlidePos = 0;
let lastActiveSliderItem = heroSliderItems[0];

const updateSliderPos = function () {
  lastActiveSliderItem.classList.remove("active");
  heroSliderItems[currentSlidePos].classList.add("active");
  lastActiveSliderItem = heroSliderItems[currentSlidePos];
}

const slideNext = function () {
  if (currentSlidePos >= heroSliderItems.length - 1) {
    currentSlidePos = 0;
  } else {
    currentSlidePos++;
  }

  updateSliderPos();
}

heroSliderNextBtn.addEventListener("click", slideNext);

const slidePrev = function () {
  if (currentSlidePos <= 0) {
    currentSlidePos = heroSliderItems.length - 1;
  } else {
    currentSlidePos--;
  }

  updateSliderPos();
}

heroSliderPrevBtn.addEventListener("click", slidePrev);

/**
 * auto slide
 */

let autoSlideInterval;

const autoSlide = function () {
  autoSlideInterval = setInterval(function () {
    slideNext();
  }, 7000);
}

addEventOnElements([heroSliderNextBtn, heroSliderPrevBtn], "mouseover", function () {
  clearInterval(autoSlideInterval);
});

addEventOnElements([heroSliderNextBtn, heroSliderPrevBtn], "mouseout", autoSlide);

window.addEventListener("load", autoSlide);



/**
 * PARALLAX EFFECT
 */

const parallaxItems = document.querySelectorAll("[data-parallax-item]");

let x, y;

window.addEventListener("mousemove", function (event) {

  x = (event.clientX / window.innerWidth * 10) - 5;
  y = (event.clientY / window.innerHeight * 10) - 5;

  // reverse the number eg. 20 -> -20, -5 -> 5
  x = x - (x * 2);
  y = y - (y * 2);

  for (let i = 0, len = parallaxItems.length; i < len; i++) {
    x = x * Number(parallaxItems[i].dataset.parallaxSpeed);
    y = y * Number(parallaxItems[i].dataset.parallaxSpeed);
    parallaxItems[i].style.transform = `translate3d(${x}px, ${y}px, 0px)`;
  }

});
// / site-ui.js

class SiteUIController  {
  constructor() {
    this.preloader = document.querySelector("[data-preaload]");
    this.navbar = document.querySelector("[data-navbar]");
    this.navTogglers = document.querySelectorAll("[data-nav-toggler]");
    this.overlay = document.querySelector("[data-overlay]");
    this.header = document.querySelector("[data-header]");
    this.backTopBtn = document.querySelector("[data-back-top-btn]");
    this.lastScrollPos = 0;

    this.init();
  }

  init() {
    this.handlePreloader();
    this.initNavbarToggle();
    this.handleScrollBehavior();
    this.handleBackToTop(); // ✅ زر الرجوع لأعلى
  }

  handlePreloader() {
    window.addEventListener("load", () => {
      if (this.preloader) {
        this.preloader.classList.add("loaded");
        document.body.classList.add("loaded");
      }
    });
  }

  initNavbarToggle() {
    if (!this.navbar || !this.navTogglers || !this.overlay) return;

    const toggleNavbar = () => {
      this.navbar.classList.toggle("active");
      this.overlay.classList.toggle("active");
      document.body.classList.toggle("nav-active");
    };

    this.navTogglers.forEach(toggler => {
      toggler.addEventListener("click", toggleNavbar);
    });
  }

  hideHeaderOnScroll() {
    const isScrollingDown = this.lastScrollPos < window.scrollY;

    if (isScrollingDown) {
      this.header.classList.add("hide");
    } else {
      this.header.classList.remove("hide");
    }

    this.lastScrollPos = window.scrollY;
  }

  handleScrollBehavior() {
    if (!this.header) return;

    window.addEventListener("scroll", () => {
      const scrollY = window.scrollY;

      if (scrollY >= 50) {
        this.header.classList.add("active");
        if (this.backTopBtn) this.backTopBtn.classList.add("active");
        this.hideHeaderOnScroll();
      } else {
        this.header.classList.remove("active");
        if (this.backTopBtn) this.backTopBtn.classList.remove("active");
      }
    });
  }

  handleBackToTop() {
    if (!this.backTopBtn) return;

    this.backTopBtn.addEventListener("click", () => {
      window.scrollTo({
        top: 0,
        behavior: "smooth"
      });
    });
}

}

new SiteUIController();

// باقي الكود ...

// 🔽 كود إخفاء زر تسجيل الدخول
window.addEventListener("DOMContentLoaded", () => {
  const signInBtn = document.getElementById("sign-in-btn");

  if (localStorage.getItem("isLoggedIn") === "true" && signInBtn) {
    signInBtn.style.display = "none";
  }
});

document.addEventListener("DOMContentLoaded", () => {
  const reservationForm = document.querySelector('.reservation form');

  if (reservationForm) {
    reservationForm.addEventListener('submit', function (e) {
      if (!isLoggedIn) {
        e.preventDefault(); // ⛔️ يمنع الإرسال
        showNotification("⚠️ Please login first to make a reservation.");
      }
    });
  }
});

function showNotification(message) {
  const notification = document.createElement('div');
  notification.className = 'notification-message';
  notification.textContent = message;

  // ستايل التنبيه
  Object.assign(notification.style, {
    position: 'fixed',
    top: '20px',
    right: '20px',
    backgroundColor: '#ff4d4d',
    color: 'white',
    padding: '12px 20px',
    borderRadius: '6px',
    boxShadow: '0 2px 10px rgba(0,0,0,0.2)',
    zIndex: 1000,
    fontSize: '16px',
    opacity: '0',
    transition: 'opacity 0.3s ease'
  });

  document.body.appendChild(notification);

  // ظهور تدريجي
  setTimeout(() => {
    notification.style.opacity = '1';
  }, 100);

  // اختفاء بعد 3 ثواني
  setTimeout(() => {
    notification.style.opacity = '0';
    setTimeout(() => {
      if (notification.parentNode) notification.remove();
    }, 300);
  }, 3000);
}