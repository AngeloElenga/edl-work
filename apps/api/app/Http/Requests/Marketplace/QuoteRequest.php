<?php

namespace App\Http\Requests\Marketplace;

use App\Enums\Currency;
use App\Services\Marketplace\QuoteService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class QuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'amount' => [$required, 'integer', 'min:1', 'max:100000000'],
            'currency' => [$required, Rule::enum(Currency::class)],
            'delivery_days' => [$required, 'integer', 'min:1', 'max:730'],
            'starts_on' => ['sometimes', 'nullable', 'date', 'after_or_equal:today'],
            'message' => [$required, 'string', 'min:30', 'max:5000'],
            'milestones' => ['sometimes', 'array', 'max:'.QuoteService::MAX_MILESTONES],
            'milestones.*.title' => ['required', 'string', 'min:3', 'max:150'],
            'milestones.*.description' => ['nullable', 'string', 'max:1000'],
            'milestones.*.amount' => ['required', 'integer', 'min:1'],
            'milestones.*.due_in_days' => ['required', 'integer', 'min:1', 'max:730'],
            'warranty' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'conditions' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'valid_until' => ['sometimes', 'nullable', 'date', 'after_or_equal:today'],
            'ai_assisted' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $days = $this->input('delivery_days', $this->route('quote')?->delivery_days);
                foreach ((array) $this->input('milestones', []) as $index => $item) {
                    if (is_array($item) && $days !== null && (int) ($item['due_in_days'] ?? 0) > (int) $days) {
                        $validator->errors()->add("milestones.{$index}.due_in_days", 'Un jalon ne peut pas dépasser le délai total du devis.');
                    }
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'amount' => 'prix', 'currency' => 'devise', 'delivery_days' => 'délai', 'starts_on' => 'date de début', 'message' => 'démarche proposée',
            'milestones.*.title' => 'intitulé du jalon', 'milestones.*.amount' => 'montant du jalon', 'milestones.*.due_in_days' => 'échéance du jalon',
            'warranty' => 'garantie', 'conditions' => 'conditions', 'valid_until' => 'validité',
        ];
    }
}
