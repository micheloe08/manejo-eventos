import { useId } from 'react';

export default function ConsentFields({
    privacy,
    promo,
    onPrivacy,
    onPromo,
    privacyUrl,
    error,
}: {
    privacy: boolean;
    promo: boolean;
    onPrivacy: (v: boolean) => void;
    onPromo: (v: boolean) => void;
    privacyUrl: string;
    error?: string;
}) {
    const id = useId();
    const box = 'mt-0.5 size-6 shrink-0 accent-[var(--signal)]';

    return (
        <div className="min-w-0 space-y-4 border-t border-line pt-5">
            <label className="flex gap-3 text-base leading-snug">
                <input
                    type="checkbox"
                    className={box}
                    checked={privacy}
                    onChange={(e) => onPrivacy(e.target.checked)}
                    required
                    aria-required="true"
                    aria-invalid={error ? 'true' : undefined}
                    aria-describedby={error ? `${id}-err` : undefined}
                />
                <span className="min-w-0 break-words">
                    Acepto el{' '}
                    <a href={privacyUrl} target="_blank" rel="noopener" className="font-bold text-signal underline underline-offset-4">
                        aviso de privacidad
                    </a>
                    .
                </span>
            </label>
            {error && (
                <p id={`${id}-err`} className="-mt-2 text-sm text-danger">
                    {error}
                </p>
            )}
            <label className="flex gap-3 text-base leading-snug text-muted">
                <input type="checkbox" className={box} checked={promo} onChange={(e) => onPromo(e.target.checked)} />
                <span className="min-w-0 break-words">Quiero recibir promociones y avisos de las estaciones de GPM.</span>
            </label>
        </div>
    );
}
