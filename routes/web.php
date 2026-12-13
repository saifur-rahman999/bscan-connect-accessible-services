<?php
use Illuminate\Http\Request;
use App\Support\AreaDirectory;
use App\Support\Catalogue;
use App\Support\GuidedSearch;
use App\Support\SearchText;
use App\Http\Middleware\PrivateResponse;
use App\Http\Middleware\MemberSession;
use App\Http\Middleware\StagingAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::get('/tester-preview', function () {
    abort_if(!config('staging.preview_link_hash'), 404);

    return response()->view('tester-preview')->header('Cache-Control', 'no-store');
})->name('tester-preview');

Route::post('/tester-preview', function (Request $request) {
    $previewHash = (string) config('staging.preview_link_hash');
    $token = $request->input('token');
    abort_unless(
        $previewHash !== '' && is_string($token) && strlen($token) === 64
        && hash_equals($previewHash, hash('sha256', $token)),
        404,
    );

    return response('', 303, ['Location' => '/bn', 'Cache-Control' => 'no-store'])
        ->cookie(StagingAccess::PREVIEW_COOKIE, $previewHash, 60 * 24 * 30, '/', null, true, true, false, 'lax');
})->middleware('throttle:30,1')->name('tester-preview.redeem');

Route::redirect('/', '/bn/home')->name('public-directory.root');
Route::prefix('{locale}')->where(['locale' => 'en|bn'])->middleware(MemberSession::class)->group(function () {
    require __DIR__.'/accounts.php';
    Route::get('/home', function (Request $request, string $locale) {
        $request->session()->forget(['filters', 'guided_draft', 'directory_context']);
        return redirect('/'.$locale)->header('Cache-Control', 'private, no-store');
    })->name('public-directory.home');

    Route::match(['get', 'post'], '/guided-search', function (Request $request, string $locale) {
        $terms = Catalogue::terms();
        $topics = GuidedSearch::topics();
        $areas = new AreaDirectory(DB::table('public_offerings')->distinct()->orderBy('area')->pluck('area'));
        $draft = $request->session()->get('guided_draft');
        $expiredDraft = $draft && $draft['expires'] <= time();
        if ($expiredDraft || $request->query('start') === '1') {
            $request->session()->forget('guided_draft');
            $draft = null;
        }
        $editing = $request->query('edit') === '1';
        $description = '';
        if ($draft) {
            try {
                $description = Crypt::decryptString($draft['description']);
            } catch (\Illuminate\Contracts\Encryption\DecryptException) {
                $request->session()->forget('guided_draft');
                $draft = null;
                $expiredDraft = true;
            }
        }
        $proposal = $editing ? null : ($draft['proposal'] ?? null);
        $invalidDescription = false;
        if ($request->isMethod('post')) {
            $submitted = $request->input('description');
            $invalidDescription = !is_string($submitted) || trim($submitted) === '' || mb_strlen($submitted) > 400;
            $description = is_string($submitted) ? mb_substr($submitted, 0, 400) : '';
            $proposal = null;
            if (!$invalidDescription) {
                $proposal = GuidedSearch::interpret($description, $areas, $terms);
                $request->session()->put('guided_draft', [
                    'description' => Crypt::encryptString($description), 'proposal' => $proposal, 'expires' => time() + 900,
                ]);
            }
        } elseif ($request->old('guided') === '1') {
            $age = $request->old('age');
            $proposal = [
                'category' => $request->old('category'), 'subcategory' => $request->old('subcategory'), 'topic' => $request->old('topic'),
                'area' => $request->old('area'), 'age' => is_scalar($age) ? $age : null,
            ] + ($proposal ?? ['features' => [], 'needs' => []]);
        }
        return response()->view('guided-search', compact('locale', 'terms', 'topics', 'areas', 'proposal', 'description', 'invalidDescription', 'expiredDraft', 'editing'), $invalidDescription ? 422 : 200)
            ->header('Cache-Control', 'private, no-store');
    })->name('public-directory.guided-search');

    Route::post('/search', function (Request $request, string $locale) {
        $terms = Catalogue::terms();
        $age = $request->input('age');
        if (is_string($age)) {
            $age = SearchText::westernDigits($age);
            $request->merge(['age' => ctype_digit($age) && strlen($age) <= 3 ? (int) $age : $age]);
        }
        $guided = $request->input('guided') === '1';
        $category = $request->input('category');
        if (is_string($category) && str_starts_with($category, 'entertainment:')) {
            $request->merge(['category' => 'entertainment', 'subcategory' => substr($category, strlen('entertainment:'))]);
        }
        $ageMessage = $locale === 'bn' ? 'বয়স পূর্ণ বছরে লিখুন, ০ থেকে ১২০।' : 'Enter an age from 0 to 120 in whole years.';
        $filters = $request->validate([
            'category'=>[$guided ? 'required' : 'nullable', Rule::in(array_keys($terms['categories']))],
            'subcategory'=>['nullable', Rule::in(array_keys($terms['entertainment']))],
            'topic' => ['nullable', Rule::in(array_keys(GuidedSearch::topics()))],
            'area'=>'nullable|string|max:160', 'query'=>'nullable|string|max:160',
            'required'=>'array|max:20', 'preferred'=>'array|max:20',
            'priority' => 'array:'.implode(',', array_keys($terms['features'])),
            'priority.*' => ['required', Rule::in(['any', 'preferred', 'required'])],
            'use_access_checklist' => 'sometimes|accepted',
            'access_features' => 'array|max:20',
            'access_features.*' => ['string', 'distinct', Rule::in(array_keys($terms['features']))],
            'require_all_access' => 'sometimes|accepted',
            'access_mode' => ['nullable', Rule::in(['required', 'preferred'])],
            'verified' => 'sometimes|accepted',
            'sort' => ['nullable', Rule::in(['rating', 'verified', 'title'])],
            'needs' => 'array|max:10',
            'needs.*' => ['string', 'distinct', Rule::in(array_keys($terms['access_needs']))],
            'min_score' => 'nullable|integer|between:6,10',
            'age' => 'nullable|integer|between:0,120',
            'preferred.*'=>['string','distinct', Rule::in(array_keys($terms['features']))],
            'required.*'=>['string','distinct', Rule::in(array_keys($terms['features']))]
        ], [
            'age.integer' => $ageMessage, 'age.between' => $ageMessage,
            'category.required' => $locale === 'bn' ? 'সেবার ধরন বেছে নিন।' : 'Choose a service category.',
        ] + ($locale === 'bn' ? [
            'category.in' => 'তালিকা থেকে সেবার ধরন বেছে নিন।',
            'subcategory.in' => 'তালিকা থেকে বিনোদনের ধরন বেছে নিন।',
            'topic.in' => 'তালিকা থেকে প্রশিক্ষণের বিষয় বেছে নিন।',
            'min_score.integer' => 'তালিকা থেকে প্রবেশগম্যতা রেটিং বেছে নিন।',
            'min_score.between' => 'তালিকা থেকে প্রবেশগম্যতা রেটিং বেছে নিন।',
            'query.string' => 'সেবা বা প্রতিষ্ঠানের নাম লিখুন।',
            'query.max' => 'সেবা বা প্রতিষ্ঠানের নাম ১৬০ অক্ষরের মধ্যে লিখুন।',
        ] : []));
        if (isset($filters['use_access_checklist'])) {
            $required = ($filters['access_mode'] ?? null) === 'required'
                || (!isset($filters['access_mode']) && isset($filters['require_all_access']));
            $features = $filters['access_features'] ?? [];
            $filters['required'] = $required ? $features : [];
            $filters['preferred'] = $required ? [] : $features;
        } elseif (isset($filters['priority'])) {
            $filters['required'] = array_keys($filters['priority'], 'required', true);
            $filters['preferred'] = array_keys($filters['priority'], 'preferred', true);
        }
        unset($filters['priority'], $filters['use_access_checklist'], $filters['require_all_access'], $filters['access_features'], $filters['access_mode']);
        if (isset($filters['preferred'])) {
            $filters['preferred'] = array_values(array_diff($filters['preferred'], $filters['required'] ?? []));
        }
        if (filled($filters['category'] ?? null) && $filters['category'] !== 'entertainment') {
            unset($filters['subcategory']);
        }
        if (($filters['category'] ?? null) !== 'training') {
            unset($filters['topic']);
        }
        $sort = $filters['sort'] ?? null;
        unset($filters['sort']);
        $request->session()->put('filters', $filters);
        if ($guided) {
            $request->session()->forget('guided_draft');
        }
        return redirect('/'.$locale.($sort ? '?'.http_build_query(['sort' => $sort]).'#services' : ''));
    })->name('public-directory.search');
    Route::post('/category', function (Request $request, string $locale) {
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(Catalogue::terms()['categories']))],
            'subcategory' => ['nullable', 'prohibited_unless:category,entertainment', Rule::in(array_keys(Catalogue::terms()['entertainment']))],
        ]);
        $filters = $request->session()->get('filters', []);
        unset($filters['subcategory'], $filters['topic']);
        $request->session()->put('filters', array_replace($filters, $data));
        return redirect('/'.$locale.'#services');
    })->name('public-directory.category');
    Route::post('/clear', function (Request $request, string $locale) {
        $filters = $request->session()->get('filters', []);
        $key = $request->input('remove');
        $feature = $request->input('feature');
        if ($key === null) {
            $request->session()->forget('filters');
            return redirect('/'.$locale);
        }
        if (in_array($key, ['required', 'preferred', 'needs'], true) && is_string($feature)) {
            $filters[$key] = array_values(array_diff($filters[$key] ?? [], [$feature]));
        } elseif (in_array($key, ['query', 'category', 'subcategory', 'topic', 'area', 'age', 'min_score', 'verified'], true)) {
            unset($filters[$key]);
            if ($key === 'category') {
                unset($filters['subcategory'], $filters['topic']);
            }
        }
        $request->session()->put('filters', $filters);
        return redirect('/'.$locale.'#services');
    })->name('public-directory.clear');
    Route::get('/', function (Request $request, string $locale) {
        $terms=Catalogue::terms();
        $topics = GuidedSearch::topics();
        $filters=$request->session()->get('filters',[]);
        $areas = new AreaDirectory(DB::table('public_offerings')->distinct()->orderBy('area')->pluck('area'));
        $query = DB::table('public_offerings as p')->select('p.*');
        $sort = $request->query('sort');
        $sort = in_array($sort, ['rating', 'verified', 'title'], true) ? $sort : '';
        if (!empty($filters['verified'])) {
            $query->whereNotNull('p.half_stars')->where('p.is_example', false);
        }
        if (filled($filters['age'] ?? null)) {
            $age = (int) $filters['age'];
            $query->join('offerings as o', 'o.id', '=', 'p.id')->addSelect('o.min_age', 'o.max_age')
                ->where(fn ($bounds) => $bounds->whereNull('o.min_age')->orWhere('o.min_age', '<=', $age))
                ->where(fn ($bounds) => $bounds->whereNull('o.max_age')->orWhere('o.max_age', '>=', $age))
                ->orderByRaw('CASE WHEN o.min_age IS NULL AND o.max_age IS NULL THEN 1 ELSE 0 END');
        }
        if (!empty($filters['min_score'])) {
            $query->where('p.half_stars', '>=', $filters['min_score']);
        }
        $suggested = [];
        foreach ($filters['needs'] ?? [] as $need) {
            $suggested = array_unique([...$suggested, ...$terms['access_needs'][$need]['features']]);
        }
        if (!empty($filters['query'])) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['query'])).'%';
            $query->where(function ($query) use ($term) {
                foreach (['title', 'title_bn', 'provider', 'provider_bn', 'branch', 'branch_bn'] as $column) {
                    $query->orWhereRaw("LOWER({$column}) LIKE ? ESCAPE '!'", [$term]);
                }
            });
        }
        if (isset($topics[$filters['topic'] ?? ''])) {
            $keywords = $topics[$filters['topic']]['search'];
            $query->where(function ($query) use ($keywords) {
                foreach ($keywords as $keyword) {
                    foreach (['title', 'title_bn', 'details', 'details_bn'] as $column) {
                        $query->orWhereRaw("LOWER(p.{$column}) LIKE ?", ['%'.mb_strtolower($keyword).'%']);
                    }
                }
            });
        }
        if (!empty($filters['preferred'])) {
            $query->selectSub(DB::table('findings as f')->selectRaw('COUNT(*)')
                ->whereColumn('f.assessment_id', 'p.assessment_id')->whereColumn('f.offering_id', 'p.id')
                ->whereIn('f.feature', $filters['preferred'])->where('f.state', 'available'), 'preferences_matched')
                ->orderByDesc('preferences_matched');
        }
        if (filled($filters['area'] ?? null)) {
            $filters['area'] = $areas->canonical($filters['area']);
            $query->whereIn('p.area', $areas->publishedNames($filters['area']));
        }
        foreach (['category','subcategory'] as $key) {
            if (!empty($filters[$key])) $query->where($key,$filters[$key]);
        }
        foreach ($filters['required'] ?? [] as $feature) {
            $query->whereExists(fn($q)=>$q->selectRaw('1')->from('findings as f')
                ->whereColumn('f.assessment_id','p.assessment_id')->whereColumn('f.offering_id','p.id')
                ->where('f.feature',$feature)->where('f.state','available'));
        }
        if ($sort !== '') {
            $query->reorder();
            match ($sort) {
                'verified' => $query->orderByRaw('CASE WHEN p.half_stars IS NOT NULL AND NOT p.is_example THEN 0 ELSE 1 END')
                    ->orderByRaw('CASE WHEN p.half_stars IS NOT NULL AND NOT p.is_example THEN p.assessed END DESC'),
                'title' => $query->orderByRaw($locale === 'bn' ? 'COALESCE(p.title_bn, p.title)' : 'p.title'),
                'rating' => $query->orderByDesc('p.half_stars'),
            };
        }
        $results = $query->orderByRaw('CASE WHEN p.half_stars IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('p.half_stars')->orderBy('p.id')->paginate(20);
        $results->appends(array_filter(['sort' => $sort]));
        $request->session()->put('directory_context', array_filter(['page' => $results->currentPage() > 1 ? $results->currentPage() : null, 'sort' => $sort]));
        $categoryCounts = DB::table('public_offerings')->selectRaw('category, COUNT(*) AS total')->groupBy('category')->pluck('total', 'category');
        $confirmed = DB::table('findings as f')
            ->join('public_offerings as current', function ($join) {
                $join->on('current.id', '=', 'f.offering_id')
                    ->on('current.assessment_id', '=', 'f.assessment_id');
            })
            ->whereIn('f.offering_id', $results->getCollection()->pluck('id'))
            ->where('f.state', 'available')
            ->get(['f.offering_id', 'f.feature'])
            ->groupBy('offering_id');

        $member = $request->user('member');
        $memberSavedIds = $member
            ? DB::table('member_saved_services')->where('member_id', $member->id)
                ->whereIn('offering_id', $results->getCollection()->pluck('id'))->pluck('offering_id')->map(fn ($id) => (int) $id)->all()
            : [];
        return response()->view('directory', compact('terms', 'topics', 'filters', 'areas', 'results', 'locale', 'suggested', 'confirmed', 'sort', 'categoryCounts', 'member', 'memberSavedIds'))
            ->header('Cache-Control', 'private, no-store');
    })->name('public-directory.index');
    Route::get('/services/{id}', function (Request $request, string $locale, int $id) {
        $item = DB::table('public_offerings as p')->join('offerings as o', 'o.id', '=', 'p.id')
            ->join('places as location', 'location.id', '=', 'o.place_id')
            ->join('services as service', 'service.id', '=', 'o.service_id')
            ->where('p.id', $id)->select('p.*', 'o.place_id', 'o.organization_id', 'o.min_age', 'o.max_age',
                'location.address_bn', 'location.landmark_bn', 'location.entrance_bn',
                'service.activities', 'service.activities_bn', 'service.preparation', 'service.preparation_bn')->first();
        abort_unless($item, 404);
        $features = $item->assessment_id ? DB::table('findings')->where('assessment_id', $item->assessment_id)->where('offering_id', $id)->get() : [];
        $filters = $request->session()->get('filters', []);
        $requiredFeatures = $filters['required'] ?? [];
        $related = DB::table('public_offerings as p')->where('p.id', '!=', $id)
            ->where('p.category', $item->category)->where('p.is_example', $item->is_example)
            ->orderByRaw('CASE WHEN p.area = ? THEN 0 ELSE 1 END', [$item->area]);
        if ($requiredFeatures) {
            $related->select('p.*')->selectSub(DB::table('findings as f')->selectRaw('COUNT(*)')
                ->whereColumn('f.assessment_id', 'p.assessment_id')->whereColumn('f.offering_id', 'p.id')
                ->whereIn('f.feature', $requiredFeatures)->where('f.state', 'available'), 'requirements_met')
                ->orderByDesc('requirements_met');
        }
        $related = $related->orderByDesc('p.half_stars')->orderBy('p.id')->limit(2)->get();
        $context = $request->session()->get('directory_context', []);
        $areas = new AreaDirectory([]);
        $areaLabel = $areas->label($item->area, $locale);
        $terms = Catalogue::terms();
        $detailId = $id;
        $showMap = $request->boolean('map');
        $member = $request->user('member');
        $memberSaved = $member && DB::table('member_saved_services')->where('member_id', $member->id)->where('offering_id', $id)->exists();
        $memberReview = null;
        $community = null;
        $publishedReviews = collect();
        if (!$item->is_example) {
            $approved = DB::table('community_reviews')->where('offering_id', $id)->where('status', 'published');
            $community = (clone $approved)->selectRaw('COUNT(*) AS total, AVG(rating) AS average')->first();
            $publishedReviews = $approved->orderByDesc('updated_at')->orderByDesc('id')
                ->select('rating', 'body')->simplePaginate(10, ['*'], 'community_page')->withQueryString()->fragment('community-reviews');
            if ($member) {
                $memberReview = DB::table('community_reviews')->where('member_id', $member->id)->where('offering_id', $id)->first();
            }
        }
        return response()->view('detail', compact('terms', 'item', 'detailId', 'showMap', 'features', 'locale', 'related', 'requiredFeatures', 'context', 'areas', 'areaLabel', 'member', 'memberSaved', 'community', 'publishedReviews', 'memberReview'))
            ->header('Cache-Control', 'private, no-store');
    })->whereNumber('id')->name('public-directory.service');
    Route::get('/directory/{type}/{id}', function (string $locale, string $type, int $id) {
        $column = $type === 'place' ? 'o.place_id' : 'o.organization_id';
        $list = DB::table('public_offerings as p')->join('offerings as o', 'o.id', '=', 'p.id')
            ->where($column, $id)->select('p.*')->orderBy('p.area')->orderBy('p.branch')->orderBy('p.title')->simplePaginate(20);
        abort_if($list->isEmpty(), 404);
        $entry = $list->first();
        $title = $type === 'place'
            ? ($locale === 'bn' ? ($entry->branch_bn ?? $entry->branch) : $entry->branch)
            : ($locale === 'bn' ? ($entry->provider_bn ?? $entry->provider) : $entry->provider);
        return response()->view('profile', [
            'title' => $title, 'list' => $list, 'terms' => Catalogue::terms(), 'locale' => $locale,
            'languagePath' => '/directory/'.$type.'/'.$id, 'areas' => new AreaDirectory([]),
        ])->header('Cache-Control', 'private, no-store');
    })->whereIn('type', ['place', 'organization'])->whereNumber('id')->name('public-directory.provider');
    Route::post('/services/{id}/correction', function (Request $request, string $locale, int $id) {
        abort_unless(DB::table('public_offerings')->where('id', $id)->exists(), 404);
        $reportTypes = Catalogue::terms()['report_types'];
        $bn = $locale === 'bn';
        $data = $request->validate([
            'report' => 'required|string|max:2000', 'reply_contact' => 'nullable|string|max:200',
            'report_type' => ['nullable', Rule::in(array_keys($reportTypes))],
        ], [
            'report.required' => $bn ? 'কী পরিবর্তন হয়েছে তা লিখুন।' : 'Describe what needs to change.',
            'report.string' => $bn ? 'পরিবর্তনের বিবরণ লিখুন।' : 'Enter a description.',
            'report.max' => $bn ? 'বিবরণ ২০০০ অক্ষরের মধ্যে লিখুন।' : 'Keep the description to 2,000 characters or fewer.',
            'reply_contact.string' => $bn ? 'যোগাযোগের তথ্য লিখুন।' : 'Enter contact information as text.',
            'reply_contact.max' => $bn ? 'যোগাযোগের তথ্য ২০০ অক্ষরের মধ্যে লিখুন।' : 'Keep reply contact to 200 characters or fewer.',
            'report_type.in' => $bn ? 'তালিকা থেকে সমস্যার ধরন বেছে নিন।' : 'Select a report type from the list.',
        ]);
        $contact = empty($data['reply_contact']) ? null : Crypt::encryptString($data['reply_contact']);
        $type = $data['report_type'] ?? null;
        DB::table('corrections')->insert([
            'offering_id' => $id, 'member_id' => $request->user('member')?->id, 'report' => $type ? '['.$reportTypes[$type][0]."]\n".$data['report'] : $data['report'], 'reply_contact' => $contact,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return redirect('/'.$locale.'/services/'.$id.'#report-change')->with('corrected', true);
    })->whereNumber('id')->middleware('throttle:5,10');
    Route::get('/information/{section}', fn (string $locale, string $section) => view('information', compact('locale', 'section')))
        ->whereIn('section', ['ratings', 'accessibility', 'privacy'])->name('public-directory.information');
    Route::get('/saved', function (Request $request, string $locale) {
        if ($request->user('member')) {
            return redirect('/'.$locale.'/account/saved-services')->header('Cache-Control', 'private, no-store');
        }
        return response()->view('saved', compact('locale'))->header('Cache-Control', 'private, no-store');
    })->name('public-directory.saved');
    Route::post('/saved', function (Request $request, string $locale) {
        $data = $request->validate(['ids' => 'required|array|max:50', 'ids.*' => 'required|integer|min:1|distinct']);
        $services = DB::table('public_offerings')->whereIn('id', $data['ids'])
            ->get(['id', 'title', 'title_bn', 'provider', 'provider_bn'])->keyBy('id');
        return response()->json(collect($data['ids'])->filter(fn ($id) => $services->has($id))->map(function ($id) use ($services, $locale) {
            $item = $services[$id];
            return [
                'id' => (int) $item->id,
                'title' => $locale === 'bn' ? ($item->title_bn ?? $item->title) : $item->title,
                'provider' => $locale === 'bn' ? ($item->provider_bn ?? $item->provider) : $item->provider,
            ];
        })->values())->header('Cache-Control', 'private, no-store');
    })->middleware('throttle:60,1')->name('public-directory.saved.lookup');
});

Route::get('/staff/login', fn () => view('staff.login'))->middleware(PrivateResponse::class)->name('login');
Route::post('/staff/login', [App\Http\Controllers\StaffController::class, 'login'])->middleware('throttle:8,1');
Route::prefix('staff')->middleware([PrivateResponse::class, 'auth'])->controller(App\Http\Controllers\StaffController::class)->group(function () {
    Route::get('/', 'dashboard');
    Route::post('/logout', 'logout');
    Route::get('/catalogue/{table}', 'form');
    Route::post('/catalogue/{table}', 'save');
    Route::post('/catalogue/{table}/{id}/archive', 'archive')->whereNumber('id');
    Route::get('/audit', 'auditForm');
    Route::post('/audit', 'approve');
    Route::post('/audit/{place}/suspend', 'suspend')->whereNumber('place');
    Route::post('/corrections/{id}/close', 'closeCorrection')->whereNumber('id');
    Route::get('/reviews', 'reviewQueue');
    Route::post('/reviews/{id}', 'moderateReview')->whereNumber('id');
});

Route::prefix('staff/evidence')->middleware([PrivateResponse::class, 'auth'])->controller(App\Http\Controllers\EvidenceController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'import')->middleware('throttle:12,1');
    Route::post('/{id}', 'review')->whereNumber('id');
});
