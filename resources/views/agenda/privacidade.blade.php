@if (\App\Support\SessaoPortal::propria(request()->session()))
<form class="mt-4 rounded-md border p-4" data-privacidade data-consulta="{{ route('agenda.consulta', ['vista_agenda'=>$perfilAgenda, 'apenas_privacidade'=>1]) }}"
      data-zona="{{ config('services.agenda.fuso') }}" action="{{ route('agenda.privacidade', ['vista_agenda'=>$perfilAgenda ?? null]) }}" method="post">
    @csrf
    <fieldset>
        <legend class="font-semibold">{{ __('Privacidade no calendário') }}</legend>
        <label class="my-3 flex gap-2 items-center">
            <input type="checkbox" name="partilhar_aniversario" aria-describedby="ambito-aniversario" checked disabled>
            {{ __('Partilhar o meu aniversário') }}
        </label>
        <div id="ambito-aniversario" class="mb-3 text-sm">
            <p>{{ __('Com a partilha activa, estes colegas vêem o seu nome, o dia e o mês do aniversário.') }}</p>
            <ul class="mt-2 list-disc pl-4">
                @isset($perfisAgenda['estudante'])
                    <li>{{ __('Estudante — só os colegas da mesma turma e do mesmo ano de frequência no ano lectivo do aniversário.') }}</li>
                @endisset
                @isset($perfisAgenda['professor'])
                    <li>{{ __('Docente — só os outros docentes.') }}</li>
                @endisset
                @isset($perfisAgenda['funcionario'])
                    <li>{{ __('Funcionário — só os outros funcionários.') }}</li>
                @endisset
            </ul>
            @if (count($perfisAgenda) > 1)
                <p class="mt-2">{{ __('A escolha aplica-se a todos os seus perfis.') }}</p>
            @endif
        </div>
        <button type="submit" class="bg-cyan-700 text-white rounded px-3 py-2 disabled:opacity-50" disabled>{{ __('Guardar preferência') }}</button>
    </fieldset>
    <p role="status" class="mt-2 text-sm">{{ __('A consultar a preferência…') }}</p>
</form>
@else
    <p class="mt-4 text-sm">{{ __('Só o titular da conta pode consultar e alterar a partilha do aniversário.') }}</p>
@endif
