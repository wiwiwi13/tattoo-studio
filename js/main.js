// js/main.js
function initBurgerMenu() {
    const burger = document.getElementById('burger');
    const navMenu = document.getElementById('navMenu');
    const overlay = document.getElementById('overlay');
    
    if (!burger || !navMenu) return;
    
    burger.addEventListener('click', () => {
        burger.classList.toggle('active');
        navMenu.classList.toggle('active');
        if (overlay) overlay.classList.toggle('active');
        document.body.style.overflow = navMenu.classList.contains('active') ? 'hidden' : '';
    });
    
    if (overlay) {
        overlay.addEventListener('click', () => {
            burger.classList.remove('active');
            navMenu.classList.remove('active');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    }
    
    document.querySelectorAll('.nav-menu a').forEach(link => {
        link.addEventListener('click', () => {
            burger.classList.remove('active');
            navMenu.classList.remove('active');
            if (overlay) overlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    });
}

function updateAuthLink() {
    const token = localStorage.getItem('token');
    const authLink = document.getElementById('authLink');
    
    if (!authLink) return;
    
    if (token) {
        try {
            const userData = JSON.parse(atob(token));
            
            if (userData.role === 'admin') {
                authLink.textContent = 'Админ панель';
                authLink.href = 'admin-panel.html';
            } else if (userData.role === 'master') {
                authLink.textContent = 'Панель мастера';
                authLink.href = 'master-panel.html';
            } else {
                authLink.textContent = 'Профиль';
                authLink.href = 'profile.html';
            }
        } catch(e) {
            authLink.textContent = 'Войти';
            authLink.href = 'login.html';
        }
    } else {
        authLink.textContent = 'Войти';
        authLink.href = 'login.html';
    }
}

window.addEventListener('scroll', () => {
    const navbar = document.querySelector('.navbar');
    if (navbar && window.scrollY > 50) {
        navbar.classList.add('scrolled');
    } else if (navbar) {
        navbar.classList.remove('scrolled');
    }
});

const observerOptions = { threshold: 0.1, rootMargin: '0px 0px -50px 0px' };
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
            observer.unobserve(entry.target);
        }
    });
}, observerOptions);

document.querySelectorAll('.card, .portfolio-card, .feature-card').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(30px)';
    el.style.transition = 'all 0.6s ease';
    observer.observe(el);
});

document.addEventListener('DOMContentLoaded', () => {
    initBurgerMenu();
    updateAuthLink();
});

// Глобальная функция выхода
window.logout = function() {
    localStorage.removeItem('token');
    localStorage.removeItem('userRole');
    window.location.href = 'index.html';
};

updateAuthLink();