<?php

namespace Tests\Feature;

use App\Classes\Tools;
use App\Support\TextoAcademico;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IdiomaDadosPortalTest extends TestCase
{
    private const PAGINA = '/estudante/disciplinavscurso';
    private const API = 'https://api.example.test/api/discisplina_curso_estudenty';
    private const EMAIL = 'estudante@example.test';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.key' => 'base64:'.base64_encode(str_repeat('x', 32)),
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'session.driver' => 'array',
            'cache.default' => 'array',
            'constants.URL_BASE' => 'https://api.example.test/api/',
            'constants.URL_BASE_Home' => 'http://localhost/',
        ]);
        $this->withoutVite();
        Http::preventStrayRequests();
        $this->withSession([
            'user' => ['email' => self::EMAIL, 'nome' => 'Estudante de teste', 'Admin' => 0],
            'estudante' => [['nome' => 'Estudante de teste']],
        ]);
    }

    public function test_mudar_o_idioma_traduz_a_grelha_sem_modificar_os_registos_nem_repetir_consultas_por_linha(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 31)->setTime(12, 0));
        $disciplinas = [
            // Código, horas, grupo, designação oficial e traduções esperadas em inglês, espanhol e francês.
            ['10CA I', 180, 'Nuclear', 'CONTROLO AUTOMÁTICO I',
                'Automatic Control I', 'Control automático I', 'Commande automatique I'],
            ['10CA II', 120, 'Complementar', 'CONTROLO AUTOMÁTICO II',
                'Automatic Control II', 'Control automático II', 'Commande automatique II'],
            ['10EA', 120, 'Nuclear', 'ELECTRÓNICA ANALÓGICA II',
                'Analogue Electronics II', 'Electrónica analógica II', 'Électronique analogique II'],
            ['10EPFE', 120, 'Complementar', 'ELECTRÓNICA DE POTÊNCIA E FONTES DE ENERGIA',
                'Power Electronics and Energy Sources', 'Electrónica de potencia y fuentes de energía', 'Électronique de puissance et sources d’énergie'],
            ['10ED II', 180, 'Nuclear', 'ELECTRÓNICA DIGITAL II',
                'Digital Electronics II', 'Electrónica digital II', 'Électronique numérique II'],
            ['10IO', 120, 'Complementar', 'INVESTIGAÇÃO OPERACIONAL',
                'Operations Research', 'Investigación de operaciones', 'Recherche opérationnelle'],
            ['10LPA', 120, 'Nuclear', 'LÓGICA DE PROGRAMAÇÃO E ALGORITMOS',
                'Programming Logic and Algorithms', 'Lógica de programación y algoritmos', 'Logique de programmation et algorithmique'],
            ['10ME', 120, 'Nuclear', 'MÁQUINAS ELÉCTRICAS',
                'Electrical Machines', 'Máquinas eléctricas', 'Machines électriques'],
            ['10OELT', 180, 'Nuclear', 'ONDAS ELECTROMAGNÉTICAS E LINHAS DE TRANSMISSÃO',
                'Electromagnetic Waves and Transmission Lines', 'Ondas electromagnéticas y líneas de transmisión', 'Ondes électromagnétiques et lignes de transmission'],
            ['10PI', 180, 'Nuclear', 'PROCESSAMENTO DE INFORMAÇÃO',
                'Information Processing', 'Procesamiento de la información', 'Traitement de l’information'],
        ];
        $linhas = array_map(static fn (array $d) => [
            'Curso' => 'LEC', 'Disciplina' => $d[3], 'Abreviatura' => $d[0],
            'Frequência' => '3º Ano', 'dis_ctotal' => $d[1], 'Grupo' => $d[2],
        ], $disciplinas);
        Http::fake([self::API => Http::response(['status' => true, 'data' => $linhas])]);

        // Regressar ao português no fim também verifica que a língua anterior não fica em cache.
        $idiomas = [
            'en' => [4, 'Year 3', 'Core', 'Complementary'],
            'es' => [5, '3.º año', 'Troncal', 'Complementaria'],
            'fr' => [6, '3e année', 'Fondamental', 'Complémentaire'],
            'pt' => [3, '3º Ano', 'Nuclear', 'Complementar'],
        ];
        $consultas = 0;
        foreach ($idiomas as $idioma => [$coluna, $ano, $nuclear, $complementar]) {
            $this->from(self::PAGINA)->get('/lang/'.$idioma)
                ->assertRedirect(self::PAGINA)->assertSessionHas('locale', $idioma);
            Http::assertSentCount($consultas);
            $resposta = $this->get(self::PAGINA.'?email=outro@example.test')
                ->assertOk()->assertViewIs('disciplinaVsCurso')
                ->assertViewHas('disciplinaCusos', $linhas)
                ->assertSee('<html lang="'.$idioma.'"', false);
            Http::assertSentCount(++$consultas);
            if ($idioma === 'en') {
                $resposta->assertSeeText('Course subjects')->assertDontSee(' de December de ');
            }

            $documento = new DOMDocument();
            $documento->loadHTML($resposta->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $grelha = new DOMXPath($documento);
            $registos = $grelha->query('//table[@id="search-table"]/tbody/tr');
            $this->assertCount(count($disciplinas), $registos);
            foreach ($registos as $i => $registo) {
                $celulas = [];
                foreach ($grelha->query('./th|./td', $registo) as $celula) {
                    $celulas[] = trim($celula->textContent);
                }
                $d = $disciplinas[$i];
                $this->assertSame([
                    'LEC', $d[$coluna], $d[0], $ano, (string) $d[1], $d[2] === 'Nuclear' ? $nuclear : $complementar,
                ], array_slice($celulas, 1), $idioma.' · '.$d[0]);
            }
        }
        foreach (Http::recorded() as [$pedido]) {
            $this->assertSame('POST', $pedido->method());
            $this->assertSame(self::API, $pedido->url());
            $this->assertSame(['email' => Tools::aesEncriptar(self::EMAIL)], $pedido->data());
        }
    }

    public function test_designacao_oficial_tem_prioridade_e_textos_desconhecidos_sao_escapados(): void
    {
        $desconhecido = 'Oficina <b>Alfa</b> & Beta';
        $oficial = 'Institutional Control <em>II</em>';
        $base = ['Curso' => 'LEC', 'Abreviatura' => '10CA II', 'Frequência' => '3º Ano',
            'dis_ctotal' => 120, 'Grupo' => 'Nuclear'];
        Http::fake([self::API => Http::response(['status' => true, 'data' => [
            $base + ['Disciplina' => 'CONTROLO AUTOMÁTICO II', 'Disciplina_en' => $oficial],
            $base + ['Disciplina' => $desconhecido],
        ]])]);
        $this->withSession(['locale' => 'en'])->get(self::PAGINA)
            ->assertOk()->assertSee($oficial)->assertDontSee($oficial, false)
            ->assertSee($desconhecido)->assertDontSee($desconhecido, false)
            ->assertDontSeeText('Automatic Control II');
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $pedido) => $pedido->data() === ['email' => Tools::aesEncriptar(self::EMAIL)]);
    }

    public function test_a_agenda_traduz_as_legendas_e_conserva_os_campos_que_identificam_a_aula(): void
    {
        config(['services.agenda.url' => 'https://agenda.example.test/api', 'services.agenda.token' => 'teste']);
        $aula = ['tipo' => 'Aula', 'title' => 'Aula · CONTROLO AUTOMÁTICO II', 'codigo_turma' => 'LEC',
            'disciplina' => 'CONTROLO AUTOMÁTICO II', 'frequencia' => '3º', 'estado' => 'Agendado'];
        $pessoal = ['tipo' => 'Actividade', 'title' => 'Investigação Operacional'];
        Http::fake(['agenda.example.test/api/agenda/consulta' => Http::response(['status' => true,
            'data' => ['eventos' => [$aula, $pessoal], 'actual' => $aula, 'proximo' => null],
        ])]);
        $this->withSession(['locale' => 'en'])
            ->getJson('/agenda/consulta?inicio=2026-12-01&fim=2027-01-01&incluir_indicadores=0')
            ->assertOk()->assertJsonPath('data.eventos.0.disciplina', $aula['disciplina'])
            ->assertJsonPath('data.eventos.0.legendas.title', 'Automatic Control II')
            ->assertJsonPath('data.eventos.0.legendas.frequencia', 'Year 3')
            ->assertJsonPath('data.actual.legendas.estado', 'Scheduled')
            ->assertJsonPath('data.eventos.1', $pessoal);
        Http::assertSentCount(1);
    }

    public function test_frequencias_situacao_dos_pedidos_e_designacoes_de_pagamento(): void
    {
        app()->setLocale('en');
        foreach (['2.º ano', '2º ANO', '2', '2º'] as $ano) {
            $this->assertSame('Year 2', TextoAcademico::frequencia($ano, true));
        }
        $this->assertSame('Approved', TextoAcademico::estado('Aprovado'));
        $this->assertSame('Passed', TextoAcademico::traduzir('Aprovado'));
        $this->assertSame('Enrolment - Bachelor’s degree in Public Administration',
            TextoAcademico::traduzir('Matrícula - LICENCIATURA EM ADMINISTRAÇÃO PÚBLICA'));
        $this->assertSame('Subject name', TextoAcademico::campo(['nome' => 'Nome original',
            'traducoes' => ['en' => ['nome' => 'Subject name']]], 'nome'));
        app()->setLocale('pt');
        $this->assertSame('2º ANO', TextoAcademico::frequencia('2º ANO', true));
        $this->assertSame('Aprovado', TextoAcademico::estado('Aprovado'));
        Http::assertNothingSent();
    }

    public function test_financas_traduz_a_lista_e_o_detalhe_sem_modificar_os_movimentos_ou_os_meios_de_pagamento(): void
    {
        $descricoes = [
            'pt' => ['Adicção de fundos - 0000123', 'Inscrição - ECONOMIA MONETÁRIA E SEGUROS', 'Matrícula + 1ª prestação'],
            'en' => ['Account top-up - 0000123', 'Registration - Monetary Economics and Insurance', 'Enrolment + Instalment 1'],
            'es' => ['Recarga de saldo - 0000123', 'Inscripción - Economía monetaria y seguros', 'Matrícula + Cuota 1'],
            'fr' => ['Ajout de fonds - 0000123', 'Inscription - Économie monétaire et assurances', 'Immatriculation + Échéance 1'],
        ];
        $movimentos = [];
        foreach ($descricoes['pt'] as $i => $descricao) {
            $movimentos[] = [
                'descricao' => $descricao, 'ano' => '26', 'valor' => '5,00 MZN', 'bolseiro' => true,
                'dataLimite' => '2026-08-19', 'dataPagamento' => $i === 1 ? '2026-08-15' : null,
                'referencia' => '0000000'.$i, 'Entidade' => '12345',
            ];
        }
        Http::fake(['https://api.example.test/api/post_financa' => Http::response(['status' => true, 'data' => [
            'lista_pagamentos' => $movimentos, 'saldos' => [['debito' => 5, 'credito' => 10, 'saldo' => 20]],
        ]])]);

        foreach (['en', 'es', 'fr', 'pt'] as $idioma) {
            $this->from('/estudante/financa')->get('/lang/'.$idioma)->assertRedirect('/estudante/financa');
            $resposta = $this->get('/estudante/financa')->assertOk()->assertViewIs('financa')
                ->assertViewHas('lista_pagamentos', $movimentos);
            $documento = new DOMDocument();
            $documento->loadHTML($resposta->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $pagina = new DOMXPath($documento);
            foreach ($descricoes[$idioma] as $i => $legenda) {
                $n = $i + 1;
                $linha = '//table[@id="search-table"]/tbody/tr['.$n.']';
                $this->assertSame($legenda, trim($pagina->evaluate("string($linha/td[2])")));
                $this->assertSame('5,00 MZN', trim($pagina->evaluate("string($linha/td[6])")));
                $this->assertSame('2026-08-19', trim($pagina->evaluate("string($linha/td[5])")));
                $this->assertStringContainsString($legenda, $pagina->evaluate("string(//*[@id='payment-modal-$n'])"));
                $this->assertSame($movimentos[$i]['referencia'], $pagina->evaluate("string(//*[@id='ref-$n'])"));
            }
            // Apenas a matrícula pendente pode ser paga com a bolsa, nunca o carregamento da própria conta.
            $this->assertSame(['00000002'], array_map(static fn ($item) => $item->getAttribute('value'),
                iterator_to_array($pagina->query('//input[@name="modalInputReferencia"]'))));
        }
        Http::assertSentCount(4);
    }

    public function test_as_descricoes_preservam_referencias_percentagens_e_ordem_dos_descontos(): void
    {
        app()->setLocale('en');
        foreach ([
            'Adição de fundos' => 'Account top-up',
            'ADICCAO DE FUNDOS – 001234' => 'Account top-up – 001234',
            'Adicção de fundos - 00-A7/19' => 'Account top-up - 00-A7/19',
            'MATRICULA + 1.ª PRESTACAO + Multa(12,5%)' => 'Enrolment + Instalment 1 + Late fee(12,5%)',
            'Renovação de matrícula + 2ª prestação' => 'Enrolment renewal + Instalment 2',
            '2ª prestação - 10% + Multa(12.5%)' => 'Instalment 2 - 10% + Late fee(12.5%)',
            '2ª prestação + Multa(25%) - 12.5% - 0,25%' => 'Instalment 2 + Late fee(25%) - 12.5% - 0,25%',
            '2ª prestação+ multa ( 25.000000 % )' => 'Instalment 2+ Late fee ( 25.000000 % )',
            'Nota livre sobre adição de fundos - 000123' => 'Nota livre sobre adição de fundos - 000123',
        ] as $original => $esperado) {
            $this->assertSame($esperado, TextoAcademico::traduzir($original), $original);
        }
        Http::assertNothingSent();
    }

    public function test_preserva_codigo_numeracao_e_designacao_original_se_nao_houver_traducao(): void
    {
        app()->setLocale('en');
        $this->assertSame('10CA I - Automatic Control I', TextoAcademico::traduzir('10CA I - CONTROLO AUTOMÁTICO I'));
        $this->assertSame('Linear Algebra 2', TextoAcademico::traduzir('Álgebra linear 2'));
        $this->assertSame('Digital Electronics II', TextoAcademico::campo([
            'Disciplina' => 'Electrónica digital II', 'Disciplina_en' => '  ',
        ], 'Disciplina'));
        $original = 'Seminário experimental — Área Z';
        $this->assertSame($original, TextoAcademico::traduzir($original));
        Http::assertNothingSent();
    }
}
