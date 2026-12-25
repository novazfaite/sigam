<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Illuminate\Support\Facades\Schedule::command('agenda:publicar-eventos')
    ->everyFifteenMinutes()
    ->when(fn () => (bool) config('services.agenda.publicar_eventos'))
    ->withoutOverlapping();

Artisan::command('agenda:google', function () {
    $falhas = app(\App\Support\GoogleAgendaLigacoes::class)->publicarPendentes();
    if ($falhas) {
        $this->error("Ligações por actualizar — ".$falhas);
        return 1;
    }

    return 0;
})->purpose('Actualizar os calendários do SIGA autorizados no Google Calendar');

Illuminate\Support\Facades\Schedule::command('agenda:google')
    ->everyFifteenMinutes()
    ->when(fn () => app(\App\Support\GoogleAgendaOAuth::class)->configurado())
    ->withoutOverlapping(60);
