<?php

namespace App\Contracts;

use App\DTOs\SearchResult;

interface SearchProvider
{
    public function searchBusiness(string $name, string $city): SearchResult;
}
