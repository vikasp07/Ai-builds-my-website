<?php

namespace App\Services\Search;

use App\Contracts\SearchProvider;
use App\DTOs\SearchResult;

class NullSearchProvider implements SearchProvider
{
    public function searchBusiness(string $name, string $city): SearchResult
    {
        return new SearchResult([], '', ['provider' => 'null']);
    }
}
