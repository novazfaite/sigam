<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VerificarCartaoPortalTest extends TestCase
{
    private const URL = 'https://api.example.test/api/';
    private string $codigo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config([
            'cache.stores.file' => ['driver'=>'array'],
            'session.driver' => 'array',
            'services.agenda.url' => self::URL,
            'services.agenda.token' => 'fixture',
            'constants.URL_BASE' => self::URL,
        ]);
        $this->codigo = 'SIGA-CE1-'.str_repeat('a', 64);
        Http::preventStrayRequests();
    }

    public function test_emissao_individual_e_estados(): void
    {
        $fila = Http::sequence();
        foreach (['Válido','Expirado','Revogado'] as $estado) {
            $fila->push(['status'=>true,'data'=>[
                'estado'=>$estado, 'numero'=>'CE-2026-5', 'nome'=>'Pessoa de Teste',
                'curso'=>'Engenharia', 'instituicao'=>'Instituição de Teste',
                'numero_estudante'=>'00033', 'emitido_em'=>'2026-12-22', 'valido_ate'=>'2030-12-31',
                'revogado_em'=>$estado==='Revogado'?'2027-01-15':null,
                'fotografia'=>'data:image/jpeg;base64,YWJj', 'operador'=>'Oficial de Teste',
                'contactos'=>'Secretaria', 'grau'=>'Licenciatura', 'tipo_titular'=>'Estudante', 'stamp'=>'privado-do-teste',
            ]]);
        }
        Http::fake([self::URL.'cartoes/verificar'=>$fila]);
        foreach (['Válido','Expirado','Revogado'] as $estado) {
            $r = $this->get('/verify/'.$this->codigo)->assertOk()
                ->assertSee('>'.$estado.'<', false)->assertSee('CE-2026-5')->assertSee('Oficial de Teste')->assertSee('Secretaria')->assertSee('Licenciatura')->assertSee('22/12/2026')
                ->assertSee('data:image/jpeg;base64,YWJj', false)->assertDontSee('privado-do-teste')
                ->assertHeader('Referrer-Policy','no-referrer')->assertDontSee($this->codigo);
            $this->assertStringContainsString('no-store',$r->headers->get('Cache-Control'));
            if ($estado==='Revogado') $r->assertSee('15/01/2027');
            if ($estado!=='Válido') $r->assertSee('já não é válido');
        }
        Http::assertSentCount(3);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization','Bearer fixture') && $r->data()===['codigo'=>strtoupper($this->codigo)]);
    }

    public function test_cartoes_de_pessoal_e_separacao_do_tipo_de_emissao(): void
    {
        $dados = [
            'estado'=>'Válido', 'numero'=>'CD-2026-4', 'nome'=>'Rita Exemplo', 'numero_estudante'=>'D-4',
            'instituicao'=>'Escola exemplo','curso'=>'Maputo','grau'=>'Assistente','operador'=>'Operador Exemplo',
            'emitido_em'=>'2026-12-22', 'valido_ate'=>'2030-02-12', 'contactos'=>'Secretaria',
        ];
        $docente = ['status'=>true,'data'=>['tipo_titular'=>'Docente']+$dados];
        Http::fake([self::URL.'cartoes/verificar'=>Http::sequence()
            ->push($docente)->push(['status'=>true,'data'=>['tipo_titular'=>'Funcionário']+$dados])
            ->push($docente)->push(['status'=>true,'data'=>['tipo_titular'=>'Estudante']+$dados])
            ->push(['status'=>true,'data'=>['tipo_titular'=>'Docente','operador'=>'']+$dados])]);
        $url = '/verify/SIGA-CP1-'.str_repeat('a',64);
        $this->get($url)->assertOk()->assertSee('Cartão de docente')->assertSee('Categoria')->assertSee('Delegação')
            ->assertSee('Operador Exemplo')->assertSee('Ficha n.º')->assertDontSee('Estudante n.º');
        $this->get($url)->assertOk()->assertSee('Cartão de funcionário')->assertSee('Sector')->assertSee('Cargo');
        $this->get('/verify/'.$this->codigo)->assertStatus(503)->assertDontSee('Rita Exemplo');
        $this->get($url)->assertStatus(503)->assertDontSee('Rita Exemplo');
        $this->get($url)->assertStatus(503)->assertDontSee('Rita Exemplo');
        $this->get('/verify/SIGA-CP1-xyz')->assertStatus(400);
        Http::assertSentCount(5);
    }

    public function test_rejeita_codigos_invalidos_e_respostas_incompletas(): void
    {
        Http::fake([self::URL.'cartoes/verificar'=>Http::sequence()
            ->push(['status'=>false],404)->push('Erro',500)->push(['status'=>true,'data'=>['estado'=>'Válido']])
            ->push(['status'=>true,'data'=>['estado'=>'Desconhecido']])]);
        $this->get('/verify/SIGA-CE1-abc')->assertStatus(400);
        Http::assertNothingSent();
        $this->get('/verify/'.$this->codigo)->assertNotFound();
        for ($i=0;$i<3;$i++) {
            $this->get('/verify/'.$this->codigo)->assertStatus(503)->assertDontSee('>Válido<',false);
        }
    }

    public function test_codigo_antigo_consulta_apenas_o_registo_de_impressao(): void
    {
        Http::fake([self::URL.'verify'=>Http::response(['result'=>[['objecto'=>'Cartão de Estudante']]])]);
        $this->get('/verify/ANTIGO123')->assertOk()->assertSee('registo de impressão')->assertDontSee('>Válido<',false);
        Http::assertSentCount(1);
    }
}
