import { Head } from '@inertiajs/react';

export default function Empty() {
    return (
        <main className="flex min-h-dvh flex-col items-center justify-center px-6 text-center">
            <Head title="GPM Registros" />
            <p className="font-display text-4xl font-extrabold uppercase [font-stretch:130%]">Próximamente</p>
            <p className="mt-3 max-w-sm text-muted">Por ahora no hay registros abiertos. Escucha tu estación favorita de GPM para enterarte del próximo evento.</p>
        </main>
    );
}
