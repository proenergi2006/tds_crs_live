<?php

namespace App\Http\Requests\MasterData;

use App\Http\Requests\MasterData\Traits\ValidatesTerminalAttributes;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTerminalRequest extends FormRequest
{
    use ValidatesTerminalAttributes;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('terminal'));
    }

    public function rules(): array
    {
        return $this->terminalRules();
    }
}
