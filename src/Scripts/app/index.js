import { Drawer } from "bootstrap";
import { initTogglePassword } from "@/app/toggle-password";

document.addEventListener("DOMContentLoaded", function () {
  const sidebarToggler = document.querySelector(".btn-toggle-sidenav");

  sidebarToggler?.addEventListener("click", function () {
    const drawer = document.querySelector("#drawerResponsive");

    if (!drawer) return;

    Drawer.getOrCreateInstance(drawer).show();
  });

  const currentUrl = new URL(window.location.href);

  document.querySelectorAll(".sidebar a").forEach((link) => {
    const linkUrl = new URL(link.href, window.location.origin);

    if (linkUrl.pathname === currentUrl.pathname) {
      link.classList.add("active");
    }
  });
  initTogglePassword();
});
