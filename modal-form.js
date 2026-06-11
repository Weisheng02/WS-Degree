class ModalForm {
    constructor(modalId, formId) {
        this.modal = document.getElementById(modalId);
        this.form = document.getElementById(formId);
    }

    open() {
        if (this.modal) {
            this.modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    }

    close() {
        if (this.modal) {
            this.modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    }

    setData(data) {
        if (this.form) {
            for (const [key, value] of Object.entries(data)) {
                const field = this.form.elements[key];
                if (field) {
                    field.value = value;
                }
            }
        }
    }

    clear() {
        if (this.form) {
            this.form.reset();
        }
    }
}

function showAlert(message, type = 'success') {
    const alertBox = document.createElement('div');
    alertBox.className = `alert alert-${type}`;
    alertBox.style.cssText = `
        position: fixed;
        top: 1rem;
        right: 1rem;
        z-index: 10000;
        max-width: 300px;
        animation: slideIn 0.3s ease;
    `;
    
    alertBox.innerHTML = `
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <i class="bi bi-${type === 'success' ? 'check-circle' : type === 'danger' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(alertBox);
    
    setTimeout(() => {
        alertBox.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => alertBox.remove(), 300);
    }, 3000);
}

// 添加样式
const style = document.createElement('style');
style.innerHTML = `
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

.alert {
    padding: 1rem;
    border-radius: 8px;
    font-size: 0.9rem;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.alert-success {
    background: #ecfdf5;
    color: #065f46;
    border-left: 4px solid #10b981;
}

.alert-danger {
    background: #fef2f2;
    color: #7f1d1d;
    border-left: 4px solid #ef4444;
}

.alert-warning {
    background: #fffbeb;
    color: #78350f;
    border-left: 4px solid #f59e0b;
}

.alert-info {
    background: #eff6ff;
    color: #003da5;
    border-left: 4px solid #0ea5e9;
}
`;
document.head.appendChild(style);
