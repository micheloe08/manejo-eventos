import type { Question } from '@/types';
import { useId } from 'react';

type Value = string | string[] | boolean | undefined;

export default function QuestionField({ q, value, onChange, error }: { q: Question; value: Value; onChange: (v: Value) => void; error?: string }) {
    const id = useId();
    const label = (
        <span className="mb-2 block text-base font-bold">
            {q.label}
            {!q.required && <span className="ml-1 font-normal text-muted">(opcional)</span>}
        </span>
    );
    const help = (q.helpText || error) && (
        <p className={`mt-2 text-sm ${error ? 'text-danger' : 'text-muted'}`} role={error ? 'alert' : undefined}>
            {error ?? q.helpText}
        </p>
    );
    const invalid = error ? 'true' : undefined;

    if (q.type === 'single_choice' || q.type === 'multi_choice') {
        const multi = q.type === 'multi_choice';
        const selected = multi ? ((value as string[]) ?? []) : [value as string];
        return (
            <fieldset>
                <legend>{label}</legend>
                <div className="flex flex-wrap gap-2">
                    {q.options.map((opt) => {
                        const on = selected.includes(opt);
                        return (
                            <label key={opt} className={`cursor-pointer rounded-full border-[1.5px] px-4 py-2.5 text-base transition-colors ${on ? 'border-signal bg-signal text-night font-bold' : 'border-line bg-panel-2'}`}>
                                <input
                                    type={multi ? 'checkbox' : 'radio'}
                                    name={q.key}
                                    className="sr-only"
                                    checked={on}
                                    onChange={() => onChange(multi ? (on ? selected.filter((s) => s !== opt) : [...selected, opt]) : opt)}
                                />
                                {opt}
                            </label>
                        );
                    })}
                </div>
                {help}
            </fieldset>
        );
    }

    if (q.type === 'boolean') {
        return (
            <fieldset>
                <legend>{label}</legend>
                <div className="flex gap-2">
                    {[
                        ['Sí', true],
                        ['No', false],
                    ].map(([text, v]) => (
                        <label key={String(v)} className={`cursor-pointer rounded-full border-[1.5px] px-5 py-2.5 ${value === v ? 'border-signal bg-signal font-bold text-night' : 'border-line bg-panel-2'}`}>
                            <input type="radio" name={q.key} className="sr-only" checked={value === v} onChange={() => onChange(v as boolean)} />
                            {text as string}
                        </label>
                    ))}
                </div>
                {help}
            </fieldset>
        );
    }

    const common = {
        id,
        className: 'field',
        value: (value as string) ?? '',
        'aria-invalid': invalid,
        onChange: (e: { target: { value: string } }) => onChange(e.target.value),
    } as const;

    return (
        <div>
            <label htmlFor={id}>{label}</label>
            {q.type === 'long_text' ? (
                <textarea {...common} rows={4} maxLength={2000} />
            ) : q.type === 'currency' ? (
                <div className="relative">
                    <span className="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-muted">$</span>
                    <input {...common} type="text" inputMode="decimal" className="field !pl-8 tabular-nums" placeholder="0.00" />
                </div>
            ) : (
                <input {...common} type={q.type === 'number' ? 'number' : q.type === 'date' ? 'date' : 'text'} inputMode={q.type === 'number' ? 'numeric' : undefined} maxLength={255} />
            )}
            {help}
        </div>
    );
}
