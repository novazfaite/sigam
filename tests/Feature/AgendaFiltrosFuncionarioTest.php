<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AgendaFiltrosFuncionarioTest extends TestCase
{
    private const CONSULTA = '/agenda/consulta?inicio=2026-01-01&fim=2026-02-01';
    private const API = 'https://agenda.example.test/api/agenda/consulta';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null, 'session.driver' => 'array',
            'services.agenda.url' => 'https://agenda.example.test/api',
            'services.agenda.token' => 'token-de-teste',
            'app.key' => 'base64:'.base64_encode(str_repeat('x', 32)),
        ]);
        Http::preventStrayRequests();
        $this->startSession();
        \App\Support\SessaoPortal::iniciar(app('session.store'), [
            'usuario' => [['email' => 'funcionario@example.test', 'FuncStamp' => 'ficticio']],
        ], []);
    }

    private function resposta(array $indicadores): array
    {
        return ['status' => true, 'data' => [
            'indicadores' => $indicadores,
            'eventos' => [['title' => 'Aula de teste']],
            'partilhar_aniversario' => false,
        ]];
    }

    public function test_encaminha_os_cinco_filtros_sem_mudar_a_edicao_nem_aceitar_credenciais_do_cliente(): void
    {
        Http::fake([self::API => Http::response($this->resposta([]))]);
        $filtros = ['ano_academico' => 2026, 'periodo' => 'Pós-Laboral', 'curso' => 'Economia e Gestão',
            'edicao' => '01', 'turma_id' => str_repeat('Ab2D', 16)];
        $consulta = http_build_query($filtros + [
            'perfil' => 'professor', 'email' => 'outro@example.test', 'admin' => 1,
            'permissoes' => ['financeiro' => true], 'delegacao' => 'outra',
        ]);
        $this->getJson(self::CONSULTA.'&'.$consulta)->assertOk();
        Http::assertSent(function (Request $pedido) use ($filtros) {
            $this->assertSame('POST', $pedido->method());
            $this->assertSame(self::API, $pedido->url());
            $this->assertSame(['inicio' => '2026-01-01', 'fim' => '2026-02-01'] + $filtros + [
                'email' => 'funcionario@example.test', 'perfil' => 'funcionario',
            ], $pedido->data());
            return true;
        });
    }

    public function test_ignora_seleccoes_vazias_e_preserva_zero(): void
    {
        Http::fake([self::API => Http::response($this->resposta([]))]);
        $this->getJson(self::CONSULTA.'&ano_academico=&periodo=&curso=&edicao=0&turma_id=&incluir_indicadores=0')
            ->assertOk()->assertJsonPath('data.indicadores', null)->assertJsonPath('data.eventos.0.title', 'Aula de teste');
        Http::assertSent(fn (Request $pedido) => $pedido['edicao'] === '0' && $pedido['incluir_indicadores'] === '0'
            && !array_intersect(['ano_academico', 'periodo', 'curso', 'turma_id'], array_keys($pedido->data())));
    }

    public function test_recusa_os_filtros_invalidos_antes_de_contactar_a_api(): void
    {
        Http::fake();
        $filtros = ['ano_academico' => 1899, 'curso' => str_repeat('a', 251), 'edicao' => str_repeat('b', 101),
            'periodo' => str_repeat('c', 101), 'turma_id' => str_repeat('Z', 64)];
        $this->getJson(self::CONSULTA.'&'.http_build_query($filtros))
            ->assertUnprocessable()->assertJsonValidationErrors(array_keys($filtros));
        $this->getJson(self::CONSULTA.'&ano_academico=10000&curso[]=X&turma_id='.str_repeat('a', 63))
            ->assertUnprocessable()->assertJsonValidationErrors(['ano_academico', 'curso', 'turma_id']);
        Http::assertNothingSent();
    }

    public function test_a_conta_mista_so_pode_filtrar_na_vista_do_funcionario(): void
    {
        Http::fake([self::API => Http::response($this->resposta([]))]);
        $this->withSession(['professor' => [['nome' => 'Docente']], 'estudante' => [['nome' => 'Aluno']]]);
        foreach (['estudante', 'professor'] as $perfil) {
            $this->getJson(self::CONSULTA.'&curso=LEC&vista_agenda='.$perfil)->assertUnprocessable();
        }
        $this->getJson(self::CONSULTA.'&curso=LEC&vista_agenda=funcionario')->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $pedido) => $pedido['perfil'] === 'funcionario' && $pedido['curso'] === 'LEC');
    }

    public function test_a_api_antiga_ou_permissoes_incompletas_nao_expoem_totais_ou_catalogos(): void
    {
        $respostas = Http::sequence();
        $casos = [[], ['academico' => true], ['financeiro' => true, 'academico' => 'false'],
            ['financeiro' => 1, 'academico' => false]];
        foreach ($casos as $permissoes) {
            $dados = ['disciplinas' => 50, 'bolsa' => 100, 'ambito' => 'Reservado', 'opcoes' => [['curso' => 'Reservado']]];
            if ($permissoes) {
                $dados['permissoes'] = $permissoes;
            }
            $respostas->push($this->resposta($dados));
        }
        Http::fake([self::API => $respostas]);
        foreach ($casos as $_) {
            $this->getJson(self::CONSULTA.'&edicao=01')
                ->assertOk()->assertJsonPath('data.indicadores', ['painel_desactualizado' => true])
                ->assertJsonPath('data.eventos.0.title', 'Aula de teste')
                ->assertJsonPath('data.partilhar_aniversario', false);
        }
    }

    public static function permissoes(): array
    {
        return ['ambas' => [true, true], 'só académico' => [true, false],
            'só financeiro' => [false, true], 'sem acesso' => [false, false]];
    }

    #[DataProvider('permissoes')]
    public function test_restringe_todos_os_blocos_e_os_campos_aninhados(bool $academico, bool $financeiro): void
    {
        $permissoes = compact('academico', 'financeiro');
        $turma = ['turma_id' => str_repeat('A', 64), 'turma' => 'A', 'curso' => 'LEC', 'ano_academico' => 2026,
            'edicao' => '01', 'periodo' => 'Diurno', 'frequencia' => '2º Ano'];
        $carga = ['minutos_previstos' => 120, 'minutos_realizados' => 60, 'minutos_agendados' => 90, 'percentagem_carga' => 50];
        $academicos = ['disciplinas' => 2, 'aprovadas' => 0, 'reprovadas' => null, 'resultados_em' => null, 'turmas' => 1] + $carga;
        $financeiros = ['propinas_a_pagar' => 0, 'propinas_pagas' => '52.10', 'bolsa' => null,
            'documentos_mistos_pagos' => 40, 'documentos_mistos_a_pagar' => 10];
        $linha = $turma + $carga + ['disciplina' => 'Física', 'minutos_curriculares' => null];
        $dados = ['permissoes' => $permissoes + ['admin' => true], 'ambito' => 'Instituição',
            'opcoes' => [$turma + $academicos + $financeiros, ['curso' => ['privado' => 1]]],
            'carga' => [$linha + $financeiros], 'extra' => 'conteúdo privado'] + $academicos + $financeiros;
        Http::fake([self::API => Http::response($this->resposta($dados))]);
        $esperado = ['permissoes' => $permissoes, 'opcoes' => $academico || $financeiro ? [$turma] : [],
            'ambito' => $academico || $financeiro ? 'Instituição' : null];
        if ($academico) {
            $esperado += ['carga' => [$linha]] + $academicos;
        }
        if ($financeiro) {
            $esperado += $financeiros;
        }
        $resposta = $this->getJson(self::CONSULTA.'&admin=1&permissoes[financeiro]=1')
            ->assertOk()->assertJsonPath('data.eventos.0.title', 'Aula de teste');
        $this->assertSame($esperado, $resposta->json('data.indicadores'));
        $this->assertStringContainsString('no-store', $resposta->headers->get('cache-control'));
    }
}
