
import { Toast } from "bootstrap";

const titles = {
  success: "Success",
  danger: "Error",
  error: "Error",
  warning: "Warning",
  info: "Information",
};

let id = 0;
let container = null;
let template = "";
let observer = null;

function syncToastContainer() {
  if (!container) return;
  let target = document.body;

  const activeDialog = document.querySelector("dialog[open]");
  if(activeDialog && activeDialog?.id != 'blockerDialog'){
    target = activeDialog;
  }

  if (container.parentElement !== target) {
    target.appendChild(container);
  }
}

function addToast(message, type, title) {
  if (!container || !template) return;

  syncToastContainer();

  const wrapper = document.createElement("div");

  let content = template.replaceAll("TOAST_TYPE", type);
  content = content.replaceAll("TOAST_MESSAGE", message);
  content = content.replaceAll(
    "TOAST_TITLE",
    title || titles[type] || "Notification",
  );

  wrapper.innerHTML = content;

  const element = wrapper.firstElementChild;

  if (!element) return;

  element.dataset.toastId = ++id;

  container.appendChild(element);

  const toast = Toast.getOrCreateInstance(element, {
    delay: 3000,
    autohide: true,
  });

  element.addEventListener(
    "hidden.bs.toast",
    () => {
      toast.dispose();
      element.remove();
    },
    { once: true },
  );

  toast.show();
}

function showToast(message, type = "danger", title = null) {
  const messages = (Array.isArray(message) ? message : [message])
    .filter((item) => typeof item === "string" && item.trim());

  if (!messages.length) return;

  addToast(messages.join("<br>"), type, title);
}

showToast.success = (message, title) =>
  showToast(message, "success", title);

showToast.error = (message, title) =>
  showToast(message, "danger", title);

showToast.warning = (message, title) =>
  showToast(message, "warning", title);

showToast.info = (message, title) =>
  showToast(message, "info", title);

export { showToast };

export function removeToast(element) {
  if (element) {
    Toast.getInstance(element)?.hide();
  }
}

export function registerToasts(element) {
  if (!element) return;

  container = element;
  template = document.querySelector("#toastContent")?.innerHTML || "";

  syncToastContainer();

  observer?.disconnect();

  observer = new MutationObserver(syncToastContainer);

  observer.observe(document.body, {
    subtree: true,
    attributes: true,
    attributeFilter: ["open"],
  });
}

document.addEventListener("DOMContentLoaded", () => {
  registerToasts(document.querySelector("#appToast"));
});
