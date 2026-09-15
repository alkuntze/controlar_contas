import './bootstrap';
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';
import ApexCharts from 'apexcharts';

window.Swal = Swal;
window.ApexCharts = ApexCharts;

/**
 * Máscara monetária pt-BR estilo "caixa registradora": o usuário digita
 * apenas números e os dois últimos dígitos viram sempre os centavos
 * (ex.: "572501" -> "5.725,01"). Usada nos campos de valor via x-on:input.
 */
window.moneyMask = (value) => {
    const digits = (value ?? '').replace(/\D/g, '').replace(/^0+(?=\d)/, '');

    if (digits === '') {
        return '';
    }

    const padded = digits.padStart(3, '0');
    const cents = padded.slice(-2);
    const integer = padded.slice(0, -2).replace(/^0+(?=\d)/, '');
    const withThousands = integer.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    return `${withThousands},${cents}`;
};

/**
 * Reskin do SweetAlert2 para o padrão visual "Livro-Caixa" do sistema
 * (ink/paper/gold, Fraunces no título, Archivo no corpo) em vez do visual
 * genérico padrão da biblioteca. `buttonsStyling: false` desliga o CSS
 * embutido do SweetAlert nos botões para que nossas classes .btn-* (as
 * mesmas usadas no resto do sistema) controlem 100% da aparência.
 */
const swalBaseClasses = {
    popup: 'rounded-lg border border-rule font-sans shadow-lg',
    title: 'font-serif text-2xl text-ink',
    htmlContainer: 'text-sm text-ink-soft',
    icon: 'border-none',
};

window.confirmAction = (message, options = {}) => Swal.fire({
    title: message,
    icon: 'warning',
    iconColor: '#b4841a',
    showCancelButton: true,
    confirmButtonText: options.confirmButtonText ?? 'Confirmar',
    cancelButtonText: 'Cancelar',
    reverseButtons: true,
    buttonsStyling: false,
    customClass: { ...swalBaseClasses, confirmButton: 'btn-danger', cancelButton: 'btn-ghost' },
    ...options,
}).then((result) => result.isConfirmed);

window.flashToast = (message, icon = 'success') => Swal.fire({
    toast: true,
    position: 'top-end',
    icon,
    title: message,
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    customClass: { popup: 'rounded-lg border border-rule font-sans shadow-lg', title: 'text-sm text-ink' },
});

document.addEventListener('livewire:init', () => {
    Livewire.on('toast', ({ message, icon }) => window.flashToast(message, icon ?? 'success'));

    /**
     * Por padrão, o Livewire usa um confirm() nativo do navegador quando uma
     * requisição expira (419, sessão/CSRF vencidos). Substituímos por um
     * SweetAlert para manter o padrão visual do sistema.
     */
    Livewire.hook('request', ({ fail }) => {
        fail(({ status, preventDefault }) => {
            if (status === 419) {
                preventDefault();

                Swal.fire({
                    title: 'Sessão expirada',
                    text: 'Sua sessão expirou. A página será recarregada.',
                    icon: 'warning',
                    iconColor: '#b4841a',
                    confirmButtonText: 'Recarregar',
                    buttonsStyling: false,
                    customClass: { ...swalBaseClasses, confirmButton: 'btn-primary' },
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                }).then(() => window.location.reload());
            }
        });
    });
});
