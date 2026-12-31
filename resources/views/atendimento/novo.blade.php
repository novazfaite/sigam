@use('App\Support\TextoAcademico')
<header class="atd-cabecalho">
    <div>
        <h1 id="atd-titulo">{{ __($novo) }}</h1>
        <p>{{ $documentos ? __('A Secretaria recebe o documento e encaminha-o para o sector responsável.') : __('O ticket fica associado ao seu perfil. A equipa responsável poderá consultar o histórico deste caso.') }}</p>
    </div>
</header>
@if ($documentos)
    <div class="atd-aviso">{{ __('Se pretende pedir um teste, exame ou outro serviço do catálogo,') }} <a class="atd-link" href="{{ route('pedidos') }}">{{ __('use Pedidos') }}</a>. {{ __('Evite a submissão em duplicado.') }}</div>
@endif
<form class="atd-painel atd-form" data-atd-envio method="post" enctype="multipart/form-data"
      action="{{ route('atendimento.criar', $rotaAtendimento) }}">
    @csrf
    <input name="chave" type="hidden" value="{{ old('chave', $chave) }}">
    @unless ($documentos)
        <label>{{ __('Área de atendimento') }}
            <select name="sector" required>
                <option value="">{{ __('Seleccione o sector que deve receber o ticket') }}</option>
                @foreach ($sectores as $sector)
                    <option value="{{ $sector }}" @selected(old('sector', $sugerido) === $sector)>{{ TextoAcademico::traduzir($sector === 'Suporte' ? 'Suporte geral' : $sector) }}</option>
                @endforeach
            </select>
        </label>
        <p>{{ __('O ticket segue directamente para a área escolhida. Se tiver dúvidas, escolha Suporte geral.') }}</p>
    @endunless
    <div class="atd-campos">
        <label>{{ __('Categoria') }}
            <select name="categoria" required>
                <option value="">{{ __('Seleccione uma categoria') }}</option>
                @foreach ($categorias as $categoria)
                    <option value="{{ $categoria }}" @selected(old('categoria') === $categoria)>{{ TextoAcademico::traduzir($categoria) }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('Assunto') }}
            <input name="assunto" type="text" maxlength="180" required value="{{ old('assunto') }}"
                placeholder="{{ $documentos ? __('Ex. Actualização do nome na ficha') : __('Ex. Pagamento pendente após a transferência') }}">
        </label>
    </div>
    <label>{{ $documentos ? __('Requerimento') : __('Descrição do problema') }}
        <textarea name="mensagem" rows="7" maxlength="3000" required aria-describedby="atd-seguranca"
            placeholder="{{ $documentos ? __('Indique o que pretende e a finalidade do pedido.') : __('Indique o que tentou fazer, quando ocorreu e o erro que apareceu.') }}">{{ old('mensagem', $texto) }}</textarea>
    </label>
    <p id="atd-seguranca">{{ __('Não inclua senhas, PIN ou códigos de autenticação. Reveja os dados pessoais antes de enviar.') }}</p>
    <label>{{ __('Anexo PDF (facultativo, até 4 MB)') }}
        <input type="file" name="ficheiro" accept=".pdf,application/pdf">
    </label>
    @if ($errors->any())
        <p>{{ __('Se tinha escolhido um anexo, volte a seleccioná-lo antes de enviar.') }}</p>
    @endif
    <div class="atd-acoes">
        <a class="atd-link" href="{{ route('atendimento.lista', $rotaAtendimento) }}">{{ __('Cancelar') }}</a>
        <button class="atd-botao" type="submit">{{ $documentos ? __('Submeter à Secretaria') : __('Enviar ticket') }}</button>
    </div>
</form>
