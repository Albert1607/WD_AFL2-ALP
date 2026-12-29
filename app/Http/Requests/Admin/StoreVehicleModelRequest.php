<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVehicleModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $modelId = $this->route('vehicleModel')?->vehicle_model_id;

        return [
            'brand_id' => ['required', 'integer', 'exists:brands,brand_id'],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('vehicle_models', 'name')
                    ->where('brand_id', $this->integer('brand_id'))
                    ->ignore($modelId, 'vehicle_model_id'),
            ],
        ];
    }
}
