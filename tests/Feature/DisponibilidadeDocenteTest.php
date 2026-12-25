<?php

namespace Tests\Feature;

use App\Support\SessaoPortal;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DisponibilidadeDocenteTest extends TestCase
{
    private const PAGINA = '/agenda/disponibilidade?vista_agenda=professor';
    private const CONSULTA = '/agenda/consulta?inicio=2026-12-20&fim=2026-12-21&apenas_disponibilidade=1';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'session.driver' => 'array',
            'services.agenda.url' => 'https://agenda.example.test/api',
            'services.agenda.token' => 'token-ficticio',
            'constants.URL_BASE' => 'https://portal.example.test/api/',
            'app.key' => 'base64:'.base64_encode(str_repeat('x', 32)),
        ]);
        Http::preventStrayRequests();
        $this->withoutVite();
    }

    private function entrar(bool $docente = true, bool $estudante = false, bool $representacao = false): void
    {
        $this->startSession();
        $user = ['email' => 'titular@example.test', 'nome' => 'Pessoa fictícia', 'Admin' => 0];
        $dados = [];
        if ($docente) {
            $user['ProfessorStamp'] = 'p1';
            $dados['professor'] = [['nome' => 'Docente fictício']];
        }
        if ($estudante) {
            $dados['estudante'] = [['nome' => 'Estudante fictício', 'id' => 'e1']];
        }
        SessaoPortal::iniciar(app('session.store'), ['usuario' => [$user]] + $dados, [], $representacao);
    }

    public function test_docente_abre_a_pagina_sem_depender_do_resumo_da_agenda(): void
    {
        $this->entrar();
        $this->get(self::PAGINA)->assertOk()
            ->assertSee('data-pagina-disponibilidade', false)
            ->assertSee('/agenda/consulta?vista_agenda=professor', false)
            ->assertSee('data-disponibilidades', false);
        Http::assertNothingSent();
    }

    public function test_menu_da_conta_dupla_conduz_a_vista_docente_mesmo_na_area_de_estudante(): void
    {
        Schema::create('events', fn ($t) => $t->id());
        Http::fake(['portal.example.test/api/get_edicaoprecadastro' => Http::response(['message' => []])]);
        $this->entrar(estudante: true);
        $this->get('/home?vista_agenda=estudante')->assertOk()
            ->assertSeeInOrder(['Docência', 'href="'.route('agenda.disponibilidade.pagina', ['vista_agenda' => 'professor']).'"', 'Disponibilidade'], false);
        $this->get(self::PAGINA)->assertOk()->assertSee('data-pagina-disponibilidade', false);
        $this->getJson(self::CONSULTA.'&vista_agenda=estudante')->assertForbidden();
        Http::assertSentCount(1);
    }

    public function test_sem_vinculo_docente_nao_ha_atalho_nem_acesso_directo(): void
    {
        Schema::create('events', fn ($t) => $t->id());
        Http::fake(['portal.example.test/api/get_edicaoprecadastro' => Http::response(['message' => []])]);
        foreach ([true, false] as $estudante) {
            $this->entrar(docente: false, estudante: $estudante);
            $this->get('/home')->assertOk()->assertDontSee(self::PAGINA, false);
            $this->get(self::PAGINA)->assertForbidden();
            $this->getJson(self::CONSULTA)->assertForbidden();
            $this->getJson(self::CONSULTA.'&vista_agenda=professor')->assertForbidden();
        }
        Http::assertSentCount(2);
    }

    public function test_entrar_como_pode_consultar_a_proposta_sem_marcar_ou_trocar_faixas(): void
    {
        $dados = ['agora' => '2026-12-20T08:00:00+02:00', 'periodos' => [['id' => 3, 'titulo' => 'Proposta A']]];
        Http::fake(['agenda.example.test/api/agenda/consulta' => Http::response([
            'status' => true, 'data' => $dados + ['partilhar_aniversario' => false, 'eventos' => [['title' => 'Reunião']]],
        ])]);
        $this->entrar(representacao: true);
        $this->get(self::PAGINA)->assertOk()
            ->assertSee('data-pagina-disponibilidade', false)->assertSee('data-leitura="1"', false);
        $this->getJson(self::CONSULTA.'&vista_agenda=professor')->assertOk()
            ->assertJsonPath('data.periodos.0.titulo', 'Proposta A')->assertJsonMissingPath('data.partilhar_aniversario')
            ->assertJsonMissingPath('data.eventos');
        $this->postJson(self::PAGINA, ['faixa_id' => 7, 'disponivel' => true])->assertForbidden();
        $this->postJson(self::PAGINA, ['origem_id' => 7, 'destino_id' => 9])->assertForbidden();
        Http::assertSentCount(1);
    }

    public function test_sessao_antiga_oferece_login_sem_expor_ou_alterar_faixas(): void
    {
        $this->entrar();
        app('session.store')->forget('agenda_titular');
        $this->get(self::PAGINA)->assertOk()
            ->assertSeeText('Entrar com a minha conta')
            ->assertDontSee('data-pagina-disponibilidade', false);
        $this->getJson(self::CONSULTA.'&vista_agenda=professor')->assertForbidden();
        $this->postJson(self::PAGINA, ['faixa_id' => 7, 'disponivel' => true])->assertForbidden();
        $this->postJson(self::PAGINA, ['origem_id' => 7, 'destino_id' => 9])->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_troca_envia_as_duas_faixas_numa_unica_operacao_do_titular(): void
    {
        Http::fake(['agenda.example.test/api/agenda/disponibilidade' => Http::response([
            'status' => true, 'data' => ['origem_id' => 7, 'destino_id' => 9],
        ])]);
        $this->entrar(estudante: true);
        $faixas = ['origem_id' => 7, 'destino_id' => 9];
        $this->postJson('/agenda/disponibilidade?vista_agenda=estudante', $faixas)->assertForbidden();
        $this->postJson(self::PAGINA, $faixas + ['email' => 'falso@example.test', 'perfil' => 'funcionario'])->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->data() == $faixas + ['email' => 'titular@example.test', 'perfil' => 'professor']);
    }

    public function test_trocas_com_colegas_separam_a_consulta_das_decisoes_e_fixam_a_identidade(): void
    {
        $url = '/agenda/trocas?vista_agenda=professor';
        $decisao = ['accao' => 'aceitar', 'pedido_id' => '52'];
        Http::fake(['agenda.example.test/api/agenda/trocas' => Http::response([
            'status' => true, 'data' => ['pedidos' => []],
        ])]);
        $this->entrar(representacao: true);
        $this->getJson($url.'&accao=consulta')->assertOk()->assertJsonPath('data.pedidos', []);
        $this->getJson($url.'&accao=aceitar&pedido_id=52')->assertUnprocessable();
        $this->postJson($url, $decisao)->assertForbidden();
        $this->postJson($url, ['accao'=>'pedir','aula_id'=>1,'outra_id'=>2])->assertForbidden();
        $this->entrar(docente: false, estudante: true);
        $this->getJson($url.'&accao=consulta')->assertForbidden();
        $this->postJson($url, $decisao)->assertForbidden();
        $this->entrar();
        $this->json('HEAD', $url.'&accao=aceitar&pedido_id=52')->assertUnprocessable();
        $this->getJson($url.'&accao=opcoes&aula_id=1')->assertOk();
        $this->postJson($url, $decisao + ['aula_id'=>4])->assertUnprocessable();
        $this->postJson($url, ['accao'=>'pedir','aula_id'=>5,'outra_id'=>5])->assertUnprocessable();
        $this->postJson($url, $decisao + ['email'=>'falso@example.test','ProfessorStamp'=>'doc2'])->assertOk();
        Http::assertSentCount(3);
        Http::assertSent(fn (Request $r) => $r->data() == $decisao + ['email' => 'titular@example.test', 'perfil' => 'professor']);
    }

    public function test_consulta_leve_isola_as_faixas_do_titular_mesmo_com_a_api_anterior(): void
    {
        $dados = [
            'agora' => '2026-12-20T08:00:00+02:00',
            'periodos' => [[
                'id' => 3, 'titulo' => 'Proposta A',
                'abre' => '2026-12-18T08:00:00+02:00', 'fecha' => '2026-12-22T17:00:00+02:00',
                'obrigatoria' => true, 'regras' => [],
                'faixas' => [['id' => 7, 'dia_semana' => 1, 'inicio' => '08:00', 'fim' => '08:45', 'disponivel' => true]],
            ]],
        ];
        Http::fake(['agenda.example.test/api/agenda/consulta' => Http::response([
            'status' => true,
            'data' => $dados + ['eventos' => [['title' => 'Reunião']], 'indicadores' => ['disciplinas' => 3]],
        ])]);
        $this->entrar(estudante: true);
        $this->getJson(self::CONSULTA.'&vista_agenda=professor&email=falso@example.test&incluir_indicadores=1&incluir_aniversarios=1')
            ->assertOk()->assertExactJson(['data' => $dados]);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r['email'] === 'titular@example.test'
            && $r['perfil'] === 'professor' && $r['apenas_disponibilidade'] === true
            && $r['incluir_indicadores'] === false && $r['incluir_aniversarios'] === false);
    }
}
