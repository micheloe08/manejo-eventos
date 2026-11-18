<?php

namespace App\Http\Requests;

use App\Enums\QuestionType;
use App\Models\Event;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');

        $rules = [
            'phone' => ['required', 'string', 'max:30'],
            'full_name' => ['nullable', 'string', 'min:3', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'answers' => ['nullable', 'array'],
            'privacy' => ['accepted'],
            'promo' => ['boolean'],
            'website' => ['nullable', 'string'],
        ];

        foreach ($event->questions()->get() as $q) {
            $field = "answers.{$q->key}";
            $base = [$q->required ? 'required' : 'nullable'];

            $rules[$field] = match ($q->type) {
                QuestionType::ShortText => [...$base, 'string', 'max:255'],
                QuestionType::LongText => [...$base, 'string', 'max:2000'],
                QuestionType::Number => [...$base, 'numeric'],
                QuestionType::Currency => [...$base, 'numeric', 'min:0', 'max:999999999'],
                QuestionType::Date => [...$base, 'date'],
                QuestionType::SingleChoice => [...$base, 'string', Rule::in($q->options ?? [])],
                QuestionType::MultiChoice => [...$base, 'array'],
                QuestionType::Boolean => [...$base, 'boolean'],
            };

            if ($q->type === QuestionType::MultiChoice) {
                $rules["{$field}.*"] = [Rule::in($q->options ?? [])];
            }
        }

        return $rules;
    }

    public function attributes(): array
    {
        $event = $this->route('event');

        return $event->questions()->get()->toBase()
            ->mapWithKeys(fn ($q) => ["answers.{$q->key}" => $q->label])
            ->merge(['full_name' => 'nombre completo', 'email' => 'correo', 'privacy' => 'aviso de privacidad'])
            ->all();
    }

    public function messages(): array
    {
        return ['privacy.accepted' => 'Debes aceptar el aviso de privacidad.'];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if (filled($this->input('website'))) {
                $validator->errors()->add('form', 'No pudimos procesar tu registro.');
            }

            if (Phone::normalize($this->input('phone')) === null) {
                $validator->errors()->add('phone', 'Ingresa un celular de 10 dígitos');
            }

            $state = $this->route('event')->registrationState();
            if ($state !== 'open') {
                $validator->errors()->add('form', $state === 'upcoming' ? 'Próximamente' : 'Registro cerrado');
            }
        }];
    }

    public function normalizedPhone(): string
    {
        return Phone::normalize($this->input('phone'));
    }
}
