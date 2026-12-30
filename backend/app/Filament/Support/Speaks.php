<?php

namespace App\Filament\Support;

/** Hindi and English for the screens used on the move: riders and packers. Hindi unless they switch. */
trait Speaks
{
    public function lang(): string
    {
        return session('staff_lang', 'hi');
    }

    public function say(string $en, string $hi): string
    {
        return $this->lang() === 'hi' ? $hi : $en;
    }

    public function switchLanguage(): void
    {
        session(['staff_lang' => $this->lang() === 'hi' ? 'en' : 'hi']);
    }
}
