<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublicarEventosAgendaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:',
            'services.agenda.url'=>'https://agenda.example.test/api','services.agenda.token'=>'leitura-ficticia',
            'services.agenda.token_eventos_portal'=>'publicador-ficticio','services.agenda.origem_eventos_portal'=>'FICTICIO']);
        Http::preventStrayRequests();
        Schema::create('events',function ($t) {
            $t->id(); $t->string('title'); $t->text('description')->nullable();
            $t->dateTime('start'); $t->dateTime('end')->nullable(); $t->boolean('allDay')->nullable();
        });
    }

    public function test_comando_publica_identificadores_e_o_fim_original(): void
    {
        DB::table('events')->insert(['id'=>13,'title'=>'Dia geral','description'=>'Encontro',
            'start'=>'2020-01-01 00:00:00','end'=>null,'allDay'=>true]);
        Http::fakeSequence()->push(['versao'=>'0'])->push(['quantidade'=>1]);
        $this->artisan('agenda:publicar-eventos')->assertSuccessful();
        Http::assertSent(fn (Request $r) => $r->url()==='https://agenda.example.test/api/agenda/eventos-portal'
            && $r->hasHeader('Authorization','Bearer publicador-ficticio') && $r['operacao']==='publicacao'
            && $r['base']==='0' && $r['origem']==='FICTICIO' && $r['eventos'][0]['id']==='13'
            && $r['eventos'][0]['fim']===null && $r['eventos'][0]['dia_inteiro']===true && !$r['confirmar_vazio']);
    }

    public function test_origem_vazia_requer_confirmacao_e_erro_de_revisao_nao_e_repetido(): void
    {
        Http::fakeSequence()->push(['versao'=>str_repeat('a',64)])->push([],409);
        $this->artisan('agenda:publicar-eventos')->assertFailed();
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => $r['operacao']==='publicacao' && $r['eventos']===[] && !$r['confirmar_vazio']);
    }

    public function test_token_de_leitura_nao_publica_eventos(): void
    {
        config(['services.agenda.token_eventos_portal'=>'leitura-ficticia']);
        $this->artisan('agenda:publicar-eventos')->assertFailed();
        Http::assertNothingSent();
    }
}
