/**
 * Convierte lo que la persona escribe o pega en los 10 dígitos nacionales,
 * con las mismas reglas que App\Support\Phone en el servidor.
 */
export function nationalDigits(input: string): string {
    let d = input.replace(/\D/g, '').slice(0, 13);

    if (d.length > 10) {
        if (d.length === 13 && d.startsWith('521')) d = d.slice(3);
        else if (d.length === 13 && (d.startsWith('044') || d.startsWith('045'))) d = d.slice(3);
        else if (d.length === 12 && d.startsWith('52')) d = d.slice(2);
    }

    return d.slice(0, 10);
}

/** Un celular mexicano válido: 10 dígitos que no empiezan con 0 ni con 1. */
export function isValidNational(d: string): boolean {
    return /^[2-9]\d{9}$/.test(d);
}
