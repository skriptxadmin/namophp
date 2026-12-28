import { verifyHide, verifyShow } from "@/app/dialog-verify";
import  {SecureAjax} from "@/app/ajax";

document.addEventListener("DOMContentLoaded", function () {
  const btnLogout = document.querySelector("button.btn-logout");
  if(!btnLogout) return;
 
  btnLogout.addEventListener("click", async function () {
    const options = {
      title: "Confirm",
      text: "Are you sure you want to logout",
    };
    const result = await verifyShow(options);
    if (!result) {
      return;
    }          

    const response = await SecureAjax('user/logout')
    verifyHide();

  });
});
