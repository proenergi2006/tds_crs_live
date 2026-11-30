<?php

namespace App\Http\Requests\MasterData;

use App\Http\Requests\MasterData\Traits\ValidatesTerminalAttributes;
use App\Models\Terminal;
use Illuminate\Foundation\Http\FormRequest;

class StoreTerminalRequest extends FormRequest
{
    use ValidatesTerminalAttributes;

    public function authorize(): bool
    {
        return $this->user()->can('create', Terminal::class);
    }

    public function rules(): array
    {
        return $this->terminalRules();
    }
}
