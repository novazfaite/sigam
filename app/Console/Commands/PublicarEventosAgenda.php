<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Support\AgendaEndpoint;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PublicarEventosAgenda extends Command
{
    protected $signature = 'agenda:publicar-eventos {--confirmar-vazio : Confirmar a remoção de todos os eventos gerais publicados}';
    protected $description = 'Publica os eventos gerais deste portal no calendário institucional.';

    public function handle(): int
    {
        $url = AgendaEndpoint::url(config('services.agenda.url'));
        $token = (string)config('services.agenda.token_eventos_portal');
        $origem = (string)config('services.agenda.origem_eventos_portal');
        if ($url === null || trim($origem) === '' || trim($token) === '' || $token === config('services.agenda.token')) {
            $this->error('Configure a URL da agenda, a origem institucional e a credencial dedicada de publicação.');
            return self::FAILURE;
        }
        $http = Http::acceptJson()->asJson()->withToken($token)->withoutRedirecting()->connectTimeout(5)->timeout(120);
        $url .= '/agenda/eventos-portal';
        try {
            $actual = $http->post($url, ['operacao'=>'consulta','origem'=>$origem]);
            if (!$actual->successful() || !is_string($actual->json('versao'))) {
                $this->error('Não foi possível consultar a revisão do calendário institucional. HTTP '.$actual->status().'.');
                return self::FAILURE;
            }
            // Uma única leitura da origem inclui eventos históricos e futuros e detecta remoções.
            $eventos = Event::query()->orderBy('id')->get(['id','title','description','start','end','allDay'])
                ->map(fn ($e) => ['id'=>(string)$e->id,'titulo'=>$e->title,'descricao'=>$e->description,
                    'inicio'=>$e->start,'fim'=>$e->end,'dia_inteiro'=>(bool)$e->allDay])->values()->all();
            $resultado = $http->post($url, ['operacao'=>'publicacao','origem'=>$origem,'base'=>$actual->json('versao'),
                'quantidade'=>count($eventos),'confirmar_vazio'=>(bool)$this->option('confirmar-vazio'),'eventos'=>$eventos]);
        } catch (ConnectionException $e) {
            $this->error('A API institucional não respondeu. A publicação pode ser repetida.');
            return self::FAILURE;
        }
        if (!$resultado->successful() || $resultado->json('quantidade') !== count($eventos)) {
            $this->error(match($resultado->status()) {
                409 => 'A revisão mudou, a origem difere ou ficou vazia. Para remover o último evento, confirme com --confirmar-vazio.',
                422 => 'A origem contém um evento inválido. '.collect($resultado->json('errors.eventos', []))->first(),
                default => 'A API recusou a publicação. HTTP '.$resultado->status().'.',
            });
            return self::FAILURE;
        }
        $this->info(count($eventos).' eventos gerais publicados.');
        return self::SUCCESS;
    }
}
