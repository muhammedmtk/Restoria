// site-ui.js

class SiteUIController {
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

class GallerySlider {
  constructor() {
    this.track = document.getElementById('galleryTrack');
    this.prevBtn = document.getElementById('prevBtn');
    this.nextBtn = document.getElementById('nextBtn');
    this.slides = document.querySelectorAll('.gallery-slide');

    this.currentIndex = 0;
    this.totalSlides = this.slides.length;
    this.autoSlideInterval = null;
    this.autoSlideDelay = 4000;

    this.init();
  }

  init() {
    if (!this.track || !this.prevBtn || !this.nextBtn || !this.slides.length) return;

    this.prevBtn.addEventListener('click', () => this.prevSlide());
    this.nextBtn.addEventListener('click', () => this.nextSlide());

    this.startAutoSlide();

    this.track.addEventListener('mouseenter', () => this.stopAutoSlide());
    this.track.addEventListener('mouseleave', () => this.startAutoSlide());
    this.prevBtn.addEventListener('mouseenter', () => this.stopAutoSlide());
    this.prevBtn.addEventListener('mouseleave', () => this.startAutoSlide());
    this.nextBtn.addEventListener('mouseenter', () => this.stopAutoSlide());
    this.nextBtn.addEventListener('mouseleave', () => this.startAutoSlide());

    window.addEventListener('resize', () => this.updateSlidePosition());

    this.updateSlidePosition();
  }

  getVisibleSlides() {
    const width = window.innerWidth;
    if (width <= 768) return 1;
    if (width <= 1200) return 2;
    return 3;
  }

  getMaxIndex() {
    const visibleSlides = this.getVisibleSlides();
    return Math.max(0, this.totalSlides - visibleSlides);
  }

  updateSlidePosition() {
    const visibleSlides = this.getVisibleSlides();
    const slideWidth = 100 / visibleSlides;
    const translateX = -(this.currentIndex * slideWidth);

    this.track.style.transform = `translateX(${translateX}%)`;

    this.slides.forEach(slide => {
      if (visibleSlides === 1) {
        slide.style.flex = '0 0 100%';
      } else if (visibleSlides === 2) {
        slide.style.flex = '0 0 calc(50% - 10px)';
      } else {
        slide.style.flex = '0 0 calc(33.333% - 14px)';
      }
    });
  }

  nextSlide() {
    const maxIndex = this.getMaxIndex();
    this.currentIndex = (this.currentIndex + 1) > maxIndex ? 0 : this.currentIndex + 1;
    this.updateSlidePosition();
    this.resetAutoSlide();
  }

  prevSlide() {
    const maxIndex = this.getMaxIndex();
    this.currentIndex = (this.currentIndex - 1) < 0 ? maxIndex : this.currentIndex - 1;
    this.updateSlidePosition();
    this.resetAutoSlide();
  }

  startAutoSlide() {
    this.stopAutoSlide();
    this.autoSlideInterval = setInterval(() => {
      this.nextSlide();
    }, this.autoSlideDelay);
  }

  stopAutoSlide() {
    if (this.autoSlideInterval) {
      clearInterval(this.autoSlideInterval);
      this.autoSlideInterval = null;
    }
  }

  resetAutoSlide() {
    this.stopAutoSlide();
    setTimeout(() => {
      this.startAutoSlide();
    }, 1000);
  }
}

// Initialize everything on DOM load
window.addEventListener('DOMContentLoaded', () => {
  new SiteUIController();
  new GallerySlider();
});
