@php($ficha = ['vista_agenda' => $perfilAgenda])
@php($pessoal = \App\Support\SessaoPortal::propria(request()->session()))
<div class="siga-retrato" @if ($pessoal) data-retrato data-estado="{{ route('perfil.arquivos.estado', $ficha) }}"
     data-foto="{{ route('perfil.arquivos.foto', $ficha) }}" data-guardar="{{ route('perfil.arquivos.guardar', $ficha) }}"
     @endif>
    <div class="siga-moldura">
        <span data-inicial>{{ mb_strtoupper(mb_substr(trim((string) session('user.nome')), 0, 1)) }}</span>
        <img alt="{{ __('Fotografia do perfil') }}" data-foto-actual hidden>
        <canvas width="600" height="800" data-prever hidden aria-label="{{ __('Pré-visualização da fotografia para o cartão') }}"></canvas>
    </div>
    <h2>{{ session('user.nome') }}</h2>
    <p class="siga-papel">{{ __($perfisAgenda[$perfilAgenda] ?? ucfirst($perfilAgenda)) }}</p>
    @unless ($pessoal)
        <p class="siga-ajuda-foto" id="ajuda-foto">
            @if (session('agenda_representacao'))
                {{ __('Está no modo «Entrar como». Só o titular pode alterar a fotografia.') }}
            @else
                {{ __('Volte a entrar para confirmar a sua identidade e alterar a fotografia.') }}
            @endif
            {{ __('Ao continuar, a sessão actual termina.') }}
        </p>
        <form method="post" action="{{ route('perfil.entrar', $ficha) }}" id="entrar-titular">
            @csrf
            <button type="submit" class="siga-primario siga-entrar-titular" aria-describedby="ajuda-foto">
                @include('partials.icone', ['icone'=>'perfil']) {{ __('Entrar com a minha conta') }}
            </button>
        </form>
    @else
        <form data-form-foto enctype="multipart/form-data" method="post" action="{{ route('perfil.arquivos.guardar', $ficha) }}">
            @csrf
            <input type="hidden" name="tipo" value="foto">
            <input type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" name="ficheiro" hidden aria-label="{{ __('Fotografia para o cartão') }}">
            <button type="button" class="siga-secundario" data-escolher-foto disabled>@include('partials.icone',['icone'=>'perfil']) <span>{{ __('Escolher fotografia') }}</span></button>
            <p class="siga-ajuda-foto">{{ __('A fotografia pode ser usada no cartão. Escolha um retrato de frente, em JPG ou PNG até 5 MB.') }}</p>
            <div class="siga-enquadrar" data-enquadrar hidden>
                <label>{{ __('Ampliar') }}<input type="range" name="zoom" min="100" max="240" value="100"></label>
                <label>{{ __('Horizontal') }}<input type="range" name="x" min="0" max="100" value="50"></label>
                <label>{{ __('Vertical') }}<input type="range" name="y" min="0" max="100" value="50"></label>
                <div><button type="button" data-cancelar-foto class="siga-secundario">{{ __('Cancelar') }}</button>
                    <button type="submit" class="siga-primario">{{ __('Guardar fotografia') }}</button></div>
            </div>
        </form>
        <p data-aviso-foto role="status"></p>
        <button type="button" class="agenda-ligacao" data-repetir-foto hidden>{{ __('Tentar novamente') }}</button>
    @endunless
</div>
