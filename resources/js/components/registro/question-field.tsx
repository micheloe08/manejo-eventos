import type { Question } from '@/types';
import { useId } from 'react';

type Value = string | string[] | boolean | undefined;

const pill = 'pill max-w-full cursor-pointer rounded-full border-[1.5px] text-base break-words transition-colors';

export default function QuestionField({ q, value, onChange, error }: { q: Question; value: Value; onChange: (v: Value) => void; error?: string }) {
    const id = useId();
    const helpId = `${id}-help`;
    const errId = `${id}-err`;
    const describedBy = [q.helpText ? helpId : null, error ? errId : null].filter(Boolean).join(' ') || undefined;
    const invalid = error ? ('true' as const) : undefined;

    const labelText = (
        <>
            {q.label}
            {!q.required && (
                <>
                    {' '}
                    <span className="font-normal text-muted">(opcional)</span>
                </>
            )}
        </>
    );
    const hints = (
        <>
            {q.helpText && (
                <p id={helpId} className="mt-2 text-sm break-words text-muted">
                    {q.helpText}
                </p>
            )}
            {error && (
                <p id={errId} className="mt-2 text-sm break-words text-danger">
                    {error}
                </p>
            )}
        </>
    );

    if (q.type === 'single_choice' || q.type === 'multi_choice') {
        const multi = q.type === 'multi_choice';
        const selected = multi ? ((value as string[]) ?? []) : [value as string];
        return (
            <fieldset className="min-w-0">
                <legend className="mb-2 block text-base font-bold break-words">
                    {labelText}
                    {multi && q.required && <span className="font-normal text-muted"> (elige al menos una)</span>}
                </legend>
                <div
                    role={multi ? 'group' : 'radiogroup'}
                    aria-required={!multi && q.required ? true : undefined}
                    aria-invalid={invalid}
                    aria-describedby={describedBy}
                    className="flex flex-wrap gap-2"
                >
                    {q.options.map((opt, i) => {
                        const on = selected.includes(opt);
                        return (
                            <label key={opt} className={`${pill} px-4 py-2.5 ${on ? 'border-signal bg-signal font-bold text-night' : 'border-field-line bg-panel-2'}`}>
                                <input
                                    type={multi ? 'checkbox' : 'radio'}
                                    name={q.key}
                                    className="sr-only"
                                    checked={on}
                                    required={!multi && q.required}
                                    aria-invalid={i === 0 ? invalid : undefined}
                                    onChange={() => onChange(multi ? (on ? selected.filter((s) => s !== opt) : [...selected, opt]) : opt)}
                                />
                                {opt}
                            </label>
                        );
                    })}
                </div>
                {hints}
            </fieldset>
        );
    }

    if (q.type === 'boolean') {
        return (
            <fieldset className="min-w-0">
                <legend className="mb-2 block text-base font-bold break-words">{labelText}</legend>
                <div role="radiogroup" aria-required={q.required || undefined} aria-invalid={invalid} aria-describedby={describedBy} className="flex flex-wrap gap-2">
                    {(
                        [
                            ['Sí', true],
                            ['No', false],
                        ] as const
                    ).map(([text, v], i) => (
                        <label key={String(v)} className={`${pill} px-5 py-2.5 ${value === v ? 'border-signal bg-signal font-bold text-night' : 'border-field-line bg-panel-2'}`}>
                            <input
                                type="radio"
                                name={q.key}
                                className="sr-only"
                                checked={value === v}
                                required={q.required}
                                aria-invalid={i === 0 ? invalid : undefined}
                                onChange={() => onChange(v)}
                            />
                            {text}
                        </label>
                    ))}
                </div>
                {hints}
            </fieldset>
        );
    }

    const common = {
        id,
        className: 'field',
        value: (value as string) ?? '',
        required: q.required,
        'aria-required': q.required || undefined,
        'aria-invalid': invalid,
        'aria-describedby': describedBy,
        onChange: (e: { target: { value: string } }) => onChange(e.target.value),
    } as const;

    return (
        <div className="min-w-0">
            <label htmlFor={id} className="mb-2 block text-base font-bold break-words">
                {labelText}
            </label>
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
            {hints}
        </div>
    );
}
