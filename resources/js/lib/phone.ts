/**
 * Convierte lo que la persona escribe o pega en los 10 dígitos nacionales,
 * con las mismas reglas que App\Support\Phone en el servidor.
 */
export type PhoneState = {
    /** Los 10 dígitos nacionales si el número está completo; si no, lo escrito hasta 10 dígitos. */
    national: string;
    /** Hay un celular válido listo para buscar. */
    complete: boolean;
    /** 10 dígitos que empiezan con 52: puede ser un "+52…" a medio escribir, así que conviene esperar más. */
    ambiguous: boolean;
    /** Escribió más de 10 dígitos y todavía no forma un número con prefijo válido. */
    needsMore: boolean;
};

export function phoneState(input: string): PhoneState {
    const d = input.replace(/\D/g, '').slice(0, 13);
    let n: string | null = null;

    if (d.length === 10) n = d;
    else if (d.length === 12 && d.startsWith('52')) n = d.slice(2);
    else if (d.length === 13 && (d.startsWith('521') || d.startsWith('044') || d.startsWith('045'))) n = d.slice(3);

    const complete = n !== null && isValidNational(n);

    return {
        national: n ?? d.slice(0, 10),
        complete,
        ambiguous: complete && d.length === 10 && d.startsWith('52'),
        needsMore: !complete && d.length > 10,
    };
}

export function nationalDigits(input: string): string {
    return phoneState(input).national;
}

/** Un celular mexicano válido: 10 dígitos que no empiezan con 0 ni con 1. */
export function isValidNational(d: string): boolean {
    return /^[2-9]\d{9}$/.test(d);
}
