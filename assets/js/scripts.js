// JavaScript personalizado pode ser adicionado aqui
document.addEventListener('DOMContentLoaded', function() {
    // Exemplo: Adicionar máscara para telefone
    const telefoneInputs = document.querySelectorAll('input[type="tel"], input[name="telefone"]');
    telefoneInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 11) value = value.substring(0, 11);
            
            if (value.length > 0) {
                value = value.replace(/^(\d{2})(\d)/g, '($1) $2');
                if (value.length > 10) {
                    value = value.replace(/(\d)(\d{4})$/, '$1-$2');
                }
            }
            
            e.target.value = value;
        });
    });
});