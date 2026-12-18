<?php

namespace App\Services;

use App\Models\Conquer;
use App\Repositories\VillageRepository;

/**
 * Class for handling village logic on our app
 */
class VillageService
{
    public function __construct(private VillageRepository $villages) {}

    /**
     * Getter for a subset of all conquers in the world
     * @param string $world Name of the world we are intrested
     * @param string $filter The filter that will be use to check for matching village, player or tribe name
     * @param int $page Number of the page that will be returned
     * @param int $items Number of last conquered villages that will be showned on the table
     * @return array json object containing the conquers records
     */
    public function global_conquers(string $world, string $filter, int $page, int $items)
    {
        //"Prepare" global conquers queries
        $conquers = Conquer::where('conquers.wid', $world)->select(
            'conquers.vid',
            'conquers.name AS name',
            'villages.x', 'villages.y',
            'conquers.prevpid', 'pl1.name AS old owner',
            'conquers.nextpid', 'pl2.name AS new owner',
            'conquers.prevtid', 'tr1.name AS old tribe',
            'conquers.nexttid', 'tr2.name AS new tribe',
            'conquers.points',
            'conquers.timestamp'
        )->join('players AS pl1', fn ($join) => $join->on('pl1.id', '=', 'conquers.prevpid')->where('pl1.wid', '=', $world))
            ->join('villages', fn ($join) => $join->on('villages.id', '=', 'conquers.vid')->where('villages.wid', '=', $world))
            ->join('players AS pl2', fn ($join) => $join->on('pl2.id', '=', 'conquers.nextpid')->where('pl2.wid', '=', $world))
            ->join('tribes AS tr1', fn ($join) => $join->on('tr1.id', '=', 'conquers.prevtid')->where('tr1.wid', '=', $world))
            ->join('tribes AS tr2', fn ($join) => $join->on('tr2.id', '=', 'conquers.nexttid')->where('tr2.wid', '=', $world))
            ->whereColumn('conquers.prevpid', '!=', 'conquers.nextpid')
            ->where('conquers.nextpid', '!=', 0)
            ->where(function($query) use ($filter){
                $query->where('conquers.nname', 'like', $filter)
                    ->orWhere('pl1.nname', 'like', $filter)
                    ->orWhere('pl2.nname', 'like', $filter)
                    ->orWhere('tr1.nname', 'like', $filter)
                    ->orWhere('tr2.nname', 'like', $filter);
            })
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC');

        //Execute queries
        return $conquers->paginate($items, ['*'], 'page', $page)->toArray();
    }

    /**
     * Getter for all the data need it for village's overview page
     * @param string $world Name of the world that we are intrested
     * @param int $id Village's id
     * @return array json object containing village's overview
     */
    public function overview(string $world, int $id): array
    {
        $village = $this->villages->overview($world, $id);
        
        //Extra information
        $village['conquers'] = Conquer::where('conquers.wid', $world)->where('vid', '=', $id)->whereColumn('prevpid', '!=', 'nextpid')->where('nextpid', '!=', 0)->count();
        //History data for the graph: the village's points at every hour of the past 3 days,
        //the last held value carried forward up to the last dump the village was in
        $history = $this->villages->hourly($world, $id, now()->subDays(3));
        
        return array('details' => $village, 'graphs_data' => $history);
    }

    /**
     * Getter for a subset of village's history
     * @param string $world Name of the world we are intrested
     * @param int $id Village's id
     * @param int $page Number of the page that will be returned
     * @param int $items Number of history records that will be returned
     * @return array json object containing records of village's history
     */
    public function history(string $world, int $id, int $page, int $items): array
    {
        $count = $this->villages->countHistory($world, $id);
        $history = $this->villages->history($world, $id, ($page - 1) * $items, $items + 1);

        return array('total' => $count, 'data' => $history);
    }

    /**
     * Getter for villages's conquers
     * @param string $world Name of the world that we are intrested for
     * @param int $id Village's id
     * @param string $filter Filter for to check for matching village's, player's or tribe's name
     * @param int $page Number of the page that will be returned
     * @param int $items Number of records that will be returned
     * @return array json object containing village's conquers
     */
    public function conquers(string $world, int $id, string $filter, int $page, int $items)
    {        
        //"Prepare" village's conquers query
        $conquers = Conquer::where('conquers.wid', $world)->select(
            'conquers.name',
            'villages.x', 'villages.y',
            'conquers.prevpid', 'pl1.name AS old owner',
            'conquers.nextpid', 'pl2.name AS new owner',
            'conquers.prevtid', 'tr1.name AS old tribe',
            'conquers.nexttid', 'tr2.name AS new tribe',
            'conquers.points',
            'conquers.timestamp'
        )->join('villages', fn ($join) => $join->on('villages.id', '=', 'conquers.vid')->where('villages.wid', '=', $world))
            ->join('players AS pl1', fn ($join) => $join->on('pl1.id', '=', 'conquers.prevpid')->where('pl1.wid', '=', $world))
            ->join('players AS pl2', fn ($join) => $join->on('pl2.id', '=', 'conquers.nextpid')->where('pl2.wid', '=', $world))
            ->join('tribes AS tr1', fn ($join) => $join->on('tr1.id', '=', 'conquers.prevtid')->where('tr1.wid', '=', $world))
            ->join('tribes AS tr2', fn ($join) => $join->on('tr2.id', '=', 'conquers.nexttid')->where('tr2.wid', '=', $world))
            ->where('conquers.vid', '=', $id)
            ->whereColumn('conquers.prevpid', '!=', 'conquers.nextpid')
            ->orderBy('conquers.timestamp', 'DESC')
            ->orderBy('conquers.id', 'ASC');
        
        //Execute queries
        return $conquers->paginate($items, ['*'], 'page', $page)->toArray();
    }

    /**
     * Getter for village's name
     * @param string $world Name of the world we are intrested
     * @param int $id Village's id
     * @return array json object containing village's name
     */
    public function name(string $world, int $id)
    {
        $result = $this->villages->name($world, $id);
        $name = $result['name'] . ' (' . $result['x'] . '|' . $result['y'] . ')'; 
        return array('name' => $name);
    }

}