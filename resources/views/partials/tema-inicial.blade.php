{{-- Aplica a preferência antes das folhas de estilo, sem aguardar o carregamento do portal. --}}
<script>
    (() => {
        const chave = 'siga.tema';
        const raiz = document.documentElement;
        const sistema = window.matchMedia('(prefers-color-scheme: dark)');
        const validar = valor => ['claro', 'escuro'].includes(valor) ? valor : 'sistema';
        function ler() {
            try { return validar(localStorage.getItem(chave)); } catch { return 'sistema'; }
        }

        let escolha = ler();
        function aplicar(imprimir = false) {
            const escuro = !imprimir && (escolha === 'escuro' || (escolha === 'sistema' && sistema.matches));
            raiz.dataset.tema = escuro ? 'escuro' : 'claro';
            raiz.classList.toggle('dark', escuro);
            for (const radio of document.querySelectorAll('[data-tema-opcao]')) {
                radio.checked = radio.value === escolha;
            }
        }
        aplicar();
        document.addEventListener('DOMContentLoaded', () => {
            aplicar();
            for (const grupo of document.querySelectorAll('[data-tema-selector]')) {
                grupo.hidden = false;
                grupo.addEventListener('change', ({target}) => {
                    if (!target.matches('[data-tema-opcao]') || !target.checked) return;
                    escolha = validar(target.value);
                    aplicar();
                    try { localStorage.setItem(chave, escolha); } catch {}
                });
            }
        });
        sistema.addEventListener('change', () => { if (escolha === 'sistema') aplicar(); });
        window.addEventListener('storage', evento => {
            if (evento.key === chave || evento.key === null) {
                escolha = validar(evento.newValue);
                aplicar();
            }
        });
        window.addEventListener('pageshow', evento => {
            if (evento.persisted) {
                escolha = ler();
                aplicar();
            }
        });
        window.addEventListener('beforeprint', () => aplicar(true));
        window.addEventListener('afterprint', () => aplicar());
    })();
</script>
