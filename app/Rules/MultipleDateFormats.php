<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class MultipleDateFormats implements Rule
{
    protected $formats;

    /**
     * Create a new rule instance.
     *
     * @param array $formats
     */
    public function __construct(array $formats)
    {
        $this->formats = $formats;
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        if (empty($value)) {
            return true; // Si es nullable, permitir valores vacíos
        }

        foreach ($this->formats as $format) {
            $date = \DateTime::createFromFormat($format, $value);
            if ($date && $date->format($format) === $value) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'El campo :attribute no corresponde con ninguno de los formatos de fecha permitidos: ' . implode(', ', $this->formats);
    }
}

