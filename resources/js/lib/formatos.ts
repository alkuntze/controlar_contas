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

/** "1.234,56" → 1234.56 (texto vazio ou inválido → 0). */
export function lerValor(valor: string): number {
    const numero = Number(valor.replace(/\./g, '').replace(',', '.'));

    return Number.isFinite(numero) ? numero : 0;
}

const nomeMes = new Intl.DateTimeFormat('pt-BR', {
    month: 'long',
    year: 'numeric',
});

/** "2026-12" → "Dezembro de 2026". */
export function formatarMes(mes: string): string {
    const [ano, numero] = mes.split('-').map(Number);
    const texto = nomeMes.format(new Date(ano, numero - 1, 1));

    return texto.charAt(0).toUpperCase() + texto.slice(1);
}

/** "2026-12" + 1 → "2027-01". */
export function somarMes(mes: string, quantos: number): string {
    const [ano, numero] = mes.split('-').map(Number);
    const data = new Date(ano, numero - 1 + quantos, 1);

    return `${data.getFullYear()}-${String(data.getMonth() + 1).padStart(2, '0')}`;
}

/** Hoje no fuso do aparelho, em ISO (2026-12-22). */
export function hojeIso(): string {
    const d = new Date();

    return new Date(d.getTime() - d.getTimezoneOffset() * 60000)
        .toISOString()
        .slice(0, 10);
}
