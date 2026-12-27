<?php

namespace Tests\Feature;

use App\Classes\Tools;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DisciplinasActivasDocenteTest extends TestCase
{
    private const URL = '/professor/disciplina_a_licionar';
    private const API = 'https://api.example.test/api/disciplina_a_licionar';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.agenda.token' => '',
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'session.driver' => 'array',
            'cache.default' => 'array',
            'constants.URL_BASE' => 'https://api.example.test/api/',
            'constants.URL_BASE_Home' => 'http://localhost/',
            'app.key' => 'base64:'.base64_encode(str_repeat('x', 32)),
        ]);
        Http::preventStrayRequests();
        $this->withoutVite();
    }

    private function docente(): array
    {
        return [
            'user' => ['email' => 'docente@example.test', 'nome' => 'Docente fictício', 'ProfessorStamp' => 'p1', 'Admin' => 0],
            'professor' => [['nome' => 'Docente fictício']],
        ];
    }

    private function linha(string $id, mixed $activo): array
    {
        return [
            'dli_id' => $id, 'dis_id' => 'd1', 'Disciplina' => 'Análise '.$id, 'Abreviatura' => 'A',
            'Frequencia' => '2 Ano', 'Turma' => 'Turma '.$id, 'edicao' => '01', 'aacdemico' => '2025',
            'Semestre' => '1º Semestre', 'Periodo' => 'Diurno', 'Activo' => $activo,
        ];
    }

    public function test_filtra_antes_da_pesquisa_e_paginacao_e_usa_apenas_o_email_da_sessao(): void
    {
        $linhas = [
            $this->linha('excluida', 'Inactivo'), $this->linha('a', 'Activo'),
            $this->linha('outra', 'Activo') + ['ProfessorStamp' => 'p2'],
            $this->linha('b', 1), $this->linha('c', '1'), $this->linha('d', true),
            $this->linha('e', ' ACTIVO ') + ['ProfessorStamp' => 'p1'],
            $this->linha('sem-estado', null), $this->linha('inválida', 'false'), $this->linha('', 1),
            $this->linha('zero', '0'), $this->linha('falsa', false), $this->linha('bloqueada', 0), null,
        ];
        for ($i = 1; $i <= 20; $i++) {
            $linhas[] = $this->linha('seguinte-'.$i, 'Activo');
        }
        Http::fake([self::API => Http::response(['status' => true, 'data' => $linhas])]);
        $this->withSession($this->docente())->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(self::URL.'?email=outro@example.test&ProfessorStamp=p2&Activo=0&search=excluida&page=2')
            ->assertOk()->assertViewIs('disiplinaalicionar')
            ->assertViewHas('disciplinas', fn ($lista) => array_is_list($lista) && count($lista) === 25
                && array_slice(array_column($lista, 'dli_id'), 0, 5) === ['a', 'b', 'c', 'd', 'e']
                && array_unique(array_column($lista, 'Activo')) === ['Activo'])
            ->assertSeeText('Análise seguinte-20')->assertDontSeeText('Análise excluida')->assertDontSeeText('Turma outra');
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $pedido) => $pedido->url() === self::API
            && $pedido->data() === ['email' => Tools::aesEncriptar('docente@example.test')]);
    }

    public function test_codigo_por_atribuicao_e_nome_se_ambiguo_ou_agenda_indisponivel(): void
    {
        config(['services.agenda.url'=>'https://api.example.test/api','services.agenda.token'=>'teste']);
        $url = 'https://api.example.test/api/agenda/codigos-turmas';
        $linhas = [$this->linha('a',1), array_replace($this->linha('b',1),['Turma'=>'Turma a']),
            $this->linha('c',1), $this->linha('inactiva',0)];
        Http::fake([
            self::API => Http::response(['status'=>true,'data'=>$linhas]),
            $url => Http::sequence()->push(['status'=>true,'data'=>[
                ['dli_id'=>'b','codigo_turma'=>'002'], ['dli_id'=>'a','codigo_turma'=>'00109260'],
                ['dli_id'=>'inactiva','codigo_turma'=>'NUNCA'],
            ]])->push([],503),
        ]);
        $this->withSession($this->docente())->get(self::URL.'?email=outro@example.test')
            ->assertOk()->assertSee('data-coluna="codigo"', false)
            ->assertSeeTextInOrder(['Análise a','00109260','Turma a','Análise b','002','Turma a','Por confirmar','Turma c'])
            ->assertDontSeeText('NUNCA')->assertViewHas('disciplinas',fn ($l) => array_column($l,'codigo_turma') === ['00109260','002','']);
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => $r->url()===$url && $r->hasHeader('Authorization','Bearer teste')
            && $r->data()===['email'=>'docente@example.test','perfil'=>'professor']);
        $this->get(self::URL)->assertOk()->assertSeeText('Turma a')->assertDontSeeText('00109260')
            ->assertSeeText('Tentar novamente')->assertSeeText('Indisponível');
    }

    public function test_lista_com_resposta_parcial_codigos_antigos_e_turmas_homonimas(): void
    {
        config(['services.agenda.url'=>'https://api.example.test/api','services.agenda.token'=>'teste']);
        $linhas = [$this->linha('a',1), $this->linha('b',1)+['tur_codigo'=>' 00112 '],
            $this->linha('c',1)+['CodigoTUrma'=>'00113'], $this->linha('d',1)+['tur_id'=>'matricula']];
        Http::fake([
            self::API => Http::response(['status'=>true,'data'=>$linhas]),
            'https://api.example.test/api/agenda/codigos-turmas'=>Http::response(['status'=>true,'data'=>[
                ['DLI_ID'=>' A  ','CODIGO_TURMA'=>'00111'], ['dli_id'=>'d','codigo_turma'=>'00114'],
                ['dli_id'=>'d','codigo_turma'=>'00115'],
            ]]),
        ]);
        $this->withSession($this->docente())->get(self::URL)->assertOk()
            ->assertViewHas('disciplinas',fn ($l) => array_column($l,'codigo_turma') === ['00111','00112','00113',''])
            ->assertDontSeeText('matricula')->assertDontSeeText('Tentar novamente');
    }

    public function test_lista_vazia_sem_atribuicoes_activas_ou_sem_dados_na_api_legada(): void
    {
        Http::fake([self::API => Http::sequence()
            ->push(['status' => true, 'data' => [$this->linha('anterior', 'Inactivo')]])
            ->push(['status' => false, 'data' => [], 'message' => 'Sem dados para exibir!'], 400)
            ->push(['status' => false, 'data' => [], 'message' => 'Acesso negado.'], 403)]);
        $this->withSession($this->docente());
        foreach ([1, 2] as $consulta) {
            $this->get(self::URL)->assertOk()->assertViewHas('disciplinas', [])->assertDontSeeText('Turma anterior');
        }
        $this->get(self::URL)->assertRedirect(route('internal_error_server_e'));
    }

    public function test_nao_consulta_a_api_sem_sessao_ou_sem_o_perfil_docente(): void
    {
        Http::fake();
        $this->get(self::URL)->assertRedirect(route('login'));
        $this->withSession(['user' => ['email' => 'aluno@example.test'], 'estudante' => [['nome' => 'Teste']]])
            ->get(self::URL)->assertRedirect(route('home'));
        Http::assertNothingSent();
    }
}
