import { SecureAjax } from "@/app/ajax";
import { getAppLocal } from "@/app/app-locals";
import { CreateValidator } from "@/utils/validations/validate";
document.addEventListener("DOMContentLoaded", onHomePageLoaded);

function onHomePageLoaded() {

  const form = document.querySelector("form.login");

  const isProduction = getAppLocal('isProduction');

  if(!isProduction){
    form.elements.mobile.value = '9876543210';
    form.elements.password.value = 'Password@123';
  }

  const validator = CreateValidator(form);

  validator.watch();

  form.addEventListener("submit", async (event) => {
    event.preventDefault();

    const data = Object.fromEntries(new FormData(form));

    if (!validator.validate(data)) return;

    const response = await SecureAjax.post("guest/login",data);

    console.log(response);
  });
}
