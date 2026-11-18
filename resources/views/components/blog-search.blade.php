<form method="GET" class="mb-6 space-y-2" role="search">
    <label for="blog-query" class="block text-sm font-medium">Search posts</label>
    <input id="blog-query" type="search" name="q" value="{{ request('q') }}" placeholder="Search posts..." maxlength="200" class="border rounded px-3 py-2 w-full">
    <label for="blog-sort" class="text-sm font-medium">Sort results</label>
    <select id="blog-sort" name="sort" class="border rounded px-3 py-2">
        <option value="relevance" @selected(request('sort', request('q') ? 'relevance' : 'created') === 'relevance')>Relevance</option>
        <option value="alphabetical" @selected(request('sort') === 'alphabetical')>Alphabetical (A-Z)</option>
        <option value="created" @selected(request('sort', request('q') ? 'relevance' : 'created') === 'created')>Creation date (newest first)</option>
    </select>
    <button class="border rounded px-3 py-2" type="submit">Search</button>
</form>
