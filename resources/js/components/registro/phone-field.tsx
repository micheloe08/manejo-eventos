import { useId } from 'react';

export function formatPhone(digits: string): string {
    const d = digits.slice(0, 10);
    return [d.slice(0, 3), d.slice(3, 6), d.slice(6)].filter(Boolean).join(' ');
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
                    onChange={(e) => onChange(e.target.value.replace(/\D/g, '').slice(0, 10))}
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
