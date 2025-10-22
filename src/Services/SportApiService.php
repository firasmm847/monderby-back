<?php

namespace App\Services;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class SportApiService
{
    private HttpClientInterface $client;
    //private string $apiUrl = 'https://api.sportdataapi.com/v1';
    //private string $apiUrl = 'https://api.football-data.org/v4/matches?status=SCHEDULED,LIVE';
    private string $apiUrl = 'https://api.football-data.org/v4/matches?status=SCHEDULED,LIVE';
    //private string $apiUrl = 'https://v3.football.api-sports.io';
    private string $apiKey;
    private string $apikey2 = '777060358657414abf8a1ce3e4899743';

    public function getMatchesToday(): array
    {
        $response = $this->client->request('GET', "{$this->apiUrl}/v4/teams/86/matches?status=SCHEDULED", [
            'headers' => [
                'X-Auth-Token' => $this->apikey2
            ],
            'query' => [
                'status' => 'SCHEDULED,LIVE', // uniquement les matchs à venir ou en cours
            ]
        ]);

        return $response->toArray();
    }

    public function __construct(HttpClientInterface $client, string $apiKey)
    {
        $this->client = $client;
        $this->apiKey = $apiKey;
    }

    public function fetchCompetitions(): array
    {
        $response = $this->client->request('GET', "{$this->apiUrl}/competitions", [
            'headers' => [
                'x-apisports-key' => $this->apiKey
                //'X-Auth-Token' => $this->apiKey
            ]
        ]);

        $data = $response->toArray();

        return $data['competitions'] ?? [];
    }

    public function getMatchesByCompetition(int $competitionId): array
    {
        $response = $this->client->request('GET', "{$this->apiUrl}/competitions/{$competitionId}/matches", [
            'headers' => [
                'X-Auth-Token' => $this->apiKey
            ],
            'query' => [
                'status' => 'SCHEDULED,LIVE', // uniquement les matchs à venir ou en cours
            ]
        ]);

        return $response->toArray();
    }

    public function getLiveMatchesOrganized(): array
    {
        $response = $this->client->request('GET', "{$this->apiUrl}/matches", [
            'headers' => [
                'X-Auth-Token' => $this->apiKey,
            ],
            'query' => [
                'status' => 'LIVE'
            ]
        ]);

        $matches = $response->toArray()['matches'] ?? [];

        $organized = [];

        foreach ($matches as $match) {
            $country = $match['competition']['area']['name'];
            $competition = $match['competition']['name'];

            $organized[$country][$competition][] = [
                'home' => $match['homeTeam']['name'],
                'away' => $match['awayTeam']['name'],
                'score' => $match['score'],
                'date' => $match['utcDate']
            ];
        }

        return $organized;
    }


    /**
     * Récupère toutes les ligues disponibles.
     */
    public function fetchLeagues(): array
    {
        $response = $this->client->request('GET', "{$this->apiUrl}/matches", [
            'headers' => [
                'X-Auth-Token' => $this->apiKey
            ],
            'query' => [
                'status' => 'SCHEDULED,LIVE'
            ]
        ]);

        return $response->toArray();
    }

    /**
     * Récupère toutes les équipes d'une ligue.
     */
    public function fetchTeams(int $leagueId): array
    {
        $response = $this->client->request('GET', "{$this->apiUrl}/soccer/teams", [
            'query' => [
                'apikey' => $this->apiKey,
                'league_id' => $leagueId
            ]
        ]);

        return $response->toArray();
    }

    /**
     * Récupère tous les matchs d'une ligue.
     */
    public function fetchMatches(int $leagueId): array
    {
        $response = $this->client->request('GET', "{$this->apiUrl}/soccer/matches", [
            'query' => [
                'apikey' => $this->apiKey,
                'league_id' => $leagueId
            ]
        ]);

        return $response->toArray();
    }
}
