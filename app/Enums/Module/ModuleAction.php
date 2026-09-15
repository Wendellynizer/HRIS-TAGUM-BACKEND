<?php

namespace App\Enums\Module;

enum ModuleAction: string
{
    case View = 'view';
    case Add = 'add';
    case Edit = 'edit';
    case Delete = 'delete';
    case Print = 'print';

    /**
     * Get the corresponding database column name.
     */
    public function column(): string
    {
        return 't'.$this->value;
    }
}
