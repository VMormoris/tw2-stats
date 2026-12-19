<?php

namespace App\Services;

use App\Repositories\ConquerRepository;
use App\Repositories\VillageRepository;

/**
 * Class for handling village logic on our app
 */
class VillageService
{
    public function __construct(private VillageRepository $villages, private ConquerRepository $conquers) {}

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
        return $this->conquers->ofWorld($world, $filter, $page, $items)->toArray();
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
        $village['conquers'] = $this->conquers->countTakeoversOfVillage($world, $id);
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
        return $this->conquers->ofVillage($world, $id, $page, $items)->toArray();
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