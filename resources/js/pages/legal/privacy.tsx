import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

interface Props {
    site: string;
    siteUrl: string;
}

const RESPONSABLE = 'GRUPO PROMOMEDIOS GPM';

export default function Privacy({ site, siteUrl }: Props) {
    const web = (
        <a href={siteUrl} className="font-bold text-signal underline underline-offset-4 [overflow-wrap:anywhere]">
            {site}
        </a>
    );

    return (
        <main className="mx-auto max-w-[68ch] px-5 pt-10 pb-20 sm:pt-16">
            <Head title="Aviso de privacidad · Grupo Promomedios GPM" />
            <Link href="/" className="text-base text-muted underline underline-offset-4">
                Volver al registro
            </Link>

            <h1 className="mt-8 font-display text-4xl leading-none font-extrabold uppercase [font-stretch:125%] sm:text-5xl">Aviso de privacidad</h1>

            <div className="mt-8 space-y-5 text-[1.0625rem] leading-relaxed text-text/90">
                <p>
                    {RESPONSABLE} (en adelante “El Responsable”), pone a su disposición el presente Aviso de Privacidad a fin de dar cumplimiento a la Ley Federal de
                    Protección de Datos Personales en Posesión de los Particulares, así como su Reglamento (en adelante la “Ley”),y a su vez para informar el tratamiento
                    que le da a los datos personales, datos personales financieros o patrimoniales, garantizando en todo momento la forma en que se obtienen, usan,
                    divulgan y/o almacenan éstos datos.
                </p>

                <Section title="Datos Personales sujetos a tratamiento">
                    <p>
                        Los datos personales que usted proporcione o ha proporcionado a El Responsable, por escrito, verbalmente o a través de la página web {web}{' '}
                        mediante la utilización de los servicios en línea, así como por otros medios, son los siguientes: nombre y apellidos, correo electrónico y
                        teléfono.
                    </p>
                </Section>

                <Section title="Datos Personales Financieros o patrimoniales y sensibles">
                    <p>
                        Le informamos que para cumplir con las finalidades previstas en este Aviso de Privacidad son, serán o han sido recabados y tratados, a través de
                        los medios antes señalados, los siguientes datos personales financieros o patrimoniales, y/o sensibles: números de cuentas bancarias,
                        información fiscal, agregar los que se necesiten.
                    </p>
                    <p>
                        Los datos personales, financieros o patrimoniales y/o sensibles antes detallados son recabados y tratados bajo estrictas medidas de seguridad
                        administrativas, garantizando en todo momento su confidencialidad y siendo necesarios para llevar a cabo adecuadamente los servicios
                        proporcionados por El Responsable a favor del Titular.
                    </p>
                </Section>

                <Section title="Finalidades y/o Usos de los Datos Personales">
                    <p>
                        Sus datos personales, datos personales financieros o patrimoniales y datos personales sensibles serán recabados y tratados, para las siguientes
                        finalidades: enviar comunicados, informar sobre eventos, así como para cumplir con los requerimientos de dicha Autoridad y/o cualquier otra
                        Autoridad Gubernamental, para evaluar la calidad de los servicios brindados y realizar cualquier estudio estadístico sobre estos, para llevar a
                        cabo publicaciones de cualquier tipo.
                    </p>
                    <p>
                        El Responsable durante el uso y tratamiento de los datos personales, datos financieros o patrimoniales y/o sensibles observa en todo momento los
                        principios de licitud, consentimiento, información, calidad, finalidad, lealtad, proporcionalidad y responsabilidad establecidos en la Ley.
                    </p>
                </Section>

                <Section title="Transferencia de Datos Personales">
                    <p>
                        Para poder llevar a cabo las finalidades descritas en el presente Aviso de Privacidad, sus datos personales, datos personales o patrimoniales y/o
                        datos personales sensibles pueden ser transferidos y tratados dentro del país por personas distintas a El Responsable. Su información puede ser
                        compartida con sociedades o personas proveedoras de servicios para el cumplimiento de las obligaciones contraídas. El Responsable se asegurará,
                        mediante la firma de varios convenios y/o la adopción de otros documentos vinculados de que dichos terceros mantengan medidas de seguridad,
                        administrativas físicas y técnicas para salvaguardar los datos personales para las finalidades para las cuales fueron contratadas y de acuerdo a lo
                        establecido en el presente Aviso de Privacidad. De igual forma, El Responsable, no cederá, venderá o transferirá sus datos personales, datos
                        personales financieros o patrimoniales y/o datos personales sensibles, sin su consentimiento, a terceros, no relacionados con la referida empresa.
                    </p>
                </Section>

                <Section title="Seguridad respecto a sus Datos Personales">
                    <p>
                        El Responsable ha adoptado las medidas de seguridad, administrativas, técnicas y físicas, necesarias para proteger sus datos personales, datos
                        financieros o patrimoniales y/o datos personales sensibles contra daño, pérdida, alteración, destrucción o el uso, acceso o tratamiento no
                        autorizado. El acceso a sus datos personales, datos personales financieros o patrimoniales y/o datos personales sensibles se limitará a las
                        personas que necesiten tener acceso a dicha información, con el propósito de llevar a cabo las finalidades identificadas en este Aviso de
                        Privacidad.
                    </p>
                </Section>

                <Section title="Derechos que le corresponden respecto a sus Datos Personales">
                    <p>
                        Usted podrá ejercitar ante El Responsable, los derechos de acceso, rectificación, cancelación y oposición (Derechos “ARCO”), establecidos en la
                        Ley. Asimismo, podrá revocar, en todo momento, el consentimiento que haya otorgado y que fuese necesario para el tratamiento de sus datos
                        personales, datos personales financieros o patrimoniales y/o datos personales sensibles, así como que se solicitar que se eliminen, límite el uso o
                        divulgación de los mismos.
                    </p>
                </Section>

                <Section title="Cambios al Aviso de Privacidad">
                    <p>
                        El Responsable se reserva el derecho de actualizar y/o modificar en cualquier momento, total o parcialmente, el presente Aviso de Privacidad, a
                        efecto de atender cualquier novedad legislativa o jurisprudencial, así como por políticas internas o requerimientos necesarios para prestar los
                        servicios que ofrece por lo que en caso de que exista alguna actualización o modificación se pondrá a su disposición la versión actualizada de
                        dicho documento a través de la página de internet {web} así como también por correo electrónico, el cual será enviado a la última dirección de
                        correo electrónico que nos haya sido proporcionada y/o directamente en la página de Internet {web}. En este sentido, será responsabilidad y
                        obligación del titular informar a El Responsable de cualquier modificación o actualización de su correo electrónico.
                    </p>
                    <p>
                        Leído y entendido el presente se entiende que usted otorga su consentimiento expreso para el tratamiento y transmisión de sus datos personales,
                        datos financieros o patrimoniales y/o datos personales sensibles, para llevar a cabo las finalidades aquí descritas.
                    </p>
                    <p>
                        El consentimiento que aquí se exterioriza podrá documentarse requiriendo la firma autógrafa, firma electrónica o cualquier otro mecanismo que
                        exista o pueda existir.
                    </p>
                </Section>
            </div>
        </main>
    );
}

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="space-y-4 border-t border-line pt-6">
            <h2 className="font-display text-xl font-bold [font-stretch:110%]">{title}</h2>
            {children}
        </section>
    );
}
