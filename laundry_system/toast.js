function showToast(message, type = 'info') {
    const existingContainer = document.querySelector('.toast-container');
    if (existingContainer) {
        existingContainer.remove();
    }
    
    const container = document.createElement('div');
    container.className = 'toast-container';
    document.body.appendChild(container);

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    container.appendChild(toast);
    
    setTimeout(() => {
        if (toast.parentNode) {
            toast.remove();
        }
        if (container.children.length === 0) {
            container.remove();
        }
    }, 3000);
}


function showSuccess(message) {
    showToast(message, 'success');
}


function showError(message) {
    showToast(message, 'error');
}


function showInfo(message) {
    showToast(message, 'info');
}