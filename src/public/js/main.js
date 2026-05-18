// Scripts principales de la aplicación SIGA - Milano

document.addEventListener('DOMContentLoaded', () => {
    // Desvanecer alertas automáticamente después de 4 segundos
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.remove();
            }, 500);
        }, 4000);
    });
});
