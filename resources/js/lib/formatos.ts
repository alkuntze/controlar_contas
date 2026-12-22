const moeda = new Intl.NumberFormat('pt-BR', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

/** 1234.5 → "1.234,50" (sem o "R$"). */
export function formatarValor(valor: number | null | undefined): string {
    return valor === null || valor === undefined ? '' : moeda.format(valor);
}

/** 1234.5 → "R$ 1.234,50". */
export function formatarMoeda(valor: number | null | undefined): string {
    return valor === null || valor === undefined
        ? '—'
        : `R$ ${moeda.format(valor)}`;
}

/** Data ISO (2026-12-03) → 03/12/2026. */
export function formatarData(data: string | null | undefined): string {
    if (!data) {
        return '';
    }

    const [ano, mes, dia] = data.slice(0, 10).split('-');

    return `${dia}/${mes}/${ano}`;
}

/**
 * Máscara de dinheiro "caixa registradora": só se digitam números e os dois últimos
 * viram os centavos ("572501" → "5.725,01"). É o formato que o backend valida e converte.
 */
export function mascararValor(valor: string): string {
    const digitos = valor.replace(/\D/g, '').replace(/^0+(?=\d)/, '');

    if (digitos === '') {
        return '';
    }

    const completo = digitos.padStart(3, '0');
    const centavos = completo.slice(-2);
    const inteiro = completo
        .slice(0, -2)
        .replace(/^0+(?=\d)/, '')
        .replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    return `${inteiro},${centavos}`;
}
