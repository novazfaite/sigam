<section class="siga-documentos" aria-labelledby="titulo-docs" data-documentos>
    <div class="siga-doc-topo"><h2 id="titulo-docs">@include('partials.icone',['icone'=>'pauta']) {{ __('Documentos da inscrição') }}</h2>
        <span data-doc-total hidden></span>
    </div>
    @unless (\App\Support\SessaoPortal::propria(request()->session()))
        <p id="ajuda-documentos">{{ __('Só o estudante pode anexar os PDFs em falta. Ao continuar, a sessão actual termina e o estudante pode entrar com a sua conta.') }}</p>
        <button type="submit" form="entrar-titular" class="siga-secundario siga-entrar-titular" aria-describedby="ajuda-documentos">
            {{ __('Entrar para anexar documentos') }} @include('partials.icone', ['icone'=>'avancar'])
        </button>
    @else
    <p>{{ __('Em cada documento em falta, seleccione «Escolher PDF» e depois «Enviar PDF». O limite é de 10 MB por ficheiro.') }}</p>
    <p class="siga-doc-legados" data-legados hidden>{{ __('Há ficheiros antigos sem identificação do tipo de documento. Se já os entregou, confirme com a Secretaria antes de voltar a enviá-los.') }}</p>
    <div data-doc-lista></div>
    <p data-aviso-doc role="status">{{ __('A verificar as entregas…') }}</p>
    <template data-modelo-doc>
        <div class="siga-doc-linha">
            <div class="siga-doc-identidade">
                <span class="siga-pdf" aria-hidden="true">PDF</span>
                <div><h3></h3><span data-situacao></span></div>
            </div>
            <form method="post" enctype="multipart/form-data" action="{{ route('perfil.arquivos.guardar',['vista_agenda'=>'estudante']) }}">
                @csrf
                <input type="hidden" name="tipo" value="documento">
                <input type="hidden" name="documento_id">
                <input type="file" name="ficheiro" accept=".pdf,application/pdf" hidden required>
                <button class="siga-secundario" data-escolher-pdf type="button">{{ __('Escolher PDF') }}</button>
                <button type="submit" class="siga-primario" hidden>{{ __('Enviar PDF') }}</button>
            </form>
            <div class="siga-doc-seleccao" hidden>
                <span></span>
                <button type="button">{{ __('Retirar') }}</button>
            </div>
            <p role="status"></p>
        </div>
    </template>
    @endunless
</section>
