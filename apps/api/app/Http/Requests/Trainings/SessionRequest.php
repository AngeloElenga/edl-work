<?php

namespace App\Http\Requests\Trainings;

use App\Http\Requests\Concerns\ValidatesLocation;
use App\Models\CourseSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SessionRequest extends FormRequest
{
    use ValidatesLocation;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'title' => ['sometimes', 'nullable', 'string', 'max:150'],
            'starts_at' => [$required, 'date'],
            'ends_at' => [$required, 'date'],
            'mode' => [$required, Rule::in(CourseSession::MODES)],
            'meeting_url' => ['sometimes', 'nullable', 'url:https', 'max:500'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            ...$this->locationRules(),
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $session = $this->route('session');
                $starts = $this->input('starts_at') ? Carbon::parse($this->input('starts_at')) : $session?->starts_at;
                $ends = $this->input('ends_at') ? Carbon::parse($this->input('ends_at')) : $session?->ends_at;
                $mode = $this->input('mode', $session?->mode);

                if ($starts && $ends && $ends->lte($starts)) {
                    $validator->errors()->add('ends_at', 'La fin doit être après le début.');
                }

                if ($starts && $ends && $starts->diffInHours($ends) > 24) {
                    $validator->errors()->add('ends_at', 'Une séance dure au plus 24 heures : créez une séance par jour.');
                }

                if ($this->has('starts_at') && $starts && $starts->isPast()) {
                    $validator->errors()->add('starts_at', 'La séance doit commencer dans le futur.');
                }

                if ($mode === 'online' && ! $this->filled('meeting_url') && ! $session?->meeting_url) {
                    $validator->errors()->add('meeting_url', 'Indiquez le lien de la classe virtuelle (Google Meet, Zoom, Teams, Jitsi…).');
                }

                if ($mode === 'in_person' && ! $this->filled('city_id') && ! $this->filled('locality') && ! $this->filled('commune_id') && $session?->city_id === null && $session?->locality === null) {
                    $validator->errors()->add('city_id', 'Indiquez la ville de la séance.');
                }

                $this->checkLocation($validator, $session);
            },
        ];
    }

    public function attributes(): array
    {
        return ['starts_at' => 'début', 'ends_at' => 'fin', 'mode' => 'modalité', 'meeting_url' => 'lien', 'address' => 'adresse'];
    }
}
