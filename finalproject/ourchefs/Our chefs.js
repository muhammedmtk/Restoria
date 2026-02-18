window.addEventListener("load", function () {
  document.querySelector(".preload").style.display = "none";
});

// site-ui.js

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
