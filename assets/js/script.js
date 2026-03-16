// ===== Mobile Menu Toggle =====
document.addEventListener('DOMContentLoaded', function() {
    // Create mobile menu button
    const mobileToggle = document.createElement('button');
    mobileToggle.className = 'mobile-menu-toggle';
    mobileToggle.innerHTML = '☰';
    mobileToggle.setAttribute('aria-label', 'Toggle Menu');
    document.body.appendChild(mobileToggle);
    
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    
    // Toggle sidebar on mobile
    mobileToggle.addEventListener('click', function() {
        sidebar.classList.toggle('active');
        this.innerHTML = sidebar.classList.contains('active') ? '✕' : '☰';
    });
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        const isMobile = window.innerWidth <= 768;
        if (isMobile && 
            !sidebar.contains(event.target) && 
            !mobileToggle.contains(event.target) &&
            sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
            mobileToggle.innerHTML = '☰';
        }
    });
    
    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('active');
            mobileToggle.innerHTML = '☰';
        }
    });
});

// ===== Table Responsive Helper =====
function makeTableResponsive() {
    const tables = document.querySelectorAll('table');
    tables.forEach(table => {
        const container = table.parentElement;
        if (!container.classList.contains('table-container')) {
            const wrapper = document.createElement('div');
            wrapper.className = 'table-container';
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        }
    });
}

// ===== Search Debounce =====
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// ===== Modal Handler =====
class Modal {
    constructor() {
        this.modals = [];
        this.init();
    }
    
    init() {
        // Create modal container if not exists
        if (!document.querySelector('.modal-container')) {
            const container = document.createElement('div');
            container.className = 'modal-container';
            document.body.appendChild(container);
        }
    }
    
    open(content, options = {}) {
        const modal = document.createElement('div');
        modal.className = 'modal active';
        
        const modalContent = document.createElement('div');
        modalContent.className = 'modal-content';
        
        // Header
        const header = document.createElement('div');
        header.className = 'modal-header';
        
        const title = document.createElement('h3');
        title.textContent = options.title || 'Modal';
        
        const closeBtn = document.createElement('button');
        closeBtn.className = 'modal-close';
        closeBtn.innerHTML = '&times;';
        closeBtn.onclick = () => this.close(modal);
        
        header.appendChild(title);
        header.appendChild(closeBtn);
        
        // Body
        const body = document.createElement('div');
        body.className = 'modal-body';
        
        if (typeof content === 'string') {
            body.innerHTML = content;
        } else {
            body.appendChild(content);
        }
        
        modalContent.appendChild(header);
        modalContent.appendChild(body);
        modal.appendChild(modalContent);
        
        document.querySelector('.modal-container').appendChild(modal);
        this.modals.push(modal);
        
        // Close on outside click
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                this.close(modal);
            }
        });
    }
    
    close(modal) {
        modal.classList.remove('active');
        setTimeout(() => {
            modal.remove();
            this.modals = this.modals.filter(m => m !== modal);
        }, 300);
    }
    
    closeAll() {
        this.modals.forEach(modal => this.close(modal));
    }
}

// ===== Toast Notification =====
class Toast {
    constructor() {
        this.container = document.createElement('div');
        this.container.className = 'toast-container';
        this.container.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        `;
        document.body.appendChild(this.container);
    }
    
    show(message, type = 'info', duration = 3000) {
        const toast = document.createElement('div');
        toast.className = `alert alert-${type}`;
        toast.style.cssText = `
            margin-bottom: 10px;
            min-width: 250px;
            animation: slideIn 0.3s ease;
        `;
        
        const icon = this.getIcon(type);
        toast.innerHTML = `${icon} ${message}`;
        
        this.container.appendChild(toast);
        
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }
    
    getIcon(type) {
        const icons = {
            success: '✅',
            error: '❌',
            warning: '⚠️',
            info: 'ℹ️'
        };
        return icons[type] || 'ℹ️';
    }
}

// ===== Add animations =====
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    @keyframes fadeOut {
        from { opacity: 1; }
        to { opacity: 0; }
    }
`;
document.head.appendChild(style);

// Initialize global instances
const modal = new Modal();
const toast = new Toast();

// ===== Form Validation =====
class FormValidator {
    constructor(form) {
        this.form = form;
        this.errors = [];
        this.init();
    }
    
    init() {
        this.form.addEventListener('submit', (e) => {
            if (!this.validate()) {
                e.preventDefault();
                this.showErrors();
            }
        });
    }
    
    validate() {
        this.errors = [];
        const inputs = this.form.querySelectorAll('input[required], select[required], textarea[required]');
        
        inputs.forEach(input => {
            if (!input.value.trim()) {
                this.errors.push({
                    field: input,
                    message: `${input.getAttribute('placeholder') || 'Field ini'} harus diisi`
                });
            }
        });
        
        // Email validation
        const emailInputs = this.form.querySelectorAll('input[type="email"]');
        emailInputs.forEach(input => {
            if (input.value && !this.isValidEmail(input.value)) {
                this.errors.push({
                    field: input,
                    message: 'Format email tidak valid'
                });
            }
        });
        
        return this.errors.length === 0;
    }
    
    isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }
    
    showErrors() {
        this.errors.forEach(error => {
            const field = error.field;
            field.classList.add('error');
            
            const errorMsg = document.createElement('span');
            errorMsg.className = 'error-message';
            errorMsg.textContent = error.message;
            errorMsg.style.cssText = `
                color: var(--danger-color);
                font-size: 12px;
                margin-top: 5px;
                display: block;
            `;
            
            field.parentNode.appendChild(errorMsg);
            
            field.addEventListener('input', () => {
                field.classList.remove('error');
                if (errorMsg.parentNode) {
                    errorMsg.remove();
                }
            }, { once: true });
        });
    }
}

// ===== Auto-initialize on page load =====
document.addEventListener('DOMContentLoaded', function() {
    makeTableResponsive();
    
    // Initialize form validators
    document.querySelectorAll('form').forEach(form => {
        new FormValidator(form);
    });
    
    // Add smooth scrolling
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
});