<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PerfilOpcoesAcademicasTest extends TestCase
{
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
        ]);
        $this->withoutVite();
        Http::preventStrayRequests();
    }

    private function perfil(array $registos, ?string $frequencia = null): DOMXPath
    {
        $sessao = [
            'user' => ['nome' => 'Pessoa de Exemplo', 'email' => 'aluno@example.test'],
            'estudante' => $registos,
            'aano' => $frequencia,
        ];
        $resposta = $this->withSession($sessao)->get('/perfil?vista_agenda=estudante');
        $resposta->assertOk()->assertViewIs('perfil')->assertDontSee('identificador-privado-ficticio');
        Http::assertNothingSent();

        $html = new DOMDocument();
        $html->loadHTML($resposta->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($html);
    }

    private function opcoes(DOMXPath $html, string $id): array
    {
        $opcoes = [];
        foreach ($html->query("//select[@id='$id']/option") as $opcao) {
            $opcoes[] = [$opcao->getAttribute('value'), trim($opcao->textContent), $opcao->hasAttribute('selected')];
        }

        return $opcoes;
    }

    public function test_cada_lista_elimina_repeticoes_sem_descartar_outros_anos_ou_turmas(): void
    {
        $html = $this->perfil([
            ['curso' => 'Gestão  Pública', 'frequencia' => '1º', 'turma' => 'Turma A', 'sexo' => 'F',
                'anoacademico' => '2026', 'AnoFrequencia' => '2025', 'PeStamp' => 'identificador-privado-ficticio'],
            ['curso' => ' GESTÃO PÚBLICA ', 'frequencia' => '2º', 'turma' => 'turma  a'],
            ['curso' => "Gestão\u{00a0}Pública", 'frequencia' => ' 2º ANO ', 'turma' => 'Turma B'],
            ['curso' => 'Informática', 'frequencia' => '1º ano', 'turma' => 'Turma B'],
            ['curso' => ' ', 'frequencia' => '3º', 'turma' => '  '],
            ['curso' => null, 'frequencia' => "\t", 'turma' => null],
            ['turma' => 'Turma C'],
        ], '2º');

        $this->assertSame([
            ['', 'Seleccione o curso', false],
            ['Gestão  Pública', 'Gestão Pública', false],
            ['Informática', 'Informática', false],
        ], $this->opcoes($html, 'id_curso'));
        $this->assertSame([
            ['', 'Seleccione a frequência', false],
            ['1º', '1º ano', false],
            ['2º', '2º ano', true],
            ['3º', '3º ano', false],
        ], $this->opcoes($html, 'id_frequencia'));
        $this->assertSame([
            ['', 'Seleccione a turma', false],
            ['Turma A', 'Turma A', false],
            ['Turma B', 'Turma B', false],
            ['Turma C', 'Turma C', false],
        ], $this->opcoes($html, 'id_turma'));
        $this->assertSame(3, $html->query('//details[contains(@class,"siga-bloco-perfil")]//select')->length);
        $this->assertStringContainsString('2026', $html->evaluate('string(//details[@open])'));
        $this->assertStringContainsString('2025', $html->evaluate('string(//details[@open])'));
    }

    public function test_valor_seleccionado_original_tem_preferencia_e_recarrega_apos_gravar(): void
    {
        $registos = [
            ['curso' => 'Artes', 'frequencia' => '2º ano', 'turma' => '01', 'sexo' => 'M'],
            ['curso' => 'artes', 'frequencia' => '2º', 'turma' => '1'],
            ['curso' => 'Artes', 'frequencia' => '3º', 'turma' => '1'],
        ];
        $html = $this->perfil($registos, '2º');
        $this->assertSame(['2º', '2º ano', true], $this->opcoes($html, 'id_frequencia')[1]);
        $this->assertSame(['', '01', '1'], array_column($this->opcoes($html, 'id_turma'), 0));

        $this->post(route('atualiza_frequencia'), ['aano' => '3º'])->assertOk()->assertSessionHas('aano', '3º');
        $this->get('/perfil?vista_agenda=estudante')->assertOk()->assertSee('value="3º" selected', false);
        Http::assertNothingSent();
    }

    public function test_sessao_sem_opcao_correspondente_nao_cria_novos_valores_e_texto_e_escapado(): void
    {
        $html = $this->perfil([
            ['curso' => 'Línguas & Artes', 'frequencia' => '', 'turma' => 'A "B" <teste>', 'sexo' => 'F'],
            ['curso' => 'LÍNGUAS & ARTES', 'frequencia' => null, 'turma' => "\u{00a0}"],
        ], 'frequência ausente');

        $this->assertSame([['', 'Seleccione a frequência', false]], $this->opcoes($html, 'id_frequencia'));
        $this->assertSame(['Línguas & Artes', 'Línguas & Artes', false], $this->opcoes($html, 'id_curso')[1]);
        $this->assertSame(['A "B" <teste>', 'A "B" <teste>', false], $this->opcoes($html, 'id_turma')[1]);
        $this->assertSame(0, $html->query('//select/option/*')->length);
    }
}
