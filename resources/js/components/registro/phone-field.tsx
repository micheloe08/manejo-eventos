import { useId } from 'react';

/** Muestra "667 123 4567"; si trae prefijo (+52 1, 044…) lo deja tal cual para que se pueda terminar de escribir. */
export function formatPhone(raw: string): string {
    if (raw.length > 10) return raw;
    return [raw.slice(0, 3), raw.slice(3, 6), raw.slice(6)].filter(Boolean).join(' ');
}

export default function PhoneField({ value, onChange, error, busy }: { value: string; onChange: (digits: string) => void; error?: string; busy?: boolean }) {
    const id = useId();

    return (
        <div>
            <label htmlFor={id} className="mb-2 block text-base font-bold">
                Tu celular
            </label>
            <div className="flex items-stretch gap-2">
                <span className="field flex w-auto items-center !px-4 font-bold text-muted" aria-hidden="true">
                    +52
                </span>
                <input
                    id={id}
                    type="tel"
                    inputMode="numeric"
                    autoComplete="tel-national"
                    placeholder="667 123 4567"
                    className="field text-xl tracking-wide tabular-nums"
                    value={formatPhone(value)}
                    onChange={(e) => onChange(e.target.value.replace(/\D/g, '').slice(0, 13))}
                    aria-invalid={error ? 'true' : undefined}
                    aria-describedby={`${id}-help`}
                />
            </div>
            <p id={`${id}-help`} className={`mt-2 text-sm ${error ? 'text-danger' : 'text-muted'}`} role={error ? 'alert' : undefined}>
                {error ?? (busy ? 'Buscando tu registro…' : '10 dígitos, sin lada internacional.')}
            </p>
        </div>
    );
}
