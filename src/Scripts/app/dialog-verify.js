
import { Dialog } from "bootstrap";

const dialogElement = document.querySelector("#verifyDialog");

const verifyDialog = dialogElement
  ? Dialog.getOrCreateInstance(dialogElement, {
      keyboard: false,
      backdrop: "static",
    })
  : null;

const resultButton = dialogElement?.querySelectorAll(".btn-result") ?? [];

export function verifyShow({ title, text }) {
  if (!verifyDialog) return Promise.reject("Dialog not found");

  dialogElement.querySelector(".dialog-title").textContent = title;
  dialogElement.querySelector(".dialog-body").textContent = text;

  verifyDialog.show();

  return new Promise((resolve) => {
    resultButton.forEach((btn) => {
      btn.addEventListener("click", function handler(event) {
        event.preventDefault();
        const dataResult = btn.getAttribute("data-result");

        resultButton.forEach((button) => {
          button.removeEventListener("click", handler);
        });
        const result = dataResult?JSON.parse(dataResult):false;
        if(!result){
          verifyHide();
          resolve(false);
        }

        resolve(true);
      }, { once: true });
    });
  });
}

export function verifyHide() {
  verifyDialog?.hide();
}
