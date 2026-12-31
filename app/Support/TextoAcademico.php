<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Legendas de leitura. As chaves, filtros e regras continuam a usar o registo original.
 * O catálogo é local, partilhado por todas as linhas, sem consultas nem envios por célula.
 */
final class TextoAcademico
{
    private static ?array $catalogo = null;

    public static function campo(array $linha, string $campo): string
    {
        $idioma = app()->getLocale();
        $valor = $linha[$campo] ?? '';
        // Uma designação oficial fornecida pela instituição tem precedência.
        $alternativas = [
            $linha[$campo.'_'.$idioma] ?? null,
            $linha['traducoes'][$idioma][$campo] ?? null,
            is_array($valor) ? ($valor[$idioma] ?? null) : null,
        ];
        foreach ($alternativas as $texto) {
            if (is_string($texto) && trim($texto) !== '') {
                return trim($texto);
            }
        }

        $valor = is_array($valor) ? ($valor['pt'] ?? '') : $valor;

        return self::chave($campo) === 'frequencia' ? self::frequencia($valor) : self::traduzir($valor);
    }

    public static function frequencia(mixed $valor, bool $incluirAno = false): string
    {
        $texto = is_scalar($valor) ? (string) $valor : '';
        if (($incluirAno || app()->getLocale() !== 'pt') && preg_match('/^\s*\d{1,2}\s*\.?\s*[ºª°oa]?\s*$/iu', $texto)) {
            $texto = trim($texto).' ano';
        }

        return self::traduzir($texto);
    }

    // Um pedido aprovado é diferente de uma aprovação académica.
    public static function estado(mixed $valor): string
    {
        if (is_string($valor) && in_array(self::chave($valor), ['aprovado', 'aprovada'], true)) {
            return ['en' => 'Approved', 'es' => 'Aprobado', 'fr' => 'Approuvé'][app()->getLocale()] ?? $valor;
        }

        return self::traduzir($valor);
    }

    public static function traduzir(mixed $valor): string
    {
        $original = is_scalar($valor) ? (string) $valor : '';
        $idioma = app()->getLocale();
        if ($original === '' || !in_array($idioma, ['en', 'es', 'fr'], true)) {
            return $original;
        }

        $texto = Str::squish($original);
        $catalogo = self::$catalogo ??= self::carregar();
        $chave = self::chave($texto);
        if (isset($catalogo[$chave][$idioma])) {
            return $catalogo[$chave][$idioma];
        }

        // Nos carregamentos, tudo o que segue o separador é uma referência, não um texto a traduzir.
        if (preg_match('/^\s*(adi[cç]{1,2}[aã]o\s+de\s+fundos)(\s*[-–—]\s*.+)$/iu', $original, $fundos)) {
            return $catalogo['adicao de fundos'][$idioma].$fundos[2];
        }

        // A API usa por exemplo «3º Ano», «3.º ano» e «3 Ano».
        if (preg_match('/^(\d{1,3})\s*\.?\s*[ºª°oa]?\s*(ano|semestre|trimestre|módulo|modulo|teste|avaliação)(\s*\+\s*multa(?:\s*\([\d., ]+%\))?)?$/iu', $texto, $partes)) {
            $numero = $partes[1];
            $unidade = self::chave($partes[2]);
            $expressao = $catalogo[$unidade][$idioma] ?? null;
            if ($expressao !== null) {
                if ($unidade === 'ano' && $idioma !== 'en') {
                    $expressao = $idioma === 'fr'
                        ? $numero.($numero === '1' ? 're' : 'e').' année'
                        : $numero.'.º año';
                } else {
                    $expressao .= ' '.$numero;
                }

                return $expressao.preg_replace('/multa/iu', $catalogo['multa'][$idioma], $partes[3] ?? '');
            }
        }

        // A matrícula pode partilhar o mesmo documento com a prestação.
        // Manter os descontos e a multa na ordem e com a precisão recebidas.
        if (preg_match('/^
            (?: ((?:renova[cç][aã]o\s+de\s+)?matr[ií]cula) \s*\+\s* )?
            (\d{1,3})\s*\.?\s*[ºª°oa]?\s*presta[cç][aã]o
            ((?: \s* (?: [-–]\s*[\d.,]+\s*% | \+\s*multa(?:\s*\(\s*[\d.,]+\s*%\s*\))? ) )*)
        $/iux', $texto, $partes)) {
            $matricula = $partes[1] === '' ? '' : $catalogo[self::chave($partes[1])][$idioma].' + ';
            $prestacao = $catalogo['prestacao'][$idioma].' '.$partes[2];
            $ajustes = preg_replace('/multa/iu', $catalogo['multa'][$idioma], $partes[3]);

            return $matricula.$prestacao.$ajustes;
        }

        if (preg_match('/^(inscri[cç][aã]o|matr[ií]cula|propina|renova[cç][aã]o de matr[ií]cula)(\s*[-–—]\s*)(.+)$/iu', $texto, $partes)) {
            $tipo = $catalogo[self::chave($partes[1])][$idioma];

            return $tipo.$partes[2].self::traduzir($partes[3]);
        }

        // Preservar o código da cadeira e a numeração do plano curricular.
        if (preg_match('/^(?:([A-Z0-9]{2,16}(?:\s+(?:[IVX]+|\d{1,2}))?\s*[-–]\s*))?(.+?)(\s+[IVX]+|[\s-]\d{1,2})?$/u', $texto, $partes)) {
            $nome = $partes[2];
            $prefixo = $partes[1] ?? '';
            $sufixo = $partes[3] ?? '';
            $traducao = $catalogo[self::chave($nome)][$idioma] ?? null;
            if ($traducao !== null) {
                return $prefixo.$traducao.$sufixo;
            }

            if (preg_match('/^(licenciatura|mestrado|doutoramento) em (.+)$/iu', $nome, $curso)) {
                $area = $catalogo[self::chave($curso[2])][$idioma] ?? $curso[2];

                return $prefixo.$catalogo[self::chave($curso[1]).' em'][$idioma].' '.$area.$sufixo;
            }
        }

        return $original;
    }

    /** Os códigos e os campos originais continuam a identificar as turmas e as cores na agenda. */
    public static function evento(mixed $evento): mixed
    {
        if (!is_array($evento) || !in_array($evento['tipo'] ?? null, ['Aula', 'Teste', 'Exame'], true)) {
            return $evento;
        }
        $tipo = $evento['tipo'];
        $titulo = is_string($evento['title'] ?? null) ? trim($evento['title']) : '';
        $titulo = preg_replace('/^'.$tipo.'\s*[·:-]\s*/iu', '', $titulo);
        $legendas = ['tipo' => __($tipo), 'rotuloTurma' => __('Turma')];
        foreach (['disciplina', 'turma', 'curso', 'periodo', 'frequencia', 'estado'] as $campo) {
            if (isset($evento[$campo])) {
                $legendas[$campo] = self::campo($evento, $campo);
            }
        }
        $legendas['title'] = isset($legendas['disciplina']) && $titulo === $evento['disciplina']
            ? $legendas['disciplina'] : self::traduzir($titulo);
        $evento['legendas'] = $legendas;

        return $evento;
    }

    private static function chave(string $texto): string
    {
        $chave = strtolower(Str::ascii(Str::squish($texto)));

        // A base antiga usa «Adicção» e as versões recentes usam «Adição».
        return str_replace(['electr', 'nocturno', 'adiccao de fundos'], ['eletr', 'noturno', 'adicao de fundos'], $chave);
    }

    private static function carregar(): array
    {
        $catalogo = [];
        foreach (['disciplinas', 'termos'] as $ficheiro) {
            foreach (require lang_path($ficheiro.'.php') as $nome => $idiomas) {
                $catalogo[self::chave($nome)] = $idiomas;
            }
        }

        return $catalogo;
    }
}
