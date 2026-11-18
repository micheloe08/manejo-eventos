export type RegistrationState = 'upcoming' | 'open' | 'closed';

export interface EventProps {
    slug: string;
    name: string;
    description: string | null;
    imageUrl: string | null;
    eventDate: string | null;
    state: RegistrationState;
    opensAt: string;
    closesAt: string;
}

export interface StationProps {
    name: string;
    logoUrl: string | null;
    colorPrimary: string;
    colorSecondary: string;
    textOnPrimary: string;
}

export type QuestionType = 'short_text' | 'long_text' | 'number' | 'currency' | 'date' | 'single_choice' | 'multi_choice' | 'boolean';

export interface Question {
    key: string;
    label: string;
    type: QuestionType;
    required: boolean;
    options: string[];
    helpText: string | null;
}

export interface LookupResult {
    status: 'new' | 'known' | 'already_registered';
    maskedName: string | null;
    maskedEmail: string | null;
    maskedFolio: string | null;
}

export interface SharedData {
    flash: { maskedFolio: string | null };
    [key: string]: unknown;
}
