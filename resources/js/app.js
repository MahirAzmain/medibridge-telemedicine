import './bootstrap';

const menuButton = document.querySelector('[data-menu-button]');
const menu = document.querySelector('[data-menu]');

menuButton?.addEventListener('click', () => {
    const open = document.body.classList.toggle('menu-opened');
    menuButton.setAttribute('aria-expanded', String(open));
});

document.querySelectorAll('[data-menu] a').forEach((link) => link.addEventListener('click', () => {
    document.body.classList.remove('menu-opened');
    menuButton?.setAttribute('aria-expanded', 'false');
}));

const registerForm = document.querySelector('[data-register-form]');
const doctorFields = document.querySelector('[data-doctor-fields]');

function syncRoleFields() {
    if (!registerForm || !doctorFields) return;
    const isDoctor = registerForm.querySelector('input[name="role"]:checked')?.value === 'doctor';
    doctorFields.classList.toggle('visible', isDoctor);
    doctorFields.querySelectorAll('input').forEach((input) => {
        input.required = isDoctor;
    });
}

registerForm?.querySelectorAll('input[name="role"]').forEach((input) => input.addEventListener('change', syncRoleFields));
syncRoleFields();
