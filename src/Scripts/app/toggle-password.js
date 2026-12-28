export async function initTogglePassword(){
    const togglePasswords = document.querySelectorAll(".button-toggle-password");
    togglePasswords.forEach(ele =>{
        ele.addEventListener('click', function(event){
            const field = event.target.closest('.form-field');
            if(!field) return;
            const inputPassword = field.querySelector('input[type="password"]');
            if(!inputPassword) return;
            inputPassword.setAttribute('type','text');
            ele.setAttribute('disabled', true);
            setTimeout(()=>{
            ele.removeAttribute('disabled');
            inputPassword.setAttribute('type','password');
            },1000);
        })
    })
}